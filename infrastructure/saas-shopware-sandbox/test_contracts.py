import hashlib
import json
import os
import tempfile
import threading
import unittest
from datetime import datetime, timezone
from urllib.request import Request, urlopen
from urllib.error import HTTPError

tmp=tempfile.TemporaryDirectory()
os.environ["SAAS_SANDBOX_SECRET"]="synthetic-contract-test-secret-only-123456"
os.environ["SAAS_SANDBOX_DB"]=tmp.name+"/catalog.db"
import server

class Contracts(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        server.init()
        cls.http=server.ThreadingHTTPServer(("127.0.0.1",0),server.Handler)
        cls.thread=threading.Thread(target=cls.http.serve_forever,daemon=True)
        cls.thread.start()
        cls.base="http://127.0.0.1:"+str(cls.http.server_port)

    @classmethod
    def tearDownClass(cls):
        cls.http.shutdown()
        cls.http.server_close()
        cls.thread.join()
        tmp.cleanup()

    def request(self,path,body,token=None):
        headers={"Content-Type":"application/json"}
        if token:
            headers["Authorization"]="Bearer "+token
        with urlopen(Request(self.base+path,data=json.dumps(body).encode(),headers=headers),timeout=3) as response:
            return json.load(response)

    def token(self,tenant):
        return self.request("/api/oauth/token",{"grant_type":"client_credentials","client_id":tenant,"client_secret":server.sign("client:"+tenant)})["access_token"]

    def products(self,tenant):
        token=self.token(tenant)
        return [row for page in range(1,7) for row in self.request("/api/search/product",{"page":page,"limit":50},token)["data"]]

    def test_catalog_isolation(self):
        a,b=self.products("tenant-a"),self.products("tenant-b")
        self.assertEqual((len(a),len(b)),(250,250))
        self.assertFalse({r["id"] for r in a}&{r["id"] for r in b})
        self.assertTrue(all(r["productNumber"].startswith("TENANT-A-") for r in a))

    def test_wrong_credentials(self):
        with self.assertRaises(HTTPError) as error:
            self.request("/api/oauth/token",{"grant_type":"client_credentials","client_id":"tenant-b","client_secret":server.sign("client:tenant-a")})
        self.assertEqual(error.exception.code,401)

    def test_forged_token(self):
        token=self.token("tenant-a").replace("tenant-a","tenant-b",1)
        with self.assertRaises(HTTPError) as error:
            self.request("/api/search/product",{"page":1},token)
        self.assertEqual(error.exception.code,401)

    def test_tenant_token_cannot_manage(self):
        with self.assertRaises(HTTPError) as error:
            self.request("/sandbox/control",{"tenant":"tenant-a","action":"fault","code":503,"count":1},self.token("tenant-a"))
        self.assertEqual(error.exception.code,403)

    def test_fault_isolated_and_consumed(self):
        self.request("/sandbox/control",{"tenant":"tenant-a","action":"fault","code":429,"count":1},server.KEY)
        self.assertEqual(len(self.request("/api/search/product",{"page":1},self.token("tenant-b"))["data"]),50)
        with self.assertRaises(HTTPError) as error:
            self.request("/api/search/product",{"page":1},self.token("tenant-a"))
        self.assertEqual(error.exception.code,429)
        self.assertEqual(len(self.request("/api/search/product",{"page":1},self.token("tenant-a"))["data"]),50)

    def test_missing_and_reappearing_product(self):
        target=hashlib.md5(b"tenant-a:1").hexdigest()
        body={"tenant":"tenant-a","action":"product","id":target,"stock":1,"visible":False}
        try:
            self.request("/sandbox/control",body,server.KEY)
            self.assertEqual(len(self.products("tenant-a")),249)
            self.assertEqual(len(self.products("tenant-b")),250)
        finally:
            self.request("/sandbox/control",{**body,"visible":True},server.KEY)
        self.assertEqual(len(self.products("tenant-a")),250)

    def test_incremental_window(self):
        token=self.token("tenant-b")
        filters=[{"queries":[{"parameters":{"gte":"2000-01-01T00:00:00+00:00","lt":"2001-01-01T00:00:00+00:00"}}]}]
        self.assertEqual(self.request("/api/search/product",{"filter":filters},token)["data"],[])
        filters[0]["queries"][0]["parameters"]["lt"]="2099-01-01T00:00:00+00:00"
        self.assertEqual(len(self.request("/api/search/product",{"filter":filters},token)["data"]),50)

if __name__=="__main__":
    unittest.main()
