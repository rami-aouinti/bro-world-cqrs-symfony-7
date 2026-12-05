import React from 'react';
import {useQuery} from '@tanstack/react-query';
import {api} from '../shared/api';
import {ProductSectionSkeleton} from './skeletons';
import {ProductCarousel} from './home/ProductCarousel';
import {recommendationIds,orderedProducts} from './recommendation-model.js';
export function Recommendations({product}){
 const query=useQuery({queryKey:['product-copurchases',product.id],staleTime:60000,retry:1,queryFn:async({signal})=>{
 const result=await api('/api/recommendation/public/products/'+encodeURIComponent(product.id),{signal});
 const ids=recommendationIds(result?.items,[product.id],8);
 if(!ids.length)return [];
 const batch=await api('/api/catalog/public/products/batch?'+new URLSearchParams({ids:ids.join(',')}),{signal});
 return orderedProducts(ids,batch?.items);
 }});
 const bought=query.data||[];
 const blocked=new Set([product.id,...bought.map(p=>p.id)]);
 const similar=(Array.isArray(product.suggestions)?product.suggestions:[]).filter(p=>p?.id&&!blocked.has(p.id));
 return <>{query.isPending&&!similar.length?<ProductSectionSkeleton title="Vous aimerez peut-être aussi" carousel/>:null}
 <ProductCarousel title="recommendation.boughtTogether" kicker="recommendation.purchaseSignal" products={bought}/>
 <ProductCarousel title="Vous aimerez peut-être aussi" products={similar}/></>;
}
