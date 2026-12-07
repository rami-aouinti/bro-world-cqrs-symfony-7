export const categories=Object.freeze([{id:'all',name:'All connectors'},{id:'commerce',name:'E-commerce'},{id:'pim',name:'PIM / DAM'},{id:'erp',name:'ERP'}]);
const names={'products.read':'Read products','products.delta':'Incremental product import','orders.read':'Read orders','orders.write':'Write orders','stock.read':'Read inventory','stock.write':'Update inventory','attributes.read':'Read attributes','assets.read':'Read digital assets'};
export function capabilityLabel(value){return names[value]||value}
export function filterConnectors(items,category='all',search=''){
 const query=search.trim().toLowerCase();
 return (Array.isArray(items)?items:[]).filter(item=>item&&typeof item.id==='string'&&typeof item.name==='string'&&(category==='all'||item.category===category)&&(!query||[item.id,item.name,item.category,...(Array.isArray(item.platform_capabilities)?item.platform_capabilities:[])].some(value=>String(value).toLowerCase().includes(query))));
}
export function connectorCapabilities(item){
 const implemented=[...new Set(Array.isArray(item.platform_capabilities)?item.platform_capabilities.filter(x=>typeof x==='string'):[])];
 const planned=[...new Set(Array.isArray(item.planned_capabilities)?item.planned_capabilities.filter(x=>typeof x==='string'&&!implemented.includes(x)):[])];
 return {implemented,planned};
}
