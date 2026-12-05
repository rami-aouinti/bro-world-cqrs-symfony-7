export function galleryStep(index,delta,count){
 if(count<=0)return 0;
 return ((Math.min(Math.max(0,index),count-1)+delta)%count+count)%count;
}
export function swipeDirection(dx,dy,rtl=false){
 if(Math.abs(dx)<45||Math.abs(dx)<Math.abs(dy)*1.3)return 0;
 return (dx<0?1:-1)*(rtl?-1:1);
}
