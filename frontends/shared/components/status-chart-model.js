const palette={paid:'#22a06b',captured:'#22a06b',completed:'#22a06b',delivered:'#22a06b',approved:'#22a06b',cancelled:'#dc5266',failed:'#dc5266',declined:'#dc5266',rejected:'#dc5266',pending:'#e2a138',authorized:'#e2a138',processing:'#4385e8',refunded:'#9864db',partially_refunded:'#9864db',unknown:'#8793a5'};
export function statusSegments(rows){
 const counts=new Map();
 for(const row of rows){const key=String(row.status||'unknown').toLowerCase();counts.set(key,(counts.get(key)||0)+1)}
 let offset=0;
 return [...counts].sort((a,b)=>b[1]-a[1]||a[0].localeCompare(b[0])).map(([status,count])=>{const percent=count/rows.length*100;const segment={status,count,percent,offset,color:palette[status]||'#8793a5'};offset+=percent;return segment});
}
