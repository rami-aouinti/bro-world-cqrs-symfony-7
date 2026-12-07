import {connectPlans} from './connect-plans.js';
export const connectors=Object.freeze(['Shopware','Sylius','Akeneo','Pimcore','Odoo','SAP']);
export function planFor(id){return connectPlans.find(p=>p.id===id)??null}
export function normalizeSelection(values,planId){
 const plan=planFor(planId);
 if(!plan||!Array.isArray(values))return [];
 return [...new Set(values.filter(v=>connectors.includes(v)))].slice(0,plan.connections);
}
export function toggleConnector(values,connector,planId){
 const selected=normalizeSelection(values,planId);
 if(!connectors.includes(connector))return selected;
 if(selected.includes(connector))return selected.filter(v=>v!==connector);
 return normalizeSelection([...selected,connector],planId);
}
export function validDemoName(name){return typeof name==='string'&&name.trim().length>=2&&name.trim().length<=80}
export function createDemoWorkspace(name,planId,selection){
 if(!validDemoName(name)||!planFor(planId))throw new Error('Invalid demo configuration');
 return {name:name.trim(),planId,connectors:normalizeSelection(selection,planId)};
}
