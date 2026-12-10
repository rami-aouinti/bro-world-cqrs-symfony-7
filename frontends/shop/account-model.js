export const accountTabs=Object.freeze(['information','addresses','invoices','wishlist','cards','loyalty','orders']);
export function activeAccountTab(value){return accountTabs.includes(value)?value:'information'}
export function accountReturnPath(value){return typeof value==='string'&&(value==='/checkout'||/^\/orders\/[a-f0-9-]{36}$/i.test(value))?value:null}
export function filterInvoices(items,query='',status='all'){
 const term=String(query).trim().toLowerCase();
 return (Array.isArray(items)?items:[]).filter(item=>(status==='all'||(status==='ready'&&item.documentReady===true)||(status==='pending'&&item.documentReady!==true))&&(!term||String(item.number??'').toLowerCase().includes(term)));
}
