#!/usr/bin/env python3
"""Read-only public HTTP checks; no authentication credentials required."""
import argparse
import json
import urllib.request
import urllib.error
import sys
from urllib.parse import urlparse

def check(name,url,allowed,marker=None):
    try:
        req=urllib.request.Request(url,headers={"User-Agent":"bro-world-smoke"})
        try:
            response=urllib.request.urlopen(req,timeout=10)
        except urllib.error.HTTPError as error:
            response=error
        with response:
            status=response.code
            final=response.geturl()
            body=response.read(65536)
        ok=status in allowed and (marker is None or marker in body) and urlparse(final).netloc==urlparse(url).netloc
        return {"name":name,"status":status,"passed":ok}
    except (OSError,ValueError):
        return {"name":name,"status":None,"passed":False}

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--shop",required=True)
    parser.add_argument("--api",required=True)
    parser.add_argument("--auth",required=True)
    args=parser.parse_args()
    for origin in (args.shop,args.api,args.auth):
        parsed=urlparse(origin)
        if parsed.scheme!="https" or not parsed.hostname or parsed.username or parsed.password or parsed.path not in ("","/") or parsed.query or parsed.fragment:
            parser.error("Expected HTTPS origin")
    rows=[
        check("storefront",args.shop.rstrip("/")+"/",{200},b'id="root"'),
        check("administration",args.shop.rstrip("/")+"/admin/",{200},b'id="root"'),
        check("keycloak discovery",args.auth.rstrip("/")+"/realms/bro-world/.well-known/openid-configuration",{200},b'"issuer"'),
        check("deployment API anonymous denial",args.api.rstrip("/")+"/api/configuration/admin/deployments",{401,403}),
    ]
    print(json.dumps({"passed":all(r["passed"] for r in rows),"checks":rows},indent=2))
    return 0 if all(r["passed"] for r in rows) else 1

if __name__=="__main__":
    sys.exit(main())
