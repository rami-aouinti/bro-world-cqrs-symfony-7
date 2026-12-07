import {layoutNodes} from './infrastructure-model.js';
export function viewKey(mode,workflow,direction){return ['bro-world:infra-layout:v1',mode,mode==='business'?workflow:'all',direction].join(':')}
export function readPositions(storage,key){
 try{const rows=JSON.parse(storage.getItem(key)||'[]');if(!Array.isArray(rows))return new Map();return new Map(rows.slice(0,2000).filter(r=>Array.isArray(r)&&typeof r[0]==='string'&&Number.isFinite(r[1]?.x)&&Number.isFinite(r[1]?.y)&&Math.abs(r[1].x)<1e6&&Math.abs(r[1].y)<1e6))}catch{return new Map()}
}
export function writePosition(storage,key,id,position){
 if(typeof id!=='string'||!Number.isFinite(position?.x)||!Number.isFinite(position?.y)||Math.abs(position.x)>=1e6||Math.abs(position.y)>=1e6)return false;
 try{const map=readPositions(storage,key);map.set(id,{x:position.x,y:position.y});storage.setItem(key,JSON.stringify([...map].slice(-2000)));return true}catch{return false}
}
export function clearPositions(storage,key){try{storage.removeItem(key);return true}catch{return false}}
export function orientedLayout(nodes,edges,direction='vertical'){
 const base=layoutNodes(nodes,edges);
 if(direction!=='horizontal')return base;
 return new Map([...base].map(([id,p])=>[id,{x:p.y/125*340,y:p.x/290*150}]));
}
export function neighborhood(id,edges){const ids=new Set([id]);for(const e of edges){if(e.source===id)ids.add(e.target);if(e.target===id)ids.add(e.source)}return ids}
