import json, os, tempfile, threading, unittest
from urllib.request import Request, urlopen
from urllib.error import HTTPError

tmp=tempfile.TemporaryDirectory()
os.environ['SANDBOX_TOKEN']='test-token-for-synthetic-contracts-only'
os.environ['SANDBOX_DB']=tmp.name+'/catalog.db'
import server

class Contracts(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.http=server.ThreadingHTTPServer(('127.0.0.1',0),server.Handler)
        cls.thread=threading.Thread(target=cls.http.serve_forever,daemon=True);cls.thread.start()
        cls.base='http://127.0.0.1:'+str(cls.http.server_port)
    @classmethod
    def tearDownClass(cls):
        cls.http.shutdown();cls.http.server_close();cls.thread.join()
    def request(self,path,body=None,token=None,headers=None):
        h={'Content-Type':'application/json',**(headers or {})}
        if token:h['Authorization']='Bearer '+token
        with urlopen(Request(self.base+path,data=None if body is None else json.dumps(body).encode(),headers=h),timeout=3) as r:return json.load(r)
    def test_shopware(self):
        token=self.request('/api/oauth/token',{'grant_type':'client_credentials','client_id':'sandbox','client_secret':server.KEY})['access_token']
        a=self.request('/api/search/product',{'limit':25,'page':1},token)['data']
        b=self.request('/api/search/product',{'limit':25,'page':2},token)['data']
        self.assertEqual(len(a),25);self.assertNotEqual(a[0]['id'],b[0]['id'])
    def test_sylius(self):
        self.assertEqual(len(self.request('/api/v2/admin/products?page=1&itemsPerPage=25',token=server.KEY)['hydra:member']),25)
    def test_akeneo(self):
        self.assertEqual(len(self.request('/api/rest/v1/products?page=1&limit=25',token=server.KEY)['_embedded']['items']),25)
    def test_odoo(self):
        self.assertEqual(len(self.request('/json/2/product.product/search_read',{'offset':0,'limit':25},server.KEY,{'X-Odoo-Database':'sandbox'})),25)
    def test_sap(self):
        self.assertEqual(len(self.request('/sap/opu/odata/sap/API_PRODUCT_SRV/A_Product?$top=25&$skip=0',token=server.KEY)['d']['results']),25)
    def test_pimcore(self):
        q='{ getProductListing(first: 25, after: 0, sortBy: "id", sortOrder: "ASC") { edges { node { id sku name } } } }'
        response=self.request('/pimcore-graphql-webservices/sandbox?apikey='+server.KEY,{'query':q})
        self.assertEqual(len(response['data']['getProductListing']['edges']),25)
    def test_unauthorized(self):
        with self.assertRaises(HTTPError) as e:self.request('/api/rest/v1/products',token='wrong')
        self.assertEqual(e.exception.code,401)
    def test_fault_consumed_once(self):
        self.request('/sandbox/faults',{'kind':'akeneo','scenario':'429','count':1},server.KEY)
        with self.assertRaises(HTTPError) as e:self.request('/api/rest/v1/products',token=server.KEY)
        self.assertEqual(e.exception.code,429)
        self.assertEqual(len(self.request('/api/rest/v1/products',token=server.KEY)['_embedded']['items']),25)
    def test_management_auth(self):
        with self.assertRaises(HTTPError) as e:self.request('/sandbox/products',token='wrong')
        self.assertEqual(e.exception.code,401)
        self.assertEqual(len(self.request('/sandbox/products',token=server.KEY)['items']),100)
    def test_mutation(self):
        self.request('/sandbox/products/update',{'id':100,'stock':19,'cents':1599},server.KEY)
        q='{ getProductListing(first: 1, after: 99, sortBy: "id", sortOrder: "ASC") { edges { node { id sku name stock priceCents } } } }'
        r=self.request('/pimcore-graphql-webservices/sandbox?apikey='+server.KEY,{'query':q})['data']['getProductListing']['edges'][0]['node']
        self.assertEqual((r['stock'],r['priceCents']),(19,1599))
if __name__=='__main__':unittest.main()
