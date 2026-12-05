export function moveBlock(blocks,from,to){
 if(!Number.isInteger(from)||!Number.isInteger(to)||from<0||to<0||from>=blocks.length||to>=blocks.length||from===to)return blocks;
 const next=[...blocks];next.splice(to,0,next.splice(from,1)[0]);return next;
}
export function duplicateBlock(blocks,index){
 if(!Number.isInteger(index)||index<0||index>=blocks.length)return blocks;
 const next=[...blocks];next.splice(index+1,0,blocks[index]);return next;
}
export function removeBlock(blocks,index){
 return Number.isInteger(index)&&index>=0&&index<blocks.length?blocks.filter((_,i)=>i!==index):blocks;
}
