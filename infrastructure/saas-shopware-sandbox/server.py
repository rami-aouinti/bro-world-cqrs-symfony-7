"""Synthetic Shopware API, for isolated integration tests only."""
import hashlib
import hmac
import json
import os
import sqlite3
import time
import re
import catalog
from datetime import datetime, timezone
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

KEY = os.environ["SAAS_SANDBOX_SECRET"]
if len(KEY) < 32:
    raise RuntimeError("Sandbox secret too short")
DB = os.environ.get("SAAS_SANDBOX_DB", "/data/catalog.db")
TENANTS = ("tenant-a", "tenant-b")

def connect():
    db = sqlite3.connect(DB, timeout=5)
    db.row_factory = sqlite3.Row
    return db

def init():
    with connect() as db:
        db.execute("CREATE TABLE IF NOT EXISTS products (tenant TEXT, id TEXT, sku TEXT, name TEXT, stock INTEGER, created INTEGER, modified INTEGER, visible INTEGER, PRIMARY KEY(tenant,id))")
        db.execute("CREATE TABLE IF NOT EXISTS faults (tenant TEXT PRIMARY KEY, code INTEGER, remaining INTEGER)")
        now = int(time.time())
        for tenant in TENANTS:
            db.executemany("INSERT OR IGNORE INTO products VALUES (?,?,?,?,?,?,?,1)", [
                (tenant, hashlib.md5(f"{tenant}:{i}".encode()).hexdigest(), f"{tenant.upper()}-{i:04}", f"Synthetic {tenant} product {i}", i % 100, now, now)
                for i in range(1,251)])

def sign(value):
    return hmac.new(KEY.encode(),value.encode(),hashlib.sha256).hexdigest()

def issue(tenant):
    body = f"{tenant}.{int(time.time())+120}"
    return body+"."+sign(body)

def identity(token):
    try:
        tenant, expiry, signature = token.split(".")
        return tenant if tenant in TENANTS and int(expiry)>time.time() and hmac.compare_digest(signature,sign(tenant+"."+expiry)) else None
    except (ValueError,TypeError):
        return None

def iso(value):
    return datetime.fromtimestamp(value,timezone.utc).isoformat()

