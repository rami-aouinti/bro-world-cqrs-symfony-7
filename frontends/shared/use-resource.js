import {useCallback,useEffect,useState} from 'react';
export function useResource(call,path){
 const [state,setState]=useState({data:null,error:''}),[revision,setRevision]=useState(0);
 const refresh=useCallback(()=>setRevision(v=>v+1),[]);
 useEffect(()=>{
  const controller=new AbortController();let active=true;
  setState({data:null,error:''});
  if(path) Promise.resolve().then(()=>call(path,{signal:controller.signal})).then(data=>{if(active)setState({data,error:''})}).catch(error=>{if(active&&!controller.signal.aborted)setState({data:null,error:error.message||'Erreur de chargement'})});
  return()=>{active=false;controller.abort()};
 },[call,path,revision]);
 return {...state,refresh};
}
