import React,{useState} from 'react';
import {useLocale} from '../shared/locale';
import {Button} from '../shared/ui';

export function PimcoreEnrichment({jobId,connectionId,product,call,action,busy}){
 const {t}=useLocale();
 const metadata=product.pimcore_metadata||{};
 const [results,setResults]=useState({});
 const [approved,setApproved]=useState({});
 const [variant,setVariant]=useState('');
 const endpoint=kind=>'/api/catalog/integrations/connections/'+encodeURIComponent(connectionId)+'/products/'+encodeURIComponent(product.external_id)+'/enrichment/'+kind;
 const image=index=>action(async()=>{
  const asset=await call('/api/integration/admin/jobs/'+encodeURIComponent(jobId)+'/staged-products/'+encodeURIComponent(product.external_id)+'/pimcore-asset',{method:'POST',body:{approved:true,index}});
  await call(endpoint('images'),{method:'POST',body:{approved:true,values:{data:asset.data,position:index,alt_text:product.name||''}}});
  setResults(old=>({...old,['image'+index]:true}));
 });
 const createVariant=()=>action(async()=>{
  const values=JSON.parse(variant);
  await call(endpoint('variants'),{method:'POST',body:{approved:true,values}});
  setResults(old=>({...old,variants:true}));
 });
 const apply=kind=>action(async()=>{
  const values=metadata[kind];
  if(!Array.isArray(values)||!values.length||!values.every(v=>typeof v==='string'))throw new Error('Expected a list of strings');
  const result=await call('/api/catalog/integrations/connections/'+encodeURIComponent(connectionId)+'/products/'+encodeURIComponent(product.external_id)+'/enrichment/'+kind,{method:'POST',body:{approved:true,values}});
  setResults(old=>({...old,[kind]:result}));
 });
 return <section className="bw-integration-form"><h3>{t('Pimcore metadata')}</h3>
  <p>{t('Import the product first. Existing assignments are preserved; unknown codes must be mapped in Catalog.')}</p>
  {['categories','attributes','images','variants','description'].filter(k=>metadata[k]!=null).map(kind=><div key={kind}>
   <strong>{t(kind)}</strong><pre style={{whiteSpace:'pre-wrap',overflowWrap:'anywhere'}}>{JSON.stringify(metadata[kind],null,2)}</pre>
   {kind==='images'&&Array.isArray(metadata.images)&&metadata.images.slice(0,20).map((value,index)=>typeof value==='string'&&<div key={index}><label><input type="checkbox" checked={!!approved['image'+index]} onChange={e=>setApproved(old=>({...old,['image'+index]:e.target.checked}))}/>{t('Approve image import')} {index+1}</label><Button disabled={busy||!approved['image'+index]} onClick={()=>image(index)}>{t('Import image')}</Button>{results['image'+index]&&<p role="status">{t('Applied successfully')}</p>}</div>)}
   {kind==='variants'&&<><label>{t('Variant details (JSON)')}<textarea value={variant} onChange={e=>setVariant(e.target.value)} placeholder={'{"sku":"SKU-RED","name":"Red product","description":"Description","cents":1000,"attributes":["color=Red"]}'}/></label><label><input type="checkbox" checked={!!approved.variants} onChange={e=>setApproved(old=>({...old,variants:e.target.checked}))}/>{t('Approve variant creation')}</label><Button disabled={busy||!approved.variants||!variant} onClick={createVariant}>{t('Create draft variant')}</Button>{results.variants&&<p role="status">{t('Applied successfully')}</p>}</>}
   {['categories','attributes'].includes(kind)&&Array.isArray(metadata[kind])&&metadata[kind].length>0&&metadata[kind].every(v=>typeof v==='string')&&<>
    <label><input type="checkbox" checked={!!approved[kind]} onChange={e=>setApproved(old=>({...old,[kind]:e.target.checked}))}/>{t('Approve additive import')}</label>
    <Button disabled={busy||!approved[kind]} onClick={()=>apply(kind)}>{t('Apply to catalog')}</Button>
    {results[kind]&&<p role="status">{t('Applied successfully')}</p>}
   </>}
  </div>)}
 </section>;
}
