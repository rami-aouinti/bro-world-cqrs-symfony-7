import os, json, hmac, hashlib, time, sqlite3, re, secrets
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import urlsplit, parse_qs

KEY=os.environ['SANDBOX_TOKEN']
DB=os.environ.get('SANDBOX_DB','/data/catalog.db')
if len(KEY)<32: raise RuntimeError('SANDBOX_TOKEN must contain at least 32 characters')
def db():
    c=sqlite3.connect(DB,timeout=5)
    c.row_factory=sqlite3.Row
    return c
with db() as c:
    c.execute('CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY, name TEXT NOT NULL, stock INTEGER NOT NULL, cents INTEGER NOT NULL, modified INTEGER NOT NULL)')
    c.execute('CREATE TABLE IF NOT EXISTS faults (kind TEXT PRIMARY KEY, scenario TEXT NOT NULL, remaining INTEGER NOT NULL)')
    c.executemany('INSERT OR IGNORE INTO products VALUES (?,?,?,?,?)',[(i,f'Sandbox product {i:04}',20+i%80,1000+i*25,int(time.time())) for i in range(1,101)])

def equal(a,b): return hmac.compare_digest(str(a),str(b))
def token():
    expiry=str(int(time.time())+120)
    return expiry+'.'+hmac.new(KEY.encode(),expiry.encode(),hashlib.sha256).hexdigest()
def valid_token(t):
    try:
        expiry,signature=t.split('.',1)
        return int(expiry)>time.time() and equal(signature,hmac.new(KEY.encode(),expiry.encode(),hashlib.sha256).hexdigest())
    except (ValueError,TypeError): return False
def product(r,kind):
    i=r['id']; sku=f'{kind.upper()}-{i:04}'
    stamp=time.strftime('%Y-%m-%dT%H:%M:%SZ',time.gmtime(r['modified']))
    if kind=='shopware': return dict(id=f'{i:032x}',productNumber=sku,name=r['name'],stock=r['stock'],active=True,updatedAt=stamp,createdAt=stamp)
    if kind=='sylius': return dict(code=sku,translations={'en_US':{'name':r['name']}},enabled=True,updatedAt=stamp)
    if kind=='akeneo': return dict(identifier=sku,enabled=True,updated=stamp,values={'name':[{'locale':'en_US','data':r['name']}]})
    if kind=='odoo': return dict(id=i,default_code=sku,name=r['name'],active=True,write_date=stamp)
    if kind=='sap': return {'Product':sku}
    return dict(id=str(i),sku=sku,name=r['name'],stock=r['stock'],active=True,updatedAt=stamp,description='Synthetic catalog item',priceCents=r['cents'],currency='EUR',categories=['electronics'],attributes=['color=Black'],images=[],variants=[],parentId=None)

