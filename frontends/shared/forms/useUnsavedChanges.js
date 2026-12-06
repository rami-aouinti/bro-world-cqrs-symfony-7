import {useEffect,useCallback} from 'react';
import {usePremiumAlert} from '../components/PremiumAlert';
export function useUnsavedChanges(dirty){
 const ask=usePremiumAlert();
 useEffect(()=>{
  if(!dirty)return;
  const guard=event=>{event.preventDefault();event.returnValue=''};
  window.addEventListener('beforeunload',guard);
  return()=>window.removeEventListener('beforeunload',guard);
 },[dirty]);
 return useCallback(action=>{
  if(!dirty)return action();
  return ask({title:'alert.unsaved.title',message:'Abandonner les modifications non enregistrées ?',variant:'warning',confirmLabel:'alert.discard'}).then(accepted=>{if(accepted)return action()});
 },[dirty,ask]);
}