class Handler(BaseHTTPRequestHandler):
    def log_message(self,*args):
        pass
    def reply(self,status,data):
        body=json.dumps(data).encode()
        self.send_response(status)
        self.send_header("Content-Type","application/json")
        self.send_header("Cache-Control","no-store")
        self.send_header("Content-Length",str(len(body)))
        self.end_headers()
        try:
            self.wfile.write(body)
        except (BrokenPipeError,ConnectionResetError):
            pass
    def do_GET(self):
        if self.path=="/health":
            return self.reply(200,{"status":"ok"})
        match=re.fullmatch(r"/sandbox/media/([a-f0-9]{32})\.svg",self.path)
        if match:
            auth=self.headers.get("Authorization","")
            tenant=identity(auth[7:] if auth.startswith("Bearer ") else "")
            if tenant is None:
                return self.reply(401,{"error":"unauthorized"})
            with connect() as db:
                row=db.execute("SELECT * FROM products WHERE tenant=? AND id=? AND visible=1",(tenant,match.group(1))).fetchone()
            if row is None:
                return self.reply(404,{"error":"unknown product"})
            data=catalog.image(row)
            self.send_response(200)
            self.send_header("Content-Type","image/svg+xml")
            self.send_header("Content-Security-Policy","default-src 'none'; sandbox")
            self.send_header("X-Content-Type-Options","nosniff")
            self.send_header("Cache-Control","no-store")
            self.send_header("Content-Length",str(len(data)))
            self.end_headers()
            self.wfile.write(data)
            return
        return self.reply(404,{"error":"unknown endpoint"})
    def do_POST(self):
        try:
            self.dispatch()
        except (ValueError,KeyError,TypeError,AttributeError,OverflowError):
            self.reply(400,{"error":"invalid request"})
        except sqlite3.Error:
            self.reply(503,{"error":"storage unavailable"})
    def dispatch(self):
        length=int(self.headers.get("Content-Length","0"))
        if not 0<length<=65536:
            return self.reply(413,{"error":"invalid size"})
        body=json.loads(self.rfile.read(length))
        if self.path=="/api/oauth/token":
            tenant=body.get("client_id")
            if tenant not in TENANTS or body.get("grant_type")!="client_credentials" or not hmac.compare_digest(str(body.get("client_secret","")),sign("client:"+tenant)):
                return self.reply(401,{"error":"invalid_client"})
            return self.reply(200,{"access_token":issue(tenant),"expires_in":120,"token_type":"Bearer"})
        auth=self.headers.get("Authorization","")
        if self.path=="/sandbox/control":
            if not hmac.compare_digest(auth,"Bearer "+KEY):
                return self.reply(403,{"error":"forbidden"})
            tenant=body["tenant"]
            if tenant not in TENANTS:
                raise ValueError()
            with connect() as db:
                if body["action"]=="inspect":
                    rows=db.execute("SELECT * FROM products WHERE tenant=? ORDER BY sku",(tenant,)).fetchall()
                    fault=db.execute("SELECT code,remaining FROM faults WHERE tenant=? AND remaining>0",(tenant,)).fetchone()
                    return self.reply(200,{"items":[{**catalog.product(row),"visible":bool(row["visible"]),"updatedAt":iso(row["modified"])} for row in rows],"fault":dict(fault) if fault else None})
                if body["action"]=="fault":
                    code,count=body["code"],body["count"]
                    if code not in (401,403,429,503) or type(count) is not int or not 0<=count<=10:
                        raise ValueError()
                    db.execute("INSERT INTO faults VALUES (?,?,?) ON CONFLICT(tenant) DO UPDATE SET code=excluded.code,remaining=excluded.remaining",(tenant,code,count))
                elif body["action"]=="product":
                    stock,visible=body["stock"],body["visible"]
                    if type(stock) is not int or not 0<=stock<=1000000 or type(visible) is not bool:
                        raise ValueError()
                    changed=db.execute("UPDATE products SET stock=?,visible=?,modified=? WHERE tenant=? AND id=?",(stock,int(visible),int(time.time()),tenant,body["id"])).rowcount
                    if not changed:
                        return self.reply(404,{"error":"unknown product"})
                else:
                    raise ValueError()
            return self.reply(200,{"updated":True})
        if self.path!="/api/search/product":
            return self.reply(404,{"error":"unknown endpoint"})
        tenant=identity(auth[7:] if auth.startswith("Bearer ") else "")
        if tenant is None:
            return self.reply(401,{"error":"unauthorized"})
        page,limit=body.get("page",1),body.get("limit",50)
        if type(page) is not int or type(limit) is not int or not 1<=page<=101 or not 1<=limit<=50:
            raise ValueError()
        where="tenant=? AND visible=1"
        params=[tenant]
        if body.get("filter"):
            ranges=body["filter"][0]["queries"][0]["parameters"]
            lo=datetime.fromisoformat(ranges["gte"].replace("Z","+00:00")).timestamp()
            hi=datetime.fromisoformat(ranges["lt"].replace("Z","+00:00")).timestamp()
            if lo>=hi:
                raise ValueError()
            where+=" AND ((modified>=? AND modified<?) OR (created>=? AND created<?))"
            params.extend([lo,hi,lo,hi])
        with connect() as db:
            db.execute("BEGIN IMMEDIATE")
            fault=db.execute("SELECT code FROM faults WHERE tenant=? AND remaining>0",(tenant,)).fetchone()
            if fault:
                db.execute("UPDATE faults SET remaining=remaining-1 WHERE tenant=?",(tenant,))
            else:
                rows=db.execute("SELECT * FROM products WHERE "+where+" ORDER BY id LIMIT ? OFFSET ?",[*params,limit,(page-1)*limit]).fetchall()
        if fault:
            return self.reply(fault["code"],{"error":"synthetic fault"})
        data=[]
        allowed=body.get("includes",{}).get("product")
        if allowed is not None and not isinstance(allowed,list):
            raise ValueError()
        for row in rows:
            item={**catalog.product(row),"createdAt":iso(row["created"]),"updatedAt":iso(row["modified"])}
            if allowed is not None:
                item={k:v for k,v in item.items() if k in allowed}
            data.append(item)
        return self.reply(200,{"data":data})

if __name__=="__main__":
    init()
    ThreadingHTTPServer(("0.0.0.0",8080),Handler).serve_forever()
