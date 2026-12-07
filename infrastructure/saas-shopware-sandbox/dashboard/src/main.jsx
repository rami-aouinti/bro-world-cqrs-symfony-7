import React,{useEffect,useState} from 'react';
import {createRoot} from 'react-dom/client';
import './style.css';
async function api(path,body,signal){
  const res=await fetch(path,{method:'POST',headers:{'Content-Type':'application/json','X-Sandbox-Operator':'1'},body:JSON.stringify(body),signal});
  if(!res.ok)throw Error('Request failed ('+res.status+')');
  return res.json();
}
const money=n=>new Intl.NumberFormat('en-IE',{style:'currency',currency:'EUR'}).format(n/100);
function Dashboard(){
  const [tenant,setTenant]=useState('tenant-a'),[data,setData]=useState(null),[query,setQuery]=useState(''),[filter,setFilter]=useState('all'),[page,setPage]=useState(1),[error,setError]=useState(''),[busy,setBusy]=useState(false),[revision,setRevision]=useState(0),[code,setCode]=useState(503),[count,setCount]=useState(1),[edit,setEdit]=useState(null);
  useEffect(()=>{const controller=new AbortController();setData(null);setError('');api('/api/catalog',{tenant},controller.signal).then(setData).catch(e=>{if(e.name!=='AbortError')setError(e.message)});return ()=>controller.abort()},[tenant,revision]);
  useEffect(()=>{setPage(1)},[query,filter,tenant]);
  async function mutate(payload){setBusy(true);setError('');try{await api('/api/control',{tenant,...payload});setEdit(null);setRevision(n=>n+1)}catch(e){setError(e.message)}finally{setBusy(false)}}
  const items=data?.items??[],visible=items.filter(p=>p.visible).length;
  const filtered=items.filter(p=>(filter==='all'||(filter==='visible'?p.visible:!p.visible))&&[p.name,p.productNumber,p.brand,p.category].some(v=>v.toLowerCase().includes(query.toLowerCase())));
  const pages=Math.max(1,Math.ceil(filtered.length/12)),current=Math.min(page,pages);
  return <main><header><div><small>BRO WORLD / DEVELOPER TOOLS</small><h1>Connector Sandbox</h1><p>Isolated Shopware provider simulation</p></div><span className="badge">TEST ENVIRONMENT</span></header>
  <section className="toolbar"><div className="tabs">{['tenant-a','tenant-b'].map(t=><button disabled={busy} className={tenant===t?'active':''} key={t} onClick={()=>{setTenant(t);setEdit(null)}}>{t==='tenant-a'?'Tenant A':'Tenant B'}</button>)}</div><button disabled={busy} onClick={()=>setRevision(n=>n+1)}>Refresh catalog</button></section>
  <section className="stats">{[['Total products',items.length],['Visible',visible],['Hidden',items.length-visible],['Active fault',data?.fault?data.fault.code+' × '+data.fault.remaining:'None']].map(([label,value])=><article key={label}><small>{label}</small><strong>{data?value:'—'}</strong></article>)}</section>
  <section className="panel"><div><h2>Fault simulator</h2><p>Apply a bounded failure to the selected tenant only.</p></div><div className="controls"><select aria-label="HTTP error" value={code} onChange={e=>setCode(+e.target.value)}>{[401,403,429,503].map(n=><option key={n}>{n}</option>)}</select><input aria-label="Failure count" type="number" min="1" max="10" value={count} onChange={e=>setCount(+e.target.value)}/><button disabled={busy||count<1||count>10||!Number.isInteger(count)} onClick={()=>mutate({action:'fault',code,count})}>Inject fault</button><button disabled={busy} onClick={()=>mutate({action:'fault',code:503,count:0})}>Clear</button></div></section>
  {error&&<p role="alert" className="error">{error}</p>}
  <section className="toolbar"><h2>Product catalog</h2><div className="controls"><input aria-label="Search products" placeholder="Search SKU, brand, name…" value={query} onChange={e=>setQuery(e.target.value)}/><select aria-label="Visibility filter" value={filter} onChange={e=>setFilter(e.target.value)}><option value="all">All products</option><option value="visible">Visible</option><option value="hidden">Hidden</option></select></div></section>
  {!data&&!error?<p role="status">Loading catalog…</p>:null}
  <section className="catalog">{filtered.slice((current-1)*12,current*12).map(p=><article className="product" key={p.id}>{p.visible?<img loading="lazy" src={'/api/'+tenant+'/media/'+p.id+'.svg'} alt={p.name}/>:<div className="placeholder">Hidden product</div>}<div className="details"><small>{p.productNumber} · {p.category}</small><h3>{p.name}</h3><p>{p.brand}</p><div className="price"><strong>{money(p.priceCents)}</strong><span>{p.stock} in stock</span></div><div className="controls"><button disabled={busy} onClick={()=>setEdit({id:p.id,stock:p.stock,visible:p.visible})}>Edit stock</button><button disabled={busy} onClick={()=>mutate({action:'product',id:p.id,stock:p.stock,visible:!p.visible})}>{p.visible?'Hide':'Restore'}</button></div></div></article>)}</section>
  {data&&!filtered.length&&<p>No products match your filters.</p>}
  <footer><button disabled={current===1} onClick={()=>setPage(current-1)}>Previous</button><span>Page {current} of {pages} · {filtered.length} products</span><button disabled={current===pages} onClick={()=>setPage(current+1)}>Next</button></footer>
  {edit&&<div className="modal"><form onSubmit={e=>{e.preventDefault();mutate({action:'product',...edit})}}><h2>Update stock</h2><label>Quantity<input autoFocus type="number" required min="0" max="1000000" value={edit.stock} onChange={e=>setEdit({...edit,stock:+e.target.value})}/></label><div className="controls"><button type="button" disabled={busy} onClick={()=>setEdit(null)}>Cancel</button><button disabled={busy}>Save</button></div></form></div>}
  </main>
}
createRoot(document.getElementById('root')).render(<Dashboard/>);
