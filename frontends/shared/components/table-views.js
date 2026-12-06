import {normalizeTablePreferences} from './data-table-model.js';
export const densities=Object.freeze(['compact','standard','comfortable']);
export const normalizeDensity=value=>densities.includes(value)?value:'standard';
export function normalizeLayout(value,columns){
 const prefs=normalizeTablePreferences(value?.prefs,columns);
 const keys=new Set(columns.map(c=>c.key));
 const left=[...new Set(Array.isArray(value?.pinning?.left)?value.pinning.left.filter(k=>keys.has(k)):[])].slice(0,2);
 return {prefs,pinning:{left,right:[]},density:normalizeDensity(value?.density)};
}
export function normalizeViews(value,columns){
 if(!Array.isArray(value))return [];
 const names=new Set();
 return value.flatMap(view=>{
  const name=typeof view?.name==='string'?view.name.trim().slice(0,60):'';
  if(!name||names.has(name))return [];
  names.add(name);return [{name,layout:normalizeLayout(view.layout,columns)}];
 }).slice(0,12);
}
export function saveView(views,name,layout,columns){
 name=typeof name==='string'?name.trim().slice(0,60):'';
 if(!name)return normalizeViews(views,columns);
 return normalizeViews([{name,layout},...views.filter(v=>v.name!==name)],columns);
}
