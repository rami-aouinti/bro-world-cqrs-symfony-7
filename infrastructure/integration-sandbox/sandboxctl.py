import argparse, json, os, time, uuid, hmac, hashlib
from urllib.request import Request, urlopen

parser=argparse.ArgumentParser(description='Synthetic integration sandbox management')
sub=parser.add_subparsers(dest='command',required=True)
sub.add_parser('products');sub.add_parser('faults')
f=sub.add_parser('fault');f.add_argument('kind',choices=['shopware','sylius','akeneo','pimcore','odoo','sap']);f.add_argument('scenario',choices=['401','403','429','500','503','timeout','graphql_error','malformed','none']);f.add_argument('count',type=int,default=1,nargs='?')
u=sub.add_parser('update');u.add_argument('id',type=int);u.add_argument('stock',type=int);u.add_argument('cents',type=int)
a=sub.add_parser('sign-webhook');a.add_argument('--event-id',default=None)
args=parser.parse_args()
if args.command=='sign-webhook':
    import getpass
    secret=getpass.getpass('Webhook secret: ')
    timestamp=str(int(time.time()))
    body=json.dumps({'event_id':args.event_id or str(uuid.uuid4()),'type':'catalog.changed'},separators=(',',':'))
    signature='sha256='+hmac.new(secret.encode(),(timestamp+'.'+body).encode(),hashlib.sha256).hexdigest()
    print(json.dumps({'timestamp':timestamp,'signature':signature,'body':body},indent=2))
else:
    base=os.environ.get('SANDBOX_LOCAL_URL','http://127.0.0.1:8080')
    path='/sandbox/'+('products/update' if args.command=='update' else 'faults' if args.command=='fault' else args.command)
    body=None
    if args.command=='update':body={'id':args.id,'stock':args.stock,'cents':args.cents}
    if args.command=='fault':body={'kind':args.kind,'scenario':args.scenario,'count':args.count}
    req=Request(base+path,data=None if body is None else json.dumps(body).encode(),headers={'Authorization':'Bearer '+os.environ['SANDBOX_TOKEN'],'Content-Type':'application/json'})
    with urlopen(req,timeout=12) as res:print(json.dumps(json.load(res),indent=2))
