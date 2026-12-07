"""Manage synthetic catalogs inside the standalone sandbox container."""
import argparse
import hashlib
import json
import sys
from urllib.request import Request, build_opener, ProxyHandler, HTTPRedirectHandler
from urllib.error import HTTPError, URLError

import server

class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None

def control(payload):
    request = Request("http://127.0.0.1:8080/sandbox/control",
                      data=json.dumps(payload).encode(),
                      headers={"Content-Type":"application/json","Authorization":"Bearer "+server.KEY})
    with build_opener(ProxyHandler({}), NoRedirect()).open(request, timeout=5) as response:
        return json.load(response)

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--tenant", choices=server.TENANTS, required=True)
    commands = parser.add_subparsers(dest="action", required=True)
    commands.add_parser("status")
    listing = commands.add_parser("list")
    listing.add_argument("--limit", type=int, default=20, choices=range(1,251), metavar="1..250")
    for action in ("stock","hide","restore"):
        item=commands.add_parser(action)
        item.add_argument("number",type=int,choices=range(1,251),metavar="1..250")
        if action=="stock":
            item.add_argument("quantity",type=int)
    fault=commands.add_parser("fault")
    fault.add_argument("code",type=int,choices=[401,403,429,503])
    fault.add_argument("--count",type=int,default=1,choices=range(1,11))
    commands.add_parser("clear-fault")
    args=parser.parse_args()
    tenant=args.tenant
    if args.action in ("status","list"):
        with server.connect() as db:
            if args.action=="status":
                result=dict(db.execute("SELECT COUNT(*) AS total,COALESCE(SUM(visible),0) AS visible,COALESCE(SUM(visible=0),0) AS hidden FROM products WHERE tenant=?",(tenant,)).fetchone())
                row=db.execute("SELECT code,remaining FROM faults WHERE tenant=? AND remaining>0",(tenant,)).fetchone()
                result["fault"]=dict(row) if row else None
            else:
                result=[dict(row) for row in db.execute("SELECT id,sku,name,stock,visible,modified FROM products WHERE tenant=? ORDER BY sku LIMIT ?",(tenant,args.limit))]
    elif args.action in ("fault","clear-fault"):
        result=control({"tenant":tenant,"action":"fault","code":args.code if args.action=="fault" else 503,"count":args.count if args.action=="fault" else 0})
    else:
        product_id=hashlib.md5(f"{tenant}:{args.number}".encode()).hexdigest()
        # Read current attributes to avoid overwriting stock when toggling visibility.
        with server.connect() as db:
            row=db.execute("SELECT stock,visible FROM products WHERE tenant=? AND id=?",(tenant,product_id)).fetchone()
        if row is None:
            parser.error("Product not found")
        stock=args.quantity if args.action=="stock" else row["stock"]
        if not 0<=stock<=1000000:
            parser.error("Stock must be between 0 and 1000000")
        visible=bool(row["visible"]) if args.action=="stock" else args.action=="restore"
        result=control({"tenant":tenant,"action":"product","id":product_id,"stock":stock,"visible":visible})
    print(json.dumps({"tenant":tenant,"result":result},indent=2))

if __name__=="__main__":
    try:
        main()
    except (HTTPError,URLError,OSError,ValueError) as error:
        print("Sandbox operation failed: "+type(error).__name__,file=sys.stderr)
        sys.exit(1)
