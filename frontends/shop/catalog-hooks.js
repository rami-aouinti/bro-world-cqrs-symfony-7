import {normalizeSearch} from './search-model.js';
import {useEffect,useState} from 'react';
import {useInfiniteQuery,useQuery} from '@tanstack/react-query';
import {nextCatalogPage,mergeCatalogPages} from './infinite-catalog-model.js';
import {api} from '../shared/api';
import {catalogPaths} from '../shared/catalog-api';
import {useResource} from '../shared/use-resource';

export function useCatalog(params){
 const initialPage=Math.max(1,Math.min(500,Number(new URLSearchParams(params).get('page'))||1));
 const products=useInfiniteQuery({queryKey:['store-infinite-catalog',params],initialPageParam:initialPage,queryFn:({pageParam,signal})=>{const p=new URLSearchParams(params);p.set('page',String(pageParam));return api(catalogPaths.products(p),{signal})},getNextPageParam:(last,pages,current)=>nextCatalogPage(last,current),staleTime:30000,gcTime:300000,retry:1,refetchInterval:query=>(query.state.data?.pages?.length||0)>1?false:60000,refetchIntervalInBackground:false});
 const categories=useResource(api,catalogPaths.categories());
 const brands=useResource(api,catalogPaths.brands());
 const first=products.data?.pages[0];
 return {data:first?{...first,items:mergeCatalogPages(products.data.pages)}:null,error:!first&&products.isError?(products.error?.message||'Erreur de chargement'):'',refresh:products.refetch,facets:first?.facets||{},taxonomy:categories.data?.items||[],brands:brands.data?.items||[],taxonomyError:categories.error||brands.error,hasNextPage:products.hasNextPage,fetchNextPage:products.fetchNextPage,isFetchingNextPage:products.isFetchingNextPage,isFetching:products.isFetching,nextError:products.isFetchNextPageError};
}
export function useProduct(id){
 return useResource(api,id?catalogPaths.product(id):null);
}
export function useSuggestions(value,enabled){
 const query=normalizeSearch(value);
 const [debounced,setDebounced]=useState('');
 useEffect(()=>{const timer=setTimeout(()=>setDebounced(query),250);return()=>clearTimeout(timer)},[query]);
 const active=enabled&&query.length>=2;
 const result=useQuery({queryKey:['store-suggestions',debounced],enabled:active&&debounced===query,queryFn:async({signal})=>{
  const data=await api(catalogPaths.suggestions(debounced),{signal});
  return Array.isArray(data?.items)?data.items.filter(p=>p?.id).slice(0,8):[];
 },staleTime:60000,gcTime:300000,retry:false});
 if(!active)return {items:[],status:'idle',retry:result.refetch};
 if(debounced!==query)return {items:[],status:'loading',retry:result.refetch};
 return {items:result.data||[],status:result.isError?'error':result.isPending?'loading':'ready',retry:result.refetch};
}
export function useCatalogView(){
 const [view,setView]=useState(()=>{try{return localStorage.getItem('bro-world-catalog-view')==='list'?'list':'grid'}catch{return 'grid'}});
 function changeView(value){setView(value);try{localStorage.setItem('bro-world-catalog-view',value)}catch{}}
 return [view,changeView];
}
