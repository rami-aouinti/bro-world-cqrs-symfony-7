"""Business fixtures using existing fixture identities and API data."""
import uuid
from urllib.parse import urlencode
from identity import API, MANAGE, request, username
from seed import orders

ROUTES = {"cart":"carts","marketing":"campaigns","procurement":"purchase-orders","loyalty":"rewards",
          "support":"tickets","fraud":"assessments","recommendation":"associations"}

def fixture_id(service, n):
    return str(uuid.uuid5(uuid.NAMESPACE_URL, f"bro-world:business-fixture:{service}:{n}"))

def collect(master, operator, count):
    users=[]
    for n in range(1, count+1):
        rows=request("GET", MANAGE+"/users?"+urlencode({"username":username(n),"exact":"true"}),token=master)
        if len(rows)!=1 or rows[0].get("email")!=username(n)+"@example.invalid":
            raise RuntimeError("Missing or conflicting fixture user "+username(n))
        users.append(rows[0]["id"])
    products=request("GET",API+"/catalog/products/page?page=1&limit=50",token=operator)["items"]
    products=sorted([p for p in products if p.get("status")=="published" and int(p.get("cents",0))>0],key=lambda p:p["id"])
    suppliers=request("GET",API+"/catalog/suppliers?q=bw-fixture-supplier-&limit=100&page=1",token=operator)["items"]
    suppliers=sorted([s for s in suppliers if s.get("email","").startswith("bw-fixture-supplier-") and s["email"].endswith("@example.invalid")],key=lambda s:s["email"])
    order_ids=[]
    for _, identity, _ in orders(count,count):
        row=request("GET",API+"/orders/admin/"+identity,token=operator,missing=True)
        if row: order_ids.append(identity)
    if len(products)<2 or not suppliers or not order_ids:
        raise RuntimeError("Business fixtures require published products, fixture suppliers and fixture orders")
    return users,products,suppliers,order_ids

def records(n, refs):
    users,products,suppliers,order_ids=refs
    user=users[(n-1)%len(users)]
    product=products[(n-1)%len(products)]
    related=products[n%len(products)]
    return {
        "cart":({"customer_id":user,"items":[{"product_id":product["id"],"quantity":1+n%3}]}, ["abandoned"] if n%3==0 else []),
        "marketing":({"name":f"Demo campaign {n:03d}","discount_basis_points":500+n*25}, ["active","paused"] if n%3==0 else ["active"] if n%2==0 else []),
        "procurement":({"supplier_id":suppliers[(n-1)%len(suppliers)]["id"],"currency":product["currency"],"items":[{"product_id":product["id"],"quantity":5+n,"unit_minor":max(1,int(product["cents"])*65//100)}]}, ["ordered"] if n%2==0 else []),
        "loyalty":({"customer_id":user,"name":f"Demo reward {n:03d}","points":100*n}, ["redeemed"] if n%3==0 else []),
        "support":({"customer_id":user,"subject":f"Demo support request {n:03d}","priority":("low","normal","high","urgent")[n%4]}, ["in_progress","resolved"] if n%3==0 else ["in_progress"] if n%2==0 else []),
        "fraud":({"order_id":order_ids[(n-1)%len(order_ids)],"score":n*7%101,"reason":"Fictional manual risk review"}, ["reviewed","approved"] if n%3==0 else ["reviewed"] if n%2==0 else []),
        "recommendation":({"product_id":product["id"],"related_product_id":related["id"],"score":70+n%30}, ["active"] if n%2==0 else []),
    }

INITIAL = {"cart":"open","marketing":"draft","procurement":"draft","loyalty":"available",
           "support":"open","fraud":"pending","recommendation":"draft"}

def remaining_transitions(service, row, payload, transitions):
    # Resume only a matching fixture at an exact prefix of its original workflow.
    # Preserve records edited by operators or associated with different references.
    if row.get("data") != payload:
        return []
    version = row.get("version")
    states = [INITIAL[service], *transitions]
    if type(version) is not int or not 1 <= version <= len(states):
        return []
    if row.get("status") != states[version-1]:
        return []
    return transitions[version-1:]

def seed_business(count, master, operator):
    refs=collect(master,operator,count)
    report={s:{"created":0,"preserved":0,"transitions":0} for s in ROUTES}
    # Check every route before writing.
    for service,route in ROUTES.items():
        request("GET",f"{API}/{service}/admin/{route}?page=1",token=operator)
    for n in range(1,count+1):
        for service,(payload,transitions) in records(n,refs).items():
            url=f"{API}/{service}/admin/{ROUTES[service]}/{fixture_id(service,n)}"
            row=request("GET",url,token=operator,missing=True)
            if row is not None:
                report[service]["preserved"]+=1
            else:
                row=request("PUT",url,payload,operator)
                report[service]["created"]+=1
            for status in remaining_transitions(service, row, payload, transitions):
                row=request("PATCH",url+"/status",{"version":row["version"],"status":status},operator)
                if row["status"]!=status:
                    raise RuntimeError("Transition verification failed: "+service)
                report[service]["transitions"]+=1
    return report
