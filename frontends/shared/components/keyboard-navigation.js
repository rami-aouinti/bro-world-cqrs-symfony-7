export function moveIndex(index,key,count){
 if(count<=0)return -1;
 if(key==='Home')return 0;
 if(key==='End')return count-1;
 if(key==='ArrowDown')return (Math.max(-1,index)+1)%count;
 if(key==='ArrowUp')return index<=0?count-1:index-1;
 return Math.min(count-1,Math.max(0,index));
}
export function moveTabIndex(index,key,count,rtl=false){
 if(key==='ArrowRight')return moveIndex(index,rtl?'ArrowUp':'ArrowDown',count);
 if(key==='ArrowLeft')return moveIndex(index,rtl?'ArrowDown':'ArrowUp',count);
 return moveIndex(index,key,count);
}
