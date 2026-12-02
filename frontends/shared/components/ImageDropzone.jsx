import {useLocale} from '../locale';
import {T} from '../locale';
import React,{useEffect,useState} from 'react';
export function ImageDropzone({file,onFile,disabled}){const {t}=useLocale();
 const [url,setUrl]=useState(''),[error,setError]=useState(''),[drag,setDrag]=useState(false);
 useEffect(()=>{if(!file){setUrl('');return}const src=URL.createObjectURL(file);setUrl(src);return()=>URL.revokeObjectURL(src)},[file]);
 const choose=next=>{setError('');if(!next){onFile(null);return}if(!['image/jpeg','image/png','image/webp'].includes(next.type)||next.size>750000){setError('JPEG, PNG ou WebP · 750 000 octets maximum');onFile(null);return}onFile(next)};
 return <div className={'bw-dropzone '+(drag?'bw-dropzone-active':'')} onDragOver={e=>{e.preventDefault();if(!disabled)setDrag(true)}} onDragLeave={()=>setDrag(false)} onDrop={e=>{e.preventDefault();setDrag(false);if(!disabled)choose(e.dataTransfer.files[0])}}><label><T>{"Glissez une image ou choisissez un fichier"}</T><input disabled={disabled} type="file" accept="image/jpeg,image/png,image/webp" onChange={e=>{choose(e.target.files[0]);e.target.value=''}}/></label>{file&&<div className="row">{url&&<img src={url} alt={t("Aperçu avant envoi")} onError={()=>setError('Aperçu impossible')}/>}<span>{file.name} · {Math.round(file.size/1024)} KiB</span><button type="button" className="secondary" disabled={disabled} onClick={()=>choose(null)}><T>{"Retirer"}</T></button></div>}{error&&<p className="error" role="alert">{t(error)}</p>}</div>
}
