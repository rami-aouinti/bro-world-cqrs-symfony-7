import React,{useState} from 'react';
import {ReactFlow,Background,Controls,MarkerType} from '@xyflow/react';
import '@xyflow/react/dist/style.css';
import {Button} from '../shared/ui';
import {useLocale} from '../shared/locale';
const sources=['sku','name','stock','active','updated_at'];
const transforms={sku:['identity'],name:['identity','trim','uppercase','lowercase'],stock:['identity','integer'],active:['identity','boolean']};
const example={sku:'SKU-001',name:' Sample product ',stock:12,active:true,updated_at:'2026-12-05T12:00:00Z'};
export function IntegrationMapping({record,call,action,busy,onSaved}){
 const {t}=useLocale(),[rules,setRules]=useState(record.rules),[sample,setSample]=useState(JSON.stringify(example,null,2)),[preview,setPreview]=useState(null);
 const path='/api/integration/admin/connections/'+record.id+'/mapping';
 const edit=(target,patch)=>{setRules(old=>old.map(r=>r.target===target?{...r,...patch}:r));setPreview(null)};
 const nodes=[...sources.map((s,i)=>({id:'s:'+s,position:{x:0,y:i*75},data:{label:s},type:'input',draggable:false})),...rules.map((r,i)=>({id:'t:'+r.target,position:{x:350,y:i*85},data:{label:r.target+' · '+r.transform},type:'output',draggable:false}))];
 const edges=rules.map(r=>({id:r.target,source:'s:'+r.source,target:'t:'+r.target,markerEnd:{type:MarkerType.ArrowClosed},animated:r.transform!=='identity'}));
 const connect=e=>{const target=e.target?.slice(2),source=e.source?.slice(2);if(target!=='sku'&&transforms[target]&&sources.includes(source))edit(target,{source})};
 return <div className="bw-integration-form"><p className="muted">{t('Map normalized connector fields. External identity and SKU remain unchanged.')}</p>
 <div style={{height:380,border:'1px solid var(--border)',borderRadius:12}}><ReactFlow nodes={nodes} edges={edges} fitView nodesDraggable={false} edgesReconnectable={false} deleteKeyCode={null} onConnect={connect}><Background/><Controls showInteractive={false}/></ReactFlow></div>
 {rules.map(r=><div key={r.target} className="row"><strong>{t(r.target)}</strong><select aria-label={t(r.target)+' source'} disabled={busy||r.target==='sku'} value={r.source} onChange={e=>edit(r.target,{source:e.target.value})}>{sources.map(s=><option key={s}>{s}</option>)}</select><select aria-label={t(r.target)+' transform'} disabled={busy||r.target==='sku'} value={r.transform} onChange={e=>edit(r.target,{transform:e.target.value})}>{transforms[r.target].map(s=><option key={s}>{s}</option>)}</select></div>)}
 <Button variant="secondary" disabled={busy} onClick={()=>{setRules(record.rules.map(r=>({...r,source:r.target,transform:'identity'})));setPreview(null)}}>{t('Reset to defaults')}</Button>
 <label>{t('Sample JSON')}<textarea rows={7} value={sample} onChange={e=>{setSample(e.target.value);setPreview(null)}}/></label>
 <div className="row"><Button variant="secondary" disabled={busy} onClick={()=>action(async()=>setPreview(await call(path+'/preview',{method:'POST',body:{rules,sample:JSON.parse(sample)}})))}>{t('Preview mapping')}</Button><Button loading={busy} disabled={!preview} onClick={()=>action(async()=>{await call(path,{method:'PUT',body:{version:record.version,rules}});onSaved(t('Saved'))})}>{t('Save mapping')}</Button></div>
 {preview&&<pre className="bw-integration-json">{JSON.stringify(preview,null,2)}</pre>}
 </div>
}