class Handler(BaseHTTPRequestHandler):
    def log_message(self,*args): pass # Never log query-string API keys.
    def send_json(self,status,payload):
        data=json.dumps(payload).encode()
        self.send_response(status);self.send_header('Content-Type','application/json');self.send_header('Cache-Control','no-store');self.send_header('Content-Length',str(len(data)));self.end_headers()
        try: self.wfile.write(data)
        except (BrokenPipeError,ConnectionResetError): pass
    def do_GET(self): self.handle_request()
    def do_POST(self): self.handle_request()
    def handle_request(self):
        try: self.dispatch()
        except (ValueError,TypeError,KeyError,AttributeError): self.send_json(400,{'error':'Invalid request'})
        except sqlite3.Error: self.send_json(503,{'error':'Storage unavailable'})
    def dispatch(self):
        u=urlsplit(self.path);p=u.path;q=parse_qs(u.query)
        n=int(self.headers.get('Content-Length','0'))
        if n<0 or n>65536: return self.send_json(413,{'error':'Request too large'})
        b=json.loads(self.rfile.read(n)) if n else {}
        if p=='/health': return self.send_json(200,{'status':'ok'})
        if p=='/api/oauth/token' and self.command=='POST':
            if b.get('grant_type')!='client_credentials' or b.get('client_id')!='sandbox' or not equal(b.get('client_secret',''),KEY): return self.send_json(401,{'error':'invalid_client'})
            return self.send_json(200,{'access_token':token(),'expires_in':120,'token_type':'Bearer'})
        auth=self.headers.get('Authorization','')
        bearer=auth[7:] if auth.startswith('Bearer ') else ''
        kind=None;offset=0;limit=25;lo=0;hi=2**63-1
        if p=='/api/search/product' and self.command=='POST':
            if not valid_token(bearer): return self.send_json(401,{'error':'unauthorized'})
            kind='shopware';limit=int(b.get('limit',25));offset=(int(b.get('page',1))-1)*limit
            filters=b.get('filter',[])
            if filters:
                params=filters[0]['queries'][0]['parameters']
                import datetime
                lo=int(datetime.datetime.fromisoformat(params['gte'].replace('Z','+00:00')).timestamp())
                hi=int(datetime.datetime.fromisoformat(params['lt'].replace('Z','+00:00')).timestamp())
        elif p=='/pimcore-graphql-webservices/sandbox' and self.command=='POST':
            if not equal(q.get('apikey',[''])[0],KEY): return self.send_json(401,{'error':'unauthorized'})
            kind='pimcore';query=b.get('query','')
            match=re.search(r'getProductListing\(first: (\d+), after: (\d+), sortBy: "id", sortOrder: "ASC"(?:, filter: ("(?:\\.|[^"\\])*"))?\)',query)
            if not match: return self.send_json(200,{'errors':[{'message':'Unsupported sandbox query'}]})
            limit,offset=map(int,match.group(1,2))
            if match.group(3):
                f=json.loads(json.loads(match.group(3)))['modificationDate'];lo=int(f['$gte']);hi=int(f['$lt'])
        else:
            if not equal(bearer,KEY): return self.send_json(401,{'error':'unauthorized'})
            if p=='/api/v2/admin/products': kind='sylius';limit=int(q.get('itemsPerPage',[25])[0]);offset=(int(q.get('page',[1])[0])-1)*limit
            elif p=='/api/rest/v1/products': kind='akeneo';limit=int(q.get('limit',[25])[0]);offset=(int(q.get('page',[1])[0])-1)*limit
            elif p=='/json/2/product.product/search_read' and self.command=='POST':
                if self.headers.get('X-Odoo-Database')!='sandbox': return self.send_json(403,{'error':'Invalid database'})
                kind='odoo';limit=int(b.get('limit',25));offset=int(b.get('offset',0))
            elif p=='/sap/opu/odata/sap/API_PRODUCT_SRV/A_Product': kind='sap';limit=int(q.get('$top',[25])[0]);offset=int(q.get('$skip',[0])[0])
            elif p=='/sandbox/products' and self.command=='GET':
                with db() as c: rows=[dict(r) for r in c.execute('SELECT * FROM products ORDER BY id')]
                return self.send_json(200,{'items':rows})
            elif p=='/sandbox/faults' and self.command=='GET':
                with db() as c: rows=[dict(r) for r in c.execute('SELECT * FROM faults WHERE remaining>0 ORDER BY kind')]
                return self.send_json(200,{'items':rows})
            elif p=='/sandbox/faults' and self.command=='POST':
                target=b['kind'];scenario=b['scenario'];count=b['count']
                if target not in ('shopware','sylius','akeneo','pimcore','odoo','sap') or scenario not in ('401','403','429','500','503','timeout','graphql_error','malformed','none') or type(count) is not int or not 0<=count<=10 or (scenario=='graphql_error' and target!='pimcore'): raise ValueError()
                with db() as c:
                    c.execute('INSERT INTO faults VALUES (?,?,?) ON CONFLICT(kind) DO UPDATE SET scenario=excluded.scenario,remaining=excluded.remaining',(target,scenario,0 if scenario=='none' else count))
                return self.send_json(200,{'configured':True})
            elif p=='/sandbox/products/update' and self.command=='POST':
                i=int(b['id']);stock=int(b['stock']);cents=int(b['cents'])
                if not 0<=stock<=1000000 or not 1<=cents<=100000000: raise ValueError()
                with db() as c: count=c.execute('UPDATE products SET stock=?,cents=?,modified=? WHERE id=?',(stock,cents,int(time.time()),i)).rowcount
                return self.send_json(200 if count else 404,{'updated':count})
            else: return self.send_json(404,{'error':'Unknown endpoint'})
        with db() as c:
            c.execute('BEGIN IMMEDIATE')
            fault=c.execute('SELECT scenario FROM faults WHERE kind=? AND remaining>0',(kind,)).fetchone()
            if fault: c.execute('UPDATE faults SET remaining=remaining-1 WHERE kind=?',(kind,))
        if fault:
            scenario=fault['scenario']
            if scenario=='timeout': time.sleep(8);return self.send_json(503,{'error':'Simulated timeout'})
            if scenario=='graphql_error': return self.send_json(200,{'errors':[{'message':'Simulated GraphQL failure'}]})
            if scenario=='malformed': return self.send_json(200,{'unexpected':True})
            return self.send_json(int(scenario),{'error':'Simulated HTTP failure'})
        if not 1<=limit<=50 or not 0<=offset<=50000: raise ValueError()
        with db() as c: rows=[product(r,kind) for r in c.execute('SELECT * FROM products WHERE modified>=? AND modified<? ORDER BY id LIMIT ? OFFSET ?',(lo,hi,limit,offset))]
        payload={'shopware':lambda:{'data':rows},'sylius':lambda:{'hydra:member':rows},'akeneo':lambda:{'_embedded':{'items':rows}},'odoo':lambda:rows,'sap':lambda:{'d':{'results':rows}},'pimcore':lambda:{'data':{'getProductListing':{'edges':[{'node':r} for r in rows]}}}}[kind]()
        return self.send_json(200,payload)

if __name__=='__main__': ThreadingHTTPServer(('0.0.0.0',8080),Handler).serve_forever()
