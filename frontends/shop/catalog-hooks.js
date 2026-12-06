import {useEffect,useState} from 'react';
import {useInfiniteQuery} from '@tanstack/react-query';
import {nextCatalogPage,mergeCatalogPages} from './infinite-catalog-model.js';
import {api} from '../shared/api';
import {catalogPaths} from '../shared/catalog-api';
import {useResource} from '../shared/use-resource';

export function useCatalog(params){
 const initialPage=Math.max(1,Math.min(500,Number(new URLSearchParams(params).get('page'))||1));
 const products=useInfiniteQuery({queryKey:['store-infinite-catalog',params],initialPageParam:initialPage,queryFn:({pageParam,signal})=>{const p=new URLSearchParams(params);p.set('page',String(pageParam));return api(catalogPaths.products(p),{signal})},getNextPageParam:(last,pages,current)=>nextCatalogPage(last,current),staleTime:30000,gcTime:300000,retry:1,refetchInterval:60000});
 const categories=useResource(api,catalogPaths.categories());
 const brands=useResource(api,catalogPaths.brands());
 const first=products.data?.pages[0];
 return {data:first?{...first,items:mergeCatalogPages(products.data.pages)}:null,error:!first&&products.isError?(products.error?.message||'Erreur de chargement'):'',refresh:products.refetch,facets:first?.facets||{},taxonomy:categories.data?.items||[],brands:brands.data?.items||[],taxonomyError:categories.error||brands.error,hasNextPage:products.hasNextPage,fetchNextPage:products.fetchNextPage,isFetchingNextPage:products.isFetchingNextPage,isFetching:products.isFetching,nextError:products.isFetchNextPageError};
}
export function useProduct(id){
 return useResource(api,id?catalogPaths.product(id):null);
}
export function useSuggestions(value,enabled){
 const query=value.trim();
 const [result,setResult]=useState({query:'',items:[],status:'idle'}),[revision,setRevision]=useState(0);
 useEffect(()=>{
  if(!enabled||query.length<2)return;
  const controller=new AbortController();
  const timer=setTimeout(()=>{
   setResult({query,items:[],status:'loading'});
   api(catalogPaths.suggestions(query),{signal:controller.signal})
    .then(d=>{if(!controller.signal.aborted)setResult({query,items:Array.isArray(d?.items)?d.items.slice(0,8):[],status:'ready'})})
    .catch(()=>{if(!controller.signal.aborted)setResult({query,items:[],status:'error'})});
  },250);
  return()=>{clearTimeout(timer);controller.abort()};
 },[query,enabled,revision]);
 const current=enabled&&query.length>=2?(result.query===query?result:{query,items:[],status:'loading'}):{items:[],status:'idle'};
 return {...current,retry:()=>setRevision(v=>v+1)};
}
export function useCatalogView(){
 const [view,setView]=useState(()=>{try{return localStorage.getItem('bro-world-catalog-view')==='list'?'list':'grid'}catch{return 'grid'}});
 function changeView(value){setView(value);try{localStorage.setItem('bro-world-catalog-view',value)}catch{}}
 return [view,changeView];
}
