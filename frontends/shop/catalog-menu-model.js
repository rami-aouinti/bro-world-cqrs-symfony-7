// Preserve API ordering and promote categories whose parent is not public.
export function categoryTree(items) {
 const nodes=new Map();
 for(const item of Array.isArray(items)?items:[]){
  if(!item||typeof item.id!=='string'||typeof item.slug!=='string'||typeof item.name!=='string'||nodes.has(item.id))continue;
  nodes.set(item.id,{...item,children:[]});
 }
 const roots=[];
 for(const node of nodes.values()){
  const parent=nodes.get(node.parent_id);
  const seen=new Set([node.id]);
  let cursor=parent,cycle=false;
  while(cursor){if(seen.has(cursor.id)){cycle=true;break}seen.add(cursor.id);cursor=nodes.get(cursor.parent_id)}
  if(parent&&!cycle)parent.children.push(node);else roots.push(node);
 }
 return roots;
}
export function categoryHref(slug){return '/catalog'+(slug?'?'+new URLSearchParams({category:slug}).toString():'')}
