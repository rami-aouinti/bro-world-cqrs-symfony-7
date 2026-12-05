import React,{useEffect,useState} from 'react';
import {Search,Upload,Folder,Check,ChevronLeft,ChevronRight,RefreshCw,Image as ImageIcon} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {Button} from '../shared/ui';
import {ImageDropzone} from '../shared/components/ImageDropzone';
import './cms-media.css';

const path='/api/blog/admin/media';
const encode=file=>new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(String(reader.result).split(',')[1]);reader.onerror=()=>reject(new Error('Cannot read image'));reader.readAsDataURL(file)});
export function CmsMediaLibrary({call,onSelect,disabled=false}){
 const {t}=useLocale();
 const [query,setQuery]=useState(''),[search,setSearch]=useState(''),[folder,setFolder]=useState(''),[page,setPage]=useState(1),[revision,setRevision]=useState(0),[result,setResult]=useState(null),[loading,setLoading]=useState(true),[error,setError]=useState(''),[file,setFile]=useState(null),[alt,setAlt]=useState(''),[targetFolder,setTargetFolder]=useState('Editorial'),[uploading,setUploading]=useState(false),[processing,setProcessing]=useState(false),[progress,setProgress]=useState(0),[tab,setTab]=useState('library');
 useEffect(()=>{const timer=setTimeout(()=>{setSearch(query.trim());setPage(1)},300);return()=>clearTimeout(timer)},[query]);
 useEffect(()=>{let alive=true;const controller=new AbortController();setLoading(true);setError('');call(path+'?'+new URLSearchParams({q:search,folder,page:String(page)}),{signal:controller.signal}).then(d=>{if(alive)setResult(d)}).catch(e=>{if(alive)setError(e.message)}).finally(()=>{if(alive)setLoading(false)});return()=>{alive=false;controller.abort()}},[call,search,folder,page,revision]);
 async function upload(){if(!file||!alt.trim()||!targetFolder.trim()||disabled||uploading||processing)return;setUploading(true);setError('');setProgress(0);try{const item=await call(path,{method:'POST',body:{data:await encode(file),filename:file.name,alt_text:alt.trim(),folder:targetFolder.trim()},onUploadProgress:setProgress});setFile(null);setAlt('');setQuery('');setSearch('');setFolder('');setPage(1);setRevision(n=>n+1);setTab('library');onSelect?.(item)}catch(e){setError(e.message)}finally{setUploading(false)}}
 const locked=disabled||uploading;
 return <section className="bw-cms-media">
 <div className="bw-cms-media-tabs"><Button variant="secondary" aria-pressed={tab==='library'} onClick={()=>setTab('library')}><ImageIcon size={16}/> {t('Media library')}</Button><Button variant="secondary" disabled={locked} aria-pressed={tab==='upload'} onClick={()=>setTab('upload')}><Upload size={16}/> {t('Upload')}</Button></div>
 {error&&<p role="alert" className="error">{t(error)}</p>}
 {tab==='upload'?<div className="bw-cms-media-upload"><ImageDropzone file={file} onFile={setFile} disabled={locked} onProcessing={setProcessing}/><label>{t('Texte alternatif')}<input value={alt} maxLength={255} onChange={e=>setAlt(e.target.value)}/></label><label>{t('Folder')}<input value={targetFolder} maxLength={120} onChange={e=>setTargetFolder(e.target.value)}/></label>{uploading&&<progress value={progress} max={100}/>}<Button disabled={locked||processing||!file||!alt.trim()||!targetFolder.trim()} onClick={upload}><Upload size={16}/> {t('Upload')}</Button></div>:<>
 <div className="bw-cms-media-toolbar"><label><Search size={16}/><input aria-label={t('Search media')} placeholder={t('Search media')} value={query} onChange={e=>setQuery(e.target.value)}/></label><label><Folder size={16}/><select aria-label={t('Folder')} value={folder} onChange={e=>{setFolder(e.target.value);setPage(1)}}><option value="">{t('Tous')}</option>{(result?.folders||[]).map(f=><option key={f} value={f}>{f}</option>)}</select></label><Button className="bw-admin-action" variant="secondary" aria-label={t('Actualiser')} title={t('Actualiser')} disabled={loading} onClick={()=>setRevision(n=>n+1)}><RefreshCw size={16}/></Button></div>
 {loading?<p role="status">{t('Chargement…')}</p>:<div className="bw-cms-media-grid">{(result?.items||[]).map(item=><button type="button" className="bw-cms-media-card secondary" key={item.id} disabled={locked} onClick={()=>onSelect?.(item)} title={item.filename}><img src={item.url} alt={item.alt_text} loading="lazy"/><strong>{item.filename}</strong><small>{item.width} × {item.height} · {Math.round(item.bytes/1024)} KiB</small>{onSelect&&<Check size={16}/>}</button>)}</div>}
 {!loading&&!result?.items?.length&&!error&&<p>{t('Aucun résultat')}</p>}
 <div className="bw-cms-media-pagination"><small>{result?.total||0} {t('Results')}</small><Button variant="secondary" className="bw-admin-action" aria-label={t('Previous')} disabled={page<=1||loading} onClick={()=>setPage(p=>p-1)}><ChevronLeft size={16}/></Button><span>{page}</span><Button variant="secondary" className="bw-admin-action" aria-label={t('Next')} disabled={loading||page*(result?.limit||24)>=(result?.total||0)} onClick={()=>setPage(p=>p+1)}><ChevronRight size={16}/></Button></div>
 </>}
 </section>
}
