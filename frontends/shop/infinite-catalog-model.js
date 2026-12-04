export function nextCatalogPage(last,current){
 const limit=Number(last?.limit)||20,total=Number(last?.total);
 return current<500 && Array.isArray(last?.items) && last.items.length>0 && (Number.isFinite(total)?current*limit<total:last.items.length>=limit)?current+1:undefined;
}
export function mergeCatalogPages(pages){
 const seen=new Set();return pages.flatMap(page=>page.items||[]).filter(item=>{if(seen.has(item.id))return false;seen.add(item.id);return true});
}
