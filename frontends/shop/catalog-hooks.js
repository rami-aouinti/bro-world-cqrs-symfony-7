import {useEffect,useState} from 'react';
import {api} from '../shared/api';
import {catalogPaths} from '../shared/catalog-api';
import {useResource} from '../shared/use-resource';

export function useCatalog(params){
 const products=useResource(api,catalogPaths.products(params));
 const categories=useResource(api,catalogPaths.categories());
 const brands=useResource(api,catalogPaths.brands());
 const [facets,setFacets]=useState({});
 useEffect(()=>{if(products.data)setFacets(products.data.facets||{})},[products.data]);
 return {data:products.data,error:products.error,refresh:products.refresh,facets,
  taxonomy:categories.data?.items||[],brands:brands.data?.items||[],
  taxonomyError:categories.error||brands.error};
}
export function useProduct(id){
 return useResource(api,id?catalogPaths.product(id):null);
}
export function useSuggestions(value,enabled){
 const query=value.trim();
 const [result,setResult]=useState({query:'',items:[],status:'idle'});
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
 },[query,enabled]);
 return enabled&&query.length>=2?(result.query===query?result:{query,items:[],status:'loading'}):{items:[],status:'idle'};
}
export function useCatalogView(){
 const [view,setView]=useState(()=>{try{return localStorage.getItem('bro-world-catalog-view')==='list'?'list':'grid'}catch{return 'grid'}});
 function changeView(value){setView(value);try{localStorage.setItem('bro-world-catalog-view',value)}catch{}}
 return [view,changeView];
}
