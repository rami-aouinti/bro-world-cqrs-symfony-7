"""Operator-only gateway. Bind via SSH tunnel; never publish to Internet."""
import os, json, hmac, hashlib, re
from pathlib import Path
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.request import Request, build_opener, ProxyHandler, HTTPRedirectHandler
from urllib.error import HTTPError, URLError

SECRET=os.environ["SAAS_SANDBOX_SECRET"]
if len(SECRET)<32: raise RuntimeError("Dedicated sandbox secret required")
ORIGIN="http://shopware-sandbox:8080"
HOSTS={"localhost:8098","127.0.0.1:8098"}
TENANTS=("tenant-a","tenant-b")
ROOT=Path("/app/dist")

class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs): return None

def upstream(path,body=None,token=None):
    headers={"Content-Type":"application/json"}
    if token: headers["Authorization"]="Bearer "+token
    req=Request(ORIGIN+path,data=None if body is None else json.dumps(body).encode(),headers=headers)
    with build_opener(ProxyHandler({}),NoRedirect()).open(req,timeout=5) as res:
        data=res.read(1048577)
        if len(data)>1048576: raise ValueError("Response too large")
        return data

def token(tenant):
    return json.loads(upstream("/api/oauth/token",{"grant_type":"client_credentials","client_id":tenant,"client_secret":hmac.new(SECRET.encode(),("client:"+tenant).encode(),hashlib.sha256).hexdigest()}))["access_token"]

class Handler(BaseHTTPRequestHandler):
    def log_message(self,*args): pass
    def reply(self,status,data,mime="application/json"):
        if not isinstance(data,bytes): data=json.dumps(data).encode()
        self.send_response(status)
        self.send_header("Content-Type",mime)
        self.send_header("Cache-Control","no-store")
        self.send_header("X-Content-Type-Options","nosniff")
        self.send_header("Content-Security-Policy","default-src 'self'; img-src 'self'; style-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'")
        self.send_header("Content-Length",str(len(data)))
        self.end_headers()
        try: self.wfile.write(data)
        except (BrokenPipeError,ConnectionResetError): pass
    def allowed(self):
        return self.headers.get("Host") in HOSTS
    def do_GET(self):
        if not self.allowed(): return self.reply(403,{"error":"forbidden"})
        try:
            match=re.fullmatch(r"/api/(tenant-a|tenant-b)/media/([a-f0-9]{32})\.svg",self.path)
            if match:
                tenant,product=match.groups()
                return self.reply(200,upstream("/sandbox/media/"+product+".svg",token=token(tenant)),"image/svg+xml")
            if self.path=="/": return self.reply(200,(ROOT/"index.html").read_bytes(),"text/html; charset=utf-8")
            if re.fullmatch(r"/assets/[A-Za-z0-9_.-]+\.(js|css)",self.path):
                file=ROOT/self.path.lstrip("/")
                return self.reply(200,file.read_bytes(),"text/css" if file.suffix==".css" else "text/javascript")
            return self.reply(404,{"error":"not found"})
        except HTTPError as e: self.reply(e.code,{"error":"sandbox request failed"})
        except FileNotFoundError: self.reply(404,{"error":"not found"})
        except (URLError,ValueError,OSError): self.reply(503,{"error":"sandbox unavailable"})
    def do_POST(self):
        if not self.allowed() or self.headers.get("Origin")!="http://"+self.headers.get("Host","") or self.headers.get("X-Sandbox-Operator")!="1" or self.headers.get("Content-Type")!="application/json":
            return self.reply(403,{"error":"forbidden"})
        try:
            size=int(self.headers.get("Content-Length","0"))
            if not 0<size<=8192: return self.reply(400,{"error":"invalid size"})
            b=json.loads(self.rfile.read(size))
            tenant=b["tenant"]
            if tenant not in TENANTS: raise ValueError()
            if self.path=="/api/catalog":
                # Management listing bypasses simulated provider failures without consuming them.
                return self.reply(200,upstream("/sandbox/control",{"tenant":tenant,"action":"inspect"},SECRET))
            if self.path!="/api/control": return self.reply(404,{"error":"not found"})
            action=b["action"]
            if action=="fault":
                payload={"tenant":tenant,"action":action,"code":b["code"],"count":b["count"]}
            elif action=="product":
                if not re.fullmatch(r"[a-f0-9]{32}",b["id"]): raise ValueError()
                payload={"tenant":tenant,"action":action,"id":b["id"],"stock":b["stock"],"visible":b["visible"]}
            else: raise ValueError()
            return self.reply(200,upstream("/sandbox/control",payload,SECRET))
        except HTTPError as e: self.reply(e.code,{"error":"sandbox request failed"})
        except (ValueError,KeyError,TypeError): self.reply(400,{"error":"invalid request"})
        except (URLError,OSError): self.reply(503,{"error":"sandbox unavailable"})

if __name__=="__main__": ThreadingHTTPServer(("0.0.0.0",8080),Handler).serve_forever()
