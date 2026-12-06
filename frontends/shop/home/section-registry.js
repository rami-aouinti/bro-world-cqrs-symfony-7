import {createExtensionRegistry} from '../../shared/platform/extensions.js';
export function createSectionRegistry(renderers){
 const registry=createExtensionRegistry();
 Object.entries(renderers).forEach(([id,render],order)=>registry.register('homepage',{id,order,render}));
 return registry;
}
export function resolveSections(registry,layout){
 const entries=registry.list('homepage'),byId=new Map(entries.map(entry=>[entry.id,entry]));
 const ids=Array.isArray(layout)?layout:entries.map(entry=>entry.id);
 return [...new Set(ids)].filter(id=>byId.has(id)).map(id=>byId.get(id));
}
