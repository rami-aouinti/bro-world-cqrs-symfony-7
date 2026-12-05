import {useEffect,useCallback} from 'react';
import {useLocale} from '../locale';
export function useUnsavedChanges(dirty){
 const {t}=useLocale();
 useEffect(()=>{
  if(!dirty)return;
  const guard=event=>{event.preventDefault();event.returnValue=''};
  window.addEventListener('beforeunload',guard);
  return()=>window.removeEventListener('beforeunload',guard);
 },[dirty]);
 return useCallback(action=>{
  if(!dirty||window.confirm(t('Abandonner les modifications non enregistrées ?')))action();
 },[dirty,t]);
}
