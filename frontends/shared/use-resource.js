import {useCallback} from 'react';
import {useQuery,useQueryClient} from '@tanstack/react-query';
import {api} from './api';
const scopes=new WeakMap();
let nextScope=0;
function scopeFor(call){
 if(!scopes.has(call))scopes.set(call,++nextScope);
 return scopes.get(call);
}
export function useResource(call,path){
 const client=useQueryClient();
 const scope=scopeFor(call);
 const publicCatalog=call===api&&typeof path==='string'&&/^\/api\/catalog\/(products|taxonomy)(?:\/|\?|$)/.test(path)&&!path.includes('/admin');
 const queryKey=['resource',scope,path];
 const query=useQuery({queryKey,enabled:!!path,queryFn:({signal})=>call(path,{signal}),staleTime:publicCatalog?30000:0,gcTime:publicCatalog?300000:0,retry:(count,error)=>publicCatalog&&count<1&&(!error?.status||error.status>=500)});
 const refresh=useCallback(()=>client.invalidateQueries({queryKey:['resource',scope],refetchType:'active'}),[client,scope]);
 return {data:!path||query.isFetching||query.isError?null:query.data??null,error:path&&query.isError?(query.error?.message||'Erreur de chargement'):'',refresh,isFetching:query.isFetching};
}
