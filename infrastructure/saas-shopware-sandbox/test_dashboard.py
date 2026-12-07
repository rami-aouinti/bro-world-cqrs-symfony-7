import hashlib
import importlib.util
import json
import os
import tempfile
import threading
import unittest
from urllib.request import Request, urlopen
from urllib.error import HTTPError


class DashboardContracts(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.tmp=tempfile.TemporaryDirectory()
        os.environ["SAAS_SANDBOX_SECRET"]="synthetic-dashboard-contract-secret-123456"
        os.environ["SAAS_SANDBOX_DB"]=cls.tmp.name+"/catalog.db"
        global server,gateway
        def load(name,file):
            spec=importlib.util.spec_from_file_location(name,os.path.join(os.path.dirname(__file__),file))
            module=importlib.util.module_from_spec(spec)
            spec.loader.exec_module(module)
            return module
        server=load("dashboard_provider","server.py")
        gateway=load("dashboard_gateway","dashboard-api.py")
        server.init()
        cls.provider=server.ThreadingHTTPServer(("127.0.0.1",0),server.Handler)
        gateway.ORIGIN="http://127.0.0.1:"+str(cls.provider.server_port)
        cls.dashboard=server.ThreadingHTTPServer(("127.0.0.1",0),gateway.Handler)
        cls.threads=[]
        for http in (cls.provider,cls.dashboard):
            thread=threading.Thread(target=http.serve_forever,daemon=True)
            thread.start()
            cls.threads.append(thread)
        cls.base="http://127.0.0.1:"+str(cls.dashboard.server_port)

    @classmethod
    def tearDownClass(cls):
        for http,thread in zip((cls.provider,cls.dashboard),cls.threads):
            http.shutdown()
            http.server_close()
            thread.join()
        cls.tmp.cleanup()

    def request(self,path,body=None,headers=None):
        h={"Host":"localhost:8098","Origin":"http://localhost:8098","X-Sandbox-Operator":"1","Content-Type":"application/json"}
        h.update(headers or {})
        with urlopen(Request(self.base+path,data=None if body is None else json.dumps(body).encode(),headers=h),timeout=5) as res:
            return res.headers,res.read()

    def post(self,path,body,headers=None):
        return json.loads(self.request(path,body,headers)[1])

    def catalog(self,tenant):
        return self.post("/api/catalog",{"tenant":tenant})

    def test_catalog_and_secret_redaction(self):
        for tenant in ("tenant-a","tenant-b"):
            data=self.catalog(tenant)
            self.assertEqual(len(data["items"]),250)
            self.assertTrue(all(p["productNumber"].startswith(tenant.upper()+"-") for p in data["items"]))
            self.assertNotIn(server.KEY,json.dumps(data))
            self.assertNotIn("access_token",json.dumps(data))
            self.assertEqual(len({p["category"] for p in data["items"]}),8)
            self.assertEqual(len({p["brand"] for p in data["items"]}),4)
            self.assertTrue(all(p["priceCents"]>0 for p in data["items"]))

    def test_cross_origin_denied(self):
        for headers in ({"Origin":"https://evil.example"},{"Host":"evil.example"},{"X-Sandbox-Operator":"0"},{"Content-Type":"text/plain"}):
            with self.assertRaises(HTTPError) as error:
                self.post("/api/catalog",{"tenant":"tenant-a"},headers)
            self.assertEqual(error.exception.code,403)

    def test_unknown_tenant_denied(self):
        with self.assertRaises(HTTPError) as error:
            self.catalog("tenant-c")
        self.assertEqual(error.exception.code,400)

    def test_media_scoped(self):
        item=self.catalog("tenant-a")["items"][0]
        path="/media/"+item["id"]+".svg"
        headers,data=self.request("/api/tenant-a"+path)
        self.assertEqual(headers.get_content_type(),"image/svg+xml")
        self.assertIn(b"<svg",data)
        with self.assertRaises(HTTPError) as error:
            self.request("/api/tenant-b"+path)
        self.assertEqual(error.exception.code,404)

    def test_mutation_scoped(self):
        item=self.catalog("tenant-a")["items"][0]
        body={"tenant":"tenant-a","action":"product","id":item["id"],"stock":777,"visible":False}
        try:
            self.post("/api/control",body)
            updated=self.catalog("tenant-a")["items"][0]
            self.assertEqual((updated["stock"],updated["visible"]),(777,False))
            self.assertEqual(len(self.catalog("tenant-b")["items"]),250)
            with self.assertRaises(HTTPError) as error:
                self.post("/api/control",{**body,"tenant":"tenant-b"})
            self.assertEqual(error.exception.code,404)
        finally:
            self.post("/api/control",{**body,"stock":item["stock"],"visible":item["visible"]})

    def test_fault_inspection_does_not_consume(self):
        body={"tenant":"tenant-a","action":"fault","code":503,"count":3}
        try:
            self.post("/api/control",body)
            for _ in range(2):
                self.assertEqual(self.catalog("tenant-a")["fault"],{"code":503,"remaining":3})
            self.assertIsNone(self.catalog("tenant-b")["fault"])
        finally:
            self.post("/api/control",{**body,"count":0})

if __name__=="__main__":
    unittest.main()
