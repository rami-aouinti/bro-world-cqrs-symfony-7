import {useCallback,useEffect} from 'react';
import {useQuery,useQueryClient} from '@tanstack/react-query';
import {api} from './api';
import {resourceGroup,nextPagePath,affectedResourceGroups,publicCatalogCache} from './query-policy.js';
const scopes=new WeakMap();
let nextScope=0;
function scopeFor(call){
 if(!scopes.has(call))scopes.set(call,++nextScope);
 return scopes.get(call);
}
function options(call,scope,path){
 const cache=call===api?publicCatalogCache(path):null;
 return {queryKey:['resource',scope,resourceGroup(path),path],queryFn:({signal})=>call(path,{signal}),staleTime:cache?.staleTime??0,gcTime:cache?.gcTime??0,retry:(count,error)=>!!cache&&count<1&&(!error?.status||error.status>=500)};
}
export function useResource(call,path){
 const client=useQueryClient();
 const scope=scopeFor(call),group=resourceGroup(path);
 const query=useQuery({...options(call,scope,path),enabled:!!path});
 useEffect(()=>{
  if(call!==api||group!=='catalog'||query.isFetching||query.isError)return;
  const next=nextPagePath(path,query.data);
  if(next)void client.prefetchQuery(options(call,scope,next));
 },[call,scope,group,path,query.data,query.isFetching,query.isError,client]);
 const refresh=useCallback(()=>client.invalidateQueries({predicate:q=>q.queryKey[0]==='resource'&&q.queryKey[1]===scope&&affectedResourceGroups(group).includes(q.queryKey[2]),refetchType:'active'}),[client,scope,group]);
 const refreshAll=useCallback(()=>client.invalidateQueries({queryKey:['resource',scope],refetchType:'active'}),[client,scope]);
 return {data:!path||query.isError?null:query.data??null,error:path&&query.isError?(query.error?.message||'Erreur de chargement'):'',failure:path&&query.isError?query.error:null,refresh,refreshAll,isFetching:query.isFetching};
}
