import React from 'react';
import {Button} from '../shared/ui';
import {useLocale} from '../shared/locale';
export function NewsletterBlockEditor({blocks=[],onChange}){
 const {t}=useLocale();
 const update=(i,patch)=>onChange(blocks.map((b,j)=>j===i?{...b,...patch}:b));
 const move=(i,d)=>{const copy=[...blocks];[copy[i],copy[i+d]]=[copy[i+d],copy[i]];onChange(copy)};
 return <section className="bw-email-designer"><h3>{t('Email blocks')}</h3><div className="row">{['heading','text','image','button','divider'].map(type=><Button key={type} type="button" variant="secondary" disabled={blocks.length>=20} onClick={()=>onChange([...blocks,{type,...(type==='divider'?{}:{text:''}),...(['image','button'].includes(type)?{url:''}:{})}])}>+ {t(type)}</Button>)}</div>{blocks.map((b,i)=><div className="card bw-email-block" key={i}><div className="row"><strong>{i+1}. {t(b.type)}</strong><Button type="button" variant="secondary" disabled={i===0} onClick={()=>move(i,-1)}>↑</Button><Button type="button" variant="secondary" disabled={i===blocks.length-1} onClick={()=>move(i,1)}>↓</Button><Button type="button" variant="secondary" onClick={()=>onChange(blocks.filter((_,j)=>j!==i))}>{t('Delete')}</Button></div>{b.type!=='divider'&&<label>{t(b.type==='image'?'Alternative text':'Text')}{b.type==='text'?<textarea required rows={3} maxLength={2000} value={b.text} onChange={e=>update(i,{text:e.target.value})}/>:<input required maxLength={160} value={b.text} onChange={e=>update(i,{text:e.target.value})}/>}</label>}{['image','button'].includes(b.type)&&<label>HTTPS URL<input required type="url" pattern="https://.*" value={b.url} onChange={e=>update(i,{url:e.target.value})}/></label>}</div>)}</section>
}
