import React,{useEffect,useState,useRef,useId} from 'react';
import {ImagePlus,X} from 'lucide-react';
import {useLocale} from '../locale';
import './ImageDropzone.css';
export function ImageDropzone({file,onFile,disabled}){
 const {t}=useLocale(),input=useRef(null),id=useId();
 const [url,setUrl]=useState(''),[error,setError]=useState(''),[drag,setDrag]=useState(false);
 useEffect(()=>{if(!file){setUrl('');return}const src=URL.createObjectURL(file);setUrl(src);return()=>URL.revokeObjectURL(src)},[file]);
 const choose=next=>{setError('');if(!next){onFile(null);return}if(!['image/jpeg','image/png','image/webp'].includes(next.type)||next.size>750000){setError('JPEG, PNG ou WebP · 750 000 octets maximum');return}onFile(next)};
 return <div className={'bw-image-dropzone'+(drag?' is-dragging':'')} onDragOver={e=>{e.preventDefault();if(!disabled)setDrag(true)}} onDragLeave={()=>setDrag(false)} onDrop={e=>{e.preventDefault();setDrag(false);if(!disabled)choose(e.dataTransfer.files[0])}}>
 <input ref={input} id={id} disabled={disabled} type="file" tabIndex={-1} aria-label={t('Glissez une image ou choisissez un fichier')} accept="image/jpeg,image/png,image/webp" onChange={e=>{if(e.target.files[0])choose(e.target.files[0]);e.target.value=''}}/>
 <div className="bw-image-dropzone-prompt"><span className="bw-image-dropzone-icon"><ImagePlus size={22} aria-hidden="true"/></span><span className="bw-image-dropzone-copy"><strong>{t('Glissez une image ou choisissez un fichier')}</strong><small>JPEG · PNG · WebP · 750 KB max.</small></span><button type="button" className="secondary" disabled={disabled} onClick={()=>input.current?.click()}>{t('homepage.chooseFile')}</button></div>
 {file&&<div className="bw-image-dropzone-preview">{url&&<img src={url} alt={t('Aperçu avant envoi')} onError={()=>setError('Aperçu impossible')}/>}<span>{file.name} · {Math.round(file.size/1024)} KiB</span><button type="button" className="secondary" disabled={disabled} aria-label={t('Retirer')} onClick={()=>choose(null)}><X size={16}/></button></div>}
 {error&&<p className="error" role="alert">{t(error)}</p>}</div>
}
