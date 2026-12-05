export const triggerTypes=new Set(['newsletter_confirmed','cart_inactive','purchase_paid']);
export function linearEdges(nodes){return nodes.slice(1).map((n,i)=>({source:nodes[i].id,target:n.id}))}
export function orderedNodes(nodes,edges){
 const roots=nodes.filter(n=>triggerTypes.has(n.type));if(roots.length!==1)return null;
 const map=new Map(nodes.map(n=>[n.id,n])),next=new Map(),incoming=new Set();
 for(const e of edges){if(!map.has(e.source)||!map.has(e.target)||e.source===e.target||next.has(e.source)||incoming.has(e.target)||e.target===roots[0].id)return null;next.set(e.source,e.target);incoming.add(e.target)}
 const seen=new Set(),ordered=[];let id=roots[0].id;
 while(id){if(seen.has(id)||!map.has(id))return null;seen.add(id);ordered.push(map.get(id));id=next.get(id)}
 return ordered.length===nodes.length?ordered:null;
}
export function canConnect(nodes,edges,source,target){
 if(!source||!target||source===target||!nodes.some(n=>n.id===source)||!nodes.some(n=>n.id===target&&!triggerTypes.has(n.type)))return false;
 if(edges.some(e=>e.source===source||e.target===target))return false;
 const next=new Map(edges.map(e=>[e.source,e.target])),seen=new Set();let id=target;
 while(id){if(id===source||seen.has(id))return false;seen.add(id);id=next.get(id)}
 return true;
}
export function canvasPosition(n,i){const limit=v=>Math.max(-10000,Math.min(10000,Math.round(v)));return {x:limit(Number.isFinite(n.x)?n.x:0),y:limit(Number.isFinite(n.y)?n.y:i*150)}}
