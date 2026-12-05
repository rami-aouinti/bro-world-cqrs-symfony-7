import React,{useEffect,useRef} from 'react';

// Native dialog provides top-layer focus containment and background inertness.
export function DialogSurface({open,onClose,closeDisabled=false,dismissOnBackdrop=false,children,...props}){
 const ref=useRef(null),pointer=useRef(false);
 useEffect(()=>{
  const dialog=ref.current;
  if(open&&!dialog.open)dialog.showModal();
  if(!open&&dialog.open)dialog.close();
  return()=>{if(dialog.open)dialog.close()};
 },[open]);
 const requestClose=()=>{if(!closeDisabled)onClose?.()};
 return <dialog {...props} ref={ref} onCancel={event=>{event.preventDefault();requestClose()}}
  onPointerDown={event=>{pointer.current=event.target===ref.current}}
  onClick={event=>{if(dismissOnBackdrop&&pointer.current&&event.target===ref.current)requestClose();pointer.current=false}}>
  {children}
 </dialog>;
}
