export function transferColumnBlock(columns,from,to){
 if(!Array.isArray(columns)||!from||!to||![from.column,from.index,to.column,to.index].every(Number.isInteger))return columns;
 const a=columns[from.column],b=columns[to.column];
 if(!Array.isArray(a)||!Array.isArray(b)||from.index<0||from.index>=a.length||to.index<0||to.index>b.length)return columns;
 if(from.column===to.column&&(from.index===to.index||from.index+1===to.index))return columns;
 const next=columns.map(c=>[...c]);const [item]=next[from.column].splice(from.index,1);
 next[to.column].splice(to.index-(from.column===to.column&&from.index<to.index?1:0),0,item);return next;
}
export function normalizeTemplates(value){
 if(!Array.isArray(value))return [];
 return value.filter(t=>t&&typeof t.id==='string'&&typeof t.name==='string'&&t.name.trim()&&t.name.length<=100&&typeof t.html==='string'&&t.html.length>0&&t.html.length<=19000).slice(0,30);
}
