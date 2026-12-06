export function resourceGroup(path){
 if(typeof path!=='string')return 'unknown';
 return /^\/api\/([a-z0-9-]+)(?:\/|\?|$)/.exec(path)?.[1]||'other';
}
export function nextPagePath(path,data){
 if(typeof path!=='string'||!/^\/api\/catalog\/products(?:\/page|\/search)?\?/.test(path)||!data||!Array.isArray(data.items))return null;
 const split=path.indexOf('?'),params=new URLSearchParams(path.slice(split+1));
 if(params.has('cursor')||params.has('after')||params.has('search_after'))return null;
 const page=Number(data.page??params.get('page')??1),limit=Number(data.limit??params.get('limit')),total=Number(data.total);
 if(!Number.isInteger(page)||page<1||!Number.isInteger(limit)||limit<1||limit>100||!Number.isSafeInteger(total)||total<=page*limit||page>=Math.floor(10000/limit))return null;
 params.set('page',String(page+1));
 return path.slice(0,split)+'?'+params;
}

const relatedGroups={
 orders:['orders','payments','billing','returns','inventory','shipping','reporting'],
 payments:['payments','orders','billing','returns','reporting'],
 returns:['returns','orders','payments','billing','inventory','reporting'],
 shipping:['shipping','orders'],
 billing:['billing','orders','reporting'],
 inventory:['inventory','catalog'],
 catalog:['catalog','inventory'],
};
export function affectedResourceGroups(group){
 return Object.hasOwn(relatedGroups,group)?[...relatedGroups[group]]:[group];
}

/** Never cache authenticated resources through this public policy. */
export function publicCatalogCache(path){
 if(typeof path!=='string')return null;
 const pathname=path.split('?')[0];
 if(['/api/catalog/public/categories','/api/catalog/public/brands'].includes(pathname))return {staleTime:120000,gcTime:300000};
 if(/^\/api\/catalog\/public\/products\/[^/]+$/.test(pathname)&&!pathname.endsWith('/batch'))return {staleTime:15000,gcTime:120000};
 return null;
}
