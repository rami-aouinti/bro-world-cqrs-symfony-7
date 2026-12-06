import React,{useEffect,useState,useRef,useId} from 'react';
import {ImagePlus,X} from 'lucide-react';
import {useLocale} from '../locale';
import './ImageDropzone.css';

const MAX_BYTES=750000,MAX_INPUT=20*1024*1024;
const TYPES=['image/jpeg','image/png','image/webp'];
const encode=(canvas,quality)=>new Promise((resolve,reject)=>canvas.toBlob(blob=>blob?resolve(blob):reject(new Error('Image encoding failed')),'image/webp',quality));

async function prepareImage(file,ratio,zoom=1,x=50,y=50){
 if(!TYPES.includes(file.type)||file.size===0||file.size>MAX_INPUT)throw new Error('JPEG, PNG or WebP only; maximum source size 20 MiB');
 const url=URL.createObjectURL(file);
 try{
  const img=new Image();img.src=url;await img.decode();
  const w=img.naturalWidth,h=img.naturalHeight;
  if(!w||!h||w*h>40000000)throw new Error('Image dimensions exceed 40 megapixels');
  if(!ratio&&file.size<=MAX_BYTES&&w<=4096&&h<=4096&&w*h<=12000000)return file;
  const sw=ratio?Math.min(w,h*ratio)/zoom:w,sh=ratio?Math.min(h,w/ratio)/zoom:h;
  let scale=Math.min(1,4096/sw,4096/sh,Math.sqrt(12000000/(sw*sh)));
  const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d');
  if(!ctx)throw new Error('Image processing unavailable');
  for(let attempt=0;attempt<8;attempt++){
   canvas.width=Math.max(1,Math.floor(sw*scale));canvas.height=Math.max(1,Math.floor(sh*scale));
   ctx.drawImage(img,(w-sw)*x/100,(h-sh)*y/100,sw,sh,0,0,canvas.width,canvas.height);
   for(const quality of [.9,.8,.65,.5]){
    const blob=await encode(canvas,quality);
    if(blob.size<=MAX_BYTES&&TYPES.includes(blob.type)){
     const ext=blob.type==='image/webp'?'webp':blob.type==='image/png'?'png':'jpg';
     return new File([blob],file.name.replace(/\.[^.]+$/,'')+'.'+ext,{type:blob.type});
    }
   }
   scale*=.75;
  }
  throw new Error('Unable to compress image to 750 KB');
 }finally{URL.revokeObjectURL(url)}
}

export function ImageDropzone({file,onFile,disabled,aspectRatio,onProcessing}){
 const {t}=useLocale(),input=useRef(null),id=useId(),sequence=useRef(0);
 const [url,setUrl]=useState(''),[error,setError]=useState(''),[drag,setDrag]=useState(false),[processing,setProcessing]=useState(false),[crop,setCrop]=useState(false),[original,setOriginal]=useState(null),[zoom,setZoom]=useState(1),[x,setX]=useState(50),[y,setY]=useState(50);
 useEffect(()=>()=>{sequence.current++},[]);
 useEffect(()=>{if(!file){setUrl('');return}const src=URL.createObjectURL(file);setUrl(src);return()=>URL.revokeObjectURL(src)},[file]);
 const choose=async(next,shouldCrop=crop,z=zoom,h=x,v=y)=>{
  const ticket=++sequence.current;setError('');
  if(!next){setOriginal(null);setZoom(1);setX(50);setY(50);setProcessing(false);onProcessing?.(false);onFile(null);return}
  setProcessing(true);onProcessing?.(true);
  try{const ready=await prepareImage(next,shouldCrop?aspectRatio:undefined,z,h,v);if(ticket===sequence.current){setOriginal(next);onFile(ready)}}
  catch(e){if(ticket===sequence.current){setError(e.message);setOriginal(null);onFile(null)}}
  finally{if(ticket===sequence.current){setProcessing(false);onProcessing?.(false)}}
 };
 const locked=disabled||processing;
 return <div className={'bw-image-dropzone'+(drag?' is-dragging':'')} aria-busy={processing} onDragOver={e=>{e.preventDefault();if(!locked)setDrag(true)}} onDragLeave={()=>setDrag(false)} onDrop={e=>{e.preventDefault();setDrag(false);if(!locked&&e.dataTransfer.files[0])void choose(e.dataTransfer.files[0])}}>
 <input ref={input} id={id} disabled={locked} type="file" tabIndex={-1} aria-label={t('Glissez une image ou choisissez un fichier')} accept="image/jpeg,image/png,image/webp" onChange={e=>{if(e.target.files[0])void choose(e.target.files[0]);e.target.value=''}}/>
 <div className="bw-image-dropzone-prompt"><span className="bw-image-dropzone-icon"><ImagePlus size={22} aria-hidden="true"/></span><span className="bw-image-dropzone-copy"><strong>{t('Glissez une image ou choisissez un fichier')}</strong><small>JPEG · PNG · WebP · 20 MiB → 750 KB</small></span><button type="button" className="secondary" disabled={locked} onClick={()=>input.current?.click()}>{t('homepage.chooseFile')}</button></div>
 {aspectRatio&&<label className="bw-image-crop"><input type="checkbox" checked={crop} disabled={locked} onChange={e=>{const value=e.target.checked;setCrop(value);if(original)void choose(original,value)}}/> {t('Crop')} ({Math.abs(aspectRatio-16/9)<.001?'16:9':Math.abs(aspectRatio-4/5)<.001?'4:5':String(aspectRatio)})</label>}
 {crop&&original&&<div className="bw-image-crop-controls">{[[t('Zoom'),zoom,setZoom,1,3,.1],[t('Horizontal'),x,setX,0,100,1],[t('Vertical'),y,setY,0,100,1]].map(([label,value,set,min,max,step],i)=><label key={i}>{label}<input type="range" min={min} max={max} step={step} value={value} disabled={locked} onChange={e=>set(Number(e.target.value))}/></label>)}<button type="button" className="secondary" disabled={locked} onClick={()=>void choose(original,true)}>{t('Apply')}</button></div>}
 {processing&&<div role="status" aria-busy="true"><progress/> {t('Traitement...')}</div>}
 {file&&<div className="bw-image-dropzone-preview">{url&&<img src={url} alt={t('Aperçu avant envoi')} onError={()=>setError('Aperçu impossible')}/>}<span>{file.name} · {Math.round(file.size/1024)} KiB {original&&original.size>file.size&&<small>({Math.round((1-file.size/original.size)*100)}% smaller)</small>}</span><button type="button" className="secondary" disabled={locked} aria-label={t('Retirer')} onClick={()=>void choose(null)}><X size={16}/></button></div>}
 {error&&<p className="error" role="alert">{t(error)}</p>}</div>
}
