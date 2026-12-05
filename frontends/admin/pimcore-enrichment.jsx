import React,{useState} from 'react';
import {useLocale} from '../shared/locale';
import {Button} from '../shared/ui';

export function PimcoreEnrichment({connectionId,product,call,action,busy}){
 const {t}=useLocale();
 const metadata=product.pimcore_metadata||{};
 const [results,setResults]=useState({});
 const [approved,setApproved]=useState({});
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
   {['categories','attributes'].includes(kind)&&Array.isArray(metadata[kind])&&metadata[kind].length>0&&metadata[kind].every(v=>typeof v==='string')&&<>
    <label><input type="checkbox" checked={!!approved[kind]} onChange={e=>setApproved(old=>({...old,[kind]:e.target.checked}))}/>{t('Approve additive import')}</label>
    <Button disabled={busy||!approved[kind]} onClick={()=>apply(kind)}>{t('Apply to catalog')}</Button>
    {results[kind]&&<p role="status">{t('Applied successfully')}</p>}
   </>}
  </div>)}
 </section>;
}
