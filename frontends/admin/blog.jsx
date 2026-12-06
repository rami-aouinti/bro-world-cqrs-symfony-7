import {usePremiumAlert} from '../shared/components/PremiumAlert';
import {ContentAssistant} from './content-assistant.jsx';
import {sectionMarkup,sectionLayouts,columnCount} from '../shared/cms-section.js';
import {PageBlockOrganizer} from './page-block-organizer.jsx';
import {Layers} from 'lucide-react';
import {EditorialAnalytics} from './editorial-analytics';
import {BarChart3} from 'lucide-react';
import {CmsMediaLibrary} from './cms-media';
import {normalizeLook} from '../shared/cms-look.js';
import {Modal} from '../shared/components/Modal';
import {Button} from '../shared/ui';
import {Plus, Pencil, Save, Eye, Monitor, Tablet, Smartphone, Type, AlignLeft, Quote, List, Minus, Code, LayoutTemplate, Settings2, X, Globe, Archive, History, ExternalLink, Search, EyeOff, Image, Images, MousePointerClick, ShoppingBag} from 'lucide-react';
import {DataTable} from '../shared/components/DataTable';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import {ActionBar} from '../shared/components/ActionBar';
import {RichEditor} from '../shared/components/RichEditor';
import {ProductPicker,ProductReference} from './References';
import {RichContent,safeContentUrl,productIds} from '../shared/components/RichContent';
import {useEffect, useState} from 'react';
import {decodeRich, encodeRich, legacyHtml, escapeText} from '../shared/rich-content';
import {EmptyState, LoadingState, PageHeader} from '../shared/ui';
import './blog.css';

const pagesPath = '/api/blog/admin/pages';
const categories = {company: 'Company', service: 'Service & Hilfe', legal: 'Rechtliches'};
const empty = {title: '', slug: '', category: 'company', description: '', position: 0, seo_title: '', seo_description: '', seo_noindex: false};
const eventLabels = {draft_saved: 'Brouillon enregistré', published: 'Publication', unpublished: 'Retrait du shop', archived: 'Archivage', draft_restored: 'Brouillon restauré', review_requested: 'In review', review_approved: 'Approved', review_rejected: 'Rejected'};
const slugify = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-/, '').slice(0, 120).replace(/-$/, '');
const pagePath = id => pagesPath + '/' + encodeURIComponent(id);

const studioBlocks = [
 ['Heading',Type,'<h2>Section title</h2>'],
 ['Text',AlignLeft,'<p>Write your story here.</p>'],
 ['Quote',Quote,'<blockquote><p>Add a memorable quote.</p></blockquote>'],
 ['List',List,'<ul><li>First point</li><li>Second point</li></ul>'],
 ['Divider',Minus,'<hr>'],
 ['Code',Code,'<pre><code>Example</code></pre>'],
];
const studioTemplates = [
 ['Editorial','<h2>Introduction</h2><p>Introduce your story.</p><h2>Discover more</h2><p>Share the details.</p><h2>Conclusion</h2><p>Summarize your story.</p>'],
 ['FAQ','<h2>Frequently asked questions</h2><h3>First question</h3><p>Your answer.</p><h3>Second question</h3><p>Your answer.</p>'],
 ['Buying guide','<h2>What to look for</h2><p>Introduce the collection.</p><h2>Our recommendations</h2><ul><li>First recommendation</li></ul><h2>How to choose</h2><p>Share your tips.</p>'],
];
function Editor({record, form, setForm, onSave, onClose, busy, changed,call}) {
 const {t}=useLocale();
 const ask=usePremiumAlert();
 const [device,setDevice]=useState('desktop'),[mode,setMode]=useState('edit'),[localError,setLocalError]=useState(''),[visual,setVisual]=useState(null),[visualForm,setVisualForm]=useState({}),[mediaOpen,setMediaOpen]=useState(false);
 const locked=busy||!!record?.archived;
 const update=(key,value)=>setForm(current=>({...current,[key]:value}));
 const html=decodeRich(form.description)??legacyHtml(form.description);
 const lookBlocks=()=>{const root=document.createElement('div');root.innerHTML=html;return {root,blocks:[...root.querySelectorAll('div[data-bw-look]')]}};
 function editLook(index){const {blocks}=lookBlocks();const raw=blocks[index]?.getAttribute('data-bw-look');const look=normalizeLook(raw);if(!look||locked)return;setVisual('Shop the Look');setMediaOpen(false);setVisualForm({url:look.src,alt:look.alt,points:look.points,selected:'',editingPoint:null,x:50,y:50,blockIndex:index,originalLook:raw});setLocalError('')}
 const words=html.replace(/<[^>]*>/g,' ').trim().split(/\s+/).filter(Boolean).length;
 function insert(fragment,replace=false){
   const next=encodeRich(replace?fragment:(form.description?html:'')+fragment);
   if(next.length>20000){setLocalError('Limite de 20 000 caractères HTML atteinte.');return}
   setLocalError('');update('description',next);setMode('edit');
 }
 function openVisual(type){setMediaOpen(false);setVisual(type);setVisualForm({title:'',url:'',alt:'',gallery:'',label:'',href:'',ids:[],selected:'',points:[],editingPoint:null,x:50,y:50});setLocalError('')}
 function addVisual(){
   const f=visualForm,esc=escapeText;
   const image=(url,alt)=>'<img src="'+esc(url)+'" alt="'+esc(alt)+'">';
   const link=(href,label)=>'<p><a href="'+esc(href)+'">'+esc(label)+'</a></p>';
   let fragment='';
   if(visual==='Shop the Look'){
     if(f.editingPoint!==null){setLocalError('Save or cancel the current hotspot first.');return}
     const look=normalizeLook({src:f.url,alt:f.alt,points:f.points});
     if(!look||look.points.length!==f.points.length){setLocalError('Choose an image, alternative text and at least one valid hotspot.');return}
     fragment='<div data-bw-look="'+esc(JSON.stringify(look))+'">Shop the Look</div>';
   }else if(visual==='Product grid'||visual==='Product carousel'){
     const ids=productIds(f.ids.join(','));
     if(!ids.length){setLocalError('Choose at least one product.');return}
     fragment='<div data-bw-products="'+ids.join(',')+'" data-bw-layout="'+(visual==='Product carousel'?'carousel':'grid')+'">Product selection ('+ids.length+')</div>';
   }else if(visual==='Gallery'){
     const urls=f.gallery.split('\n').map(v=>v.trim()).filter(Boolean);
     if(!urls.length||urls.length>8||urls.some(v=>!safeContentUrl(v,true))||!f.alt.trim()){setLocalError('Use 1–8 HTTPS image URLs and alternative text.');return}
     fragment=urls.map((url,i)=>image(url,f.alt+' '+(i+1))).join('');
   }else if(visual==='CTA'||visual==='Product link'){
     if(!safeContentUrl(f.href)||!f.label.trim()){setLocalError('Enter a valid link and label.');return}
     fragment=link(f.href,f.label);
   }else{
     if(!safeContentUrl(f.url,true)||!f.alt.trim()){setLocalError('Enter an HTTPS image URL and alternative text.');return}
     if(visual==='Hero'&&!f.title.trim()){setLocalError('Enter a heading.');return}
     fragment=(visual==='Hero'?'<h2>'+esc(f.title)+'</h2>':'')+image(f.url,f.alt);
     if(visual==='Hero'&&(f.href||f.label)){if(!safeContentUrl(f.href)||!f.label.trim()){setLocalError('Enter a valid link and label.');return}fragment+=link(f.href,f.label)}
   }
   if(visual==='Shop the Look'&&Number.isInteger(f.blockIndex)){const {root,blocks}=lookBlocks();const target=blocks[f.blockIndex];if(!target||target.getAttribute('data-bw-look')!==f.originalLook){setLocalError('Content changed. Reopen the block before editing.');return}const replacement=document.createElement('div');replacement.innerHTML=fragment;target.replaceWith(replacement.firstElementChild);if(encodeRich(root.innerHTML).length>20000){setLocalError('Limite de 20 000 caractères HTML atteinte.');return}insert(root.innerHTML,true);setVisual(null);setMediaOpen(false);return}
   if(encodeRich((form.description?html:'')+fragment).length>20000){setLocalError('Limite de 20 000 caractères HTML atteinte.');return}
   insert(fragment);setVisual(null);setMediaOpen(false);
 }
 const visualField=(key,label,multi=false)=><label>{t(label)}{multi?<textarea rows={4} value={visualForm[key]||''} onChange={e=>setVisualForm(v=>({...v,[key]:e.target.value}))}/>:<input value={visualForm[key]||''} onChange={e=>setVisualForm(v=>({...v,[key]:e.target.value}))}/>}</label>;
 return <form className="bw-content-studio" onSubmit={onSave}>
   <header className="bw-studio-toolbar">
     <div className="bw-studio-title"><small>CONTENT STUDIO</small><strong>{form.title||t('Nouvelle page')}</strong><span className="bw-studio-state">{t(changed?'Modifications non enregistrées':record?.published?'En ligne':'Brouillon')}</span></div>
     <div className="bw-studio-tools">
       <Button variant="secondary" className="bw-admin-action" aria-label={t('Modifier')} title={t('Modifier')} aria-pressed={mode==='edit'} onClick={()=>setMode('edit')}><Pencil size={17}/></Button>
       <Button variant="secondary" className="bw-admin-action" aria-label={t('Arrange blocks')} title={t('Arrange blocks')} aria-pressed={mode==='blocks'} onClick={()=>setMode('blocks')}><Layers size={17}/></Button><Button variant="secondary" className="bw-admin-action" aria-label={t('Aperçu')} title={t('Aperçu')} aria-pressed={mode==='preview'} onClick={()=>setMode('preview')}><Eye size={17}/></Button>
       <Button type="submit" className="bw-admin-action" disabled={!changed||locked} aria-label={t('Enregistrer le brouillon')} title={t('Enregistrer le brouillon')}><Save size={18}/></Button>
     </div>
   </header>
   {mediaOpen&&<div className="bw-studio-media-picker"><div className="bw-studio-canvas-bar"><strong>{t('Media library')}</strong><Button variant="secondary" className="bw-admin-action" aria-label={t('Fermer')} title={t('Fermer')} onClick={()=>setMediaOpen(false)}><X size={16}/></Button></div><CmsMediaLibrary call={call} disabled={locked} onSelect={item=>{setVisualForm(v=>visual==='Gallery'?{...v,gallery:[v.gallery,item.url].filter(Boolean).join('\n'),alt:v.alt||item.alt_text}:{...v,url:item.url,alt:item.alt_text});if(visual!=='Gallery')setMediaOpen(false)}}/></div>}
   <div className="bw-studio-grid">
     <aside className="bw-studio-panel bw-studio-library">
       <h3>{t('Content blocks')}</h3><p>{t('Add a block to the end of your content.')}</p>
       <div className="bw-studio-blocks">{studioBlocks.map(([label,Icon,fragment])=><button type="button" className="secondary" key={label} disabled={locked} onClick={()=>insert(fragment)}><Icon size={20} aria-hidden="true"/><span>{t(label)}</span></button>)}</div>
       <h3>{t('Sections & columns')}</h3><div className="bw-studio-blocks">{sectionLayouts.map(layout=><button type="button" className="secondary bw-section-preset" key={layout} disabled={locked} onClick={()=>insert(sectionMarkup(layout,Array.from({length:columnCount(layout)},(_,i)=>'<p>'+escapeText(t('Column')+' '+(i+1))+'</p>')))}><span className="bw-section-preset-diagram" data-bw-section={layout}>{Array.from({length:columnCount(layout)},(_,i)=><span key={i}/>)}</span><span>{({'equal-2':'50 / 50','wide-left':'66 / 34','wide-right':'34 / 66','equal-3':'33 / 33 / 33'})[layout]}</span></button>)}</div><h3>{t('Visual blocks')}</h3><div className="bw-studio-blocks">{[['Image',Image],['Hero',LayoutTemplate],['Gallery',Images],['CTA',MousePointerClick],['Product link',ShoppingBag],['Product grid',ShoppingBag],['Product carousel',ShoppingBag],['Shop the Look',MousePointerClick]].map(([label,Icon])=><button type="button" className="secondary" key={label} disabled={locked} onClick={()=>openVisual(label)}><Icon size={20} aria-hidden="true"/><span>{t(label)}</span></button>)}</div>{lookBlocks().blocks.length>0&&<><h3>{t('Shop the Look')}</h3>{lookBlocks().blocks.map((el,i)=><Button key={i} variant="secondary" disabled={locked} onClick={()=>editLook(i)}><Pencil size={15}/> {t('Modifier')} {i+1}</Button>)}</>}<h3><LayoutTemplate size={16}/> {t('Templates')}</h3>
       {studioTemplates.map(([label,fragment])=><button type="button" className="secondary bw-studio-template" key={label} disabled={locked} onClick={async()=>{if(!form.description||await ask({message:'Replace the current content?'}))insert(fragment,true)}}>{t(label)}</button>)}
       {localError&&<p role="alert" className="error">{t(localError)}</p>}
     </aside>
     <section className="bw-studio-canvas">
       <div className="bw-studio-canvas-bar"><span>{t(mode==='blocks'?'Arrange blocks':mode==='edit'?'Content':'Aperçu')}</span><div className="bw-studio-tools">{[['desktop',Monitor],['tablet',Tablet],['mobile',Smartphone]].map(([key,Icon])=><Button key={key} variant="secondary" className="bw-admin-action" aria-label={t(key)} title={t(key)} aria-pressed={device===key} onClick={()=>{setDevice(key);setMode('preview')}}><Icon size={17}/></Button>)}</div></div>
       <div className="bw-studio-document" data-device={mode==='preview'?device:'desktop'}>
         <label className="bw-studio-headline"><span>{t('Titre')}</span><input required maxLength={180} disabled={locked} value={form.title} onChange={event=>{const title=event.target.value;setForm(current=>({...current,title,slug:!record&&current.slug===slugify(current.title)?slugify(title):current.slug}))}} placeholder={t('Titre de la page')}/></label>
         {mode==='blocks'?<PageBlockOrganizer value={form.description} disabled={locked} onChange={value=>update('description',value)} call={call}/>:mode==='edit'?<RichEditor disabled={locked} value={form.description} onChange={value=>update('description',value)}/>:<article className="bw-studio-preview"><p className="muted">{t(categories[form.category])} · /pages/{form.slug}</p><h2>{form.title||t('Titre de la page')}</h2><RichContent value={form.description||t('Le contenu de la page apparaît ici.')} renderLook={look=><figure style={{margin:0}}><div className="bw-look-editor-image"><img src={look.src} alt={look.alt} referrerPolicy="no-referrer"/>{look.points.map((p,i)=><span key={i} style={{left:p.x+'%',top:p.y+'%'}}>{i+1}</span>)}</div><figcaption>{t('Shop the Look')}</figcaption><ol className="bw-studio-products">{look.points.map((p,i)=><li key={i}><span>{i+1}. <ProductReference call={call} id={p.id} link={false}/></span></li>)}</ol></figure>}/></article>}
       </div>
       <footer className="bw-studio-canvas-bar"><small>{words} {t('Words')} · {Math.max(1,Math.ceil(words/200))} min</small><small>{form.description.length} / 20000</small></footer>
     </section>
     <aside className="bw-studio-panel bw-studio-settings">
       <h3><Settings2 size={16}/> {t('Settings')}</h3>
       <fieldset disabled={locked}>{visual&&<div className="bw-studio-visual-config"><div className="bw-studio-canvas-bar"><strong>{t(visual)}</strong><Button variant="secondary" className="bw-admin-action" title={t("Fermer")} aria-label={t("Fermer")} onClick={()=>{setVisual(null);setMediaOpen(false)}}><X size={16}/></Button></div>{["Product grid","Product carousel"].includes(visual)&&<><ProductPicker call={call} value={visualForm.selected} onChange={selected=>setVisualForm(v=>({...v,selected}))}/><Button variant="secondary" disabled={!visualForm.selected||visualForm.ids.length>=10||visualForm.ids.includes(visualForm.selected)} onClick={()=>setVisualForm(v=>({...v,ids:[...v.ids,v.selected],selected:""}))}>{t("Add product")}</Button><ol className="bw-studio-products">{visualForm.ids.map(id=><li key={id}><ProductReference call={call} id={id} link={false}/><Button variant="secondary" className="bw-admin-action" aria-label={t("Supprimer")} title={t("Supprimer")} onClick={()=>setVisualForm(v=>({...v,ids:v.ids.filter(x=>x!==id)}))}><X size={15}/></Button></li>)}</ol></>}{["Image","Hero","Gallery","Shop the Look"].includes(visual)&&<Button variant="secondary" disabled={locked} onClick={()=>setMediaOpen(v=>!v)}><Images size={17}/> {t("Media library")}</Button>}{visual==="Shop the Look"&&<>
       {visualField("url","Image URL")}{visualField("alt","Texte alternatif")}
       <ProductPicker call={call} value={visualForm.selected} onChange={selected=>setVisualForm(v=>({...v,selected}))}/>
       {safeContentUrl(visualForm.url,true)&&<div className="bw-look-editor-image"><img src={visualForm.url} alt={visualForm.alt||''} referrerPolicy="no-referrer" onClick={e=>{const r=e.currentTarget.getBoundingClientRect();setVisualForm(v=>({...v,x:Math.round((e.clientX-r.left)/r.width*1000)/10,y:Math.round((e.clientY-r.top)/r.height*1000)/10}))}}/>{visualForm.points.map((p,i)=><button key={i} type="button" className="bw-look-drag-point" aria-label={t('Modifier')+' '+(i+1)} style={{position:'absolute',left:p.x+'%',top:p.y+'%',transform:'translate(-50%,-50%)',touchAction:'none',width:30,height:30,minWidth:30,padding:0,borderRadius:'50%',border:'2px solid white',background:'#111827',color:'white',cursor:'grab',zIndex:2}} onPointerDown={e=>{if(locked||e.button!==0)return;e.preventDefault();e.currentTarget.setPointerCapture(e.pointerId)}} onPointerMove={e=>{if(!e.currentTarget.hasPointerCapture(e.pointerId))return;const r=e.currentTarget.parentElement.getBoundingClientRect();const clamp=n=>Math.round(Math.max(0,Math.min(100,n))*10)/10;const x=clamp((e.clientX-r.left)/r.width*100),y=clamp((e.clientY-r.top)/r.height*100);setVisualForm(v=>({...v,points:v.points.map((q,j)=>j===i?{...q,x,y}:q),...(v.editingPoint===i?{x,y}:{})}))}} onPointerUp={e=>{if(e.currentTarget.hasPointerCapture(e.pointerId))e.currentTarget.releasePointerCapture(e.pointerId)}} onKeyDown={e=>{const delta={ArrowLeft:[-1,0],ArrowRight:[1,0],ArrowUp:[0,-1],ArrowDown:[0,1]}[e.key];if(!delta||locked)return;e.preventDefault();setVisualForm(v=>{const q=v.points[i];const x=Math.max(0,Math.min(100,q.x+delta[0])),y=Math.max(0,Math.min(100,q.y+delta[1]));return {...v,points:v.points.map((p,j)=>j===i?{...p,x,y}:p),...(v.editingPoint===i?{x,y}:{})}})}}>{i+1}</button>)}<span className="bw-look-cursor" style={{left:visualForm.x+'%',top:visualForm.y+'%'}}>+</span></div>}
       <div className="blog-fields">{['x','y'].map(axis=><label key={axis}>{axis.toUpperCase()} %<input type="number" min="0" max="100" step="0.1" value={visualForm[axis]} onChange={e=>setVisualForm(v=>({...v,[axis]:e.target.valueAsNumber}))}/></label>)}</div>
       <Button variant="secondary" disabled={!visualForm.selected||(visualForm.editingPoint===null&&visualForm.points.length>=10)||!['x','y'].every(k=>Number.isFinite(visualForm[k])&&visualForm[k]>=0&&visualForm[k]<=100)} onClick={()=>setVisualForm(v=>({...v,points:v.editingPoint===null?[...v.points,{id:v.selected,x:v.x,y:v.y}]:v.points.map((p,i)=>i===v.editingPoint?{id:v.selected,x:v.x,y:v.y}:p),selected:'',editingPoint:null}))}>{t(visualForm.editingPoint===null?'Add hotspot':'Modifier')}</Button>{visualForm.editingPoint!==null&&<Button variant="secondary" onClick={()=>setVisualForm(v=>({...v,editingPoint:null,selected:'',x:50,y:50}))}>{t('Annuler')}</Button>}
       <ol className="bw-studio-products">{visualForm.points.map((p,i)=><li key={i}><span>{i+1}. <ProductReference call={call} id={p.id} link={false}/></span><div className="bw-studio-tools"><Button variant="secondary" className="bw-admin-action" title={t('Modifier')} aria-label={t('Modifier')+' '+(i+1)} aria-pressed={visualForm.editingPoint===i} onClick={()=>setVisualForm(v=>({...v,editingPoint:i,selected:p.id,x:p.x,y:p.y}))}><Pencil size={15}/></Button><Button variant="secondary" className="bw-admin-action" title={t('Supprimer')} aria-label={t('Supprimer')+' '+(i+1)} onClick={()=>setVisualForm(v=>({...v,points:v.points.filter((_,j)=>j!==i),editingPoint:null,selected:''}))}><X size={15}/></Button></div></li>)}</ol>
       </>}{visual==="Hero"&&visualField("title","Titre")}{visual==="Gallery"?visualField("gallery","Image URLs (one per line)",true):["Image","Hero"].includes(visual)?visualField("url","Image URL"):null}{["Image","Hero","Gallery"].includes(visual)&&visualField("alt","Texte alternatif")}{["Hero","CTA","Product link"].includes(visual)&&<>{visualField("label","Link label")}{visualField("href","Link URL")}</>}{localError&&<p role="alert" className="error">{t(localError)}</p>}<Button onClick={addVisual}>{t("Add block")}</Button></div>}
         <label>Slug<input required readOnly={record?.slug_locked} pattern="[a-z0-9]+(?:-[a-z0-9]+)*" maxLength={120} value={form.slug} onChange={e=>update('slug',e.target.value)}/></label>
         {record?.slug_locked&&<p className="muted">{t('L’adresse publique est conservée après la première publication.')}</p>}
         <label>{t('Catégorie')}<select value={form.category} onChange={e=>update('category',e.target.value)}>{Object.entries(categories).map(([id,name])=><option key={id} value={id}>{t(name)}</option>)}</select></label>
         <label>{t('Position')}<input required type="number" min={0} max={10000} value={form.position} onChange={e=>update('position',e.target.valueAsNumber)}/></label>
       </fieldset>
       <fieldset disabled={locked}><h3>SEO</h3><label>{t('SEO title')}<input maxLength={180} value={form.seo_title} onChange={e=>update('seo_title',e.target.value)}/><small>{form.seo_title.length}/60 {t('recommended')}</small></label><label>{t('Meta description')}<textarea maxLength={320} rows={3} value={form.seo_description} onChange={e=>update('seo_description',e.target.value)}/><small>{form.seo_description.length}/160 {t('recommended')}</small></label><label><input type="checkbox" checked={form.seo_noindex} onChange={e=>update('seo_noindex',e.target.checked)}/> Noindex</label><div className="bw-seo-preview"><small>/pages/{form.slug}</small><strong>{form.seo_title||form.title}</strong><p>{form.seo_description}</p></div></fieldset>
       <ContentAssistant call={call} disabled={locked} onApply={async(task,text)=>{if(task==='seo_title'||task==='seo_description'){update(task,text.slice(0,task==='seo_title'?180:320));return}if(form.description&&!await ask({message:'Replace the current content?'}))return;insert(text.split('\n').map(line=>'<p>'+escapeText(line)+'</p>').join(''),true)}}/>
       <h3><Globe size={16}/> {t('Page URL')}</h3><p className="bw-studio-url">/pages/{form.slug||'…'}</p>
       <h3>{t('Content checklist')}</h3><ul className="bw-studio-checklist"><li data-ready={!!form.title.trim()}>{t('Titre')}</li><li data-ready={!!form.slug}>{t('Slug')}</li><li data-ready={words>0}>{t('Content')}</li></ul>
     </aside>
   </div>
 </form>;
}

export function BlogAdmin({call}) {
  const [analyticsOpen,setAnalyticsOpen]=useState(false);
 const {t}=useLocale();
 const ask=usePremiumAlert();
  const [results, setResults] = useState(null);
  const [record, setRecord] = useState(null);
  const [form, setForm] = useState(null);
  const [history, setHistory] = useState(null);
  const [schedule,setSchedule]=useState(null),[publishAt,setPublishAt]=useState(''),[scheduleError,setScheduleError]=useState('');
  const [comparison,setComparison]=useState(null);
  const [historyError, setHistoryError] = useState('');
  const [moreHistory, setMoreHistory] = useState(false);
  const [criteria, setCriteria] = useState('');
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [page, setPage] = useState(1);
  const [revision, setRevision] = useState(0);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const changed = !!form && (!record || Object.keys(empty).some(key => form[key] !== (record[key] ?? empty[key])));

  useEffect(() => {
    let active = true;
    setResults(null);
    const params = new URLSearchParams({page, q: search, status});
    call(pagesPath + '?' + params)
      .then(data => { if (active) setResults(data); })
      .catch(error => { if (active) { setResults({items: [], total: 0, limit: 50}); setError(error.message); } });
    return () => { active = false; };
  }, [call, page, search, status, revision]);

  useEffect(() => {
    setHistory(null);
    setSchedule(null);setPublishAt('');setScheduleError('');
    setComparison(null);
    setHistoryError('');
    if (!record) return;
    let active = true;
    call(pagePath(record.id)+'/schedule').then(x=>{if(active)setSchedule(x.schedule)}).catch(e=>{if(active)setScheduleError(e.message)});
    call(pagePath(record.id) + '/history')
      .then(({items}) => { if (active) { setHistory(items); setMoreHistory(items.length === 30); } })
      .catch(error => { if (active) setHistoryError(error.message); });
    return () => { active = false; };
  }, [call, record?.id, record?.version]);

  async function open(next, confirmDiscard = true) {
    if (confirmDiscard && changed && !await ask({title:'alert.unsaved.title',message:'Abandonner les modifications non enregistrées ?',confirmLabel:'alert.discard'})) return;
    setRecord(next);
    setForm(next ? Object.fromEntries(Object.keys(empty).map(key => [key, next[key] ?? empty[key]])) : {...empty});
  }

  async function closeEditor() {
    if (busy) return;
    if (!changed || await ask({title:'alert.unsaved.title',message:'Abandonner les modifications non enregistrées ?',confirmLabel:'alert.discard'})) { setRecord(null); setForm(null); setError(''); }
  }

  async function mutate(path, method, body, message, archive = false) {
    if (busy) return;
    setBusy(true);
    setError('');
    setNotice('');
    try {
      const updated = await call(path, {method, body});
      if (archive) { setRecord(null); setForm(null); }
      else open(updated, false);
      setNotice(message);
      setRevision(value => value + 1);
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function loadOlder() {
    setBusy(true);
    setHistoryError('');
    try {
      const {items} = await call(pagePath(record.id) + '/history?before=' + history.at(-1).version);
      setHistory(current => [...current, ...items]);
      setMoreHistory(items.length === 30);
    } catch (error) {
      setHistoryError(error.message);
    } finally {
      setBusy(false);
    }
  }

  const action = (name, message) => mutate(pagePath(record.id) + '/' + name, 'PUT', {version: record.version}, message);
  return <>
    
    {!form && error && <p className="error" role="alert">{t(error)}</p>}
    {notice && <p className="notice" role="status">{t(notice)}</p>}
    <Modal open={!!form} onClose={closeEditor} wide className="bw-studio-modal" closeDisabled={busy} title={record?'Modifier la page':'Nouvelle page'}>{form && <>
      {error && <p className="error" role="alert">{t(error)}</p>}
      {notice && <p className="notice" role="status">{t(notice)}</p>}
      <Editor call={call} record={record} form={form} setForm={setForm} busy={busy} changed={changed}
        onClose={closeEditor}
        onSave={event => {
          event.preventDefault();
          mutate(record ? pagePath(record.id) + '/draft' : pagesPath, record ? 'PUT' : 'POST',
            {...form, ...(record && {version: record.version})}, 'Brouillon enregistré.');
        }}/>
      {record && <section className="card">
        <h2><T>{"Publication et historique"}</T></h2>
        <p>{t('Révision')} {record.version} · {t(record.archived ? 'Archivée' : record.published ? 'En ligne' : 'Hors ligne')}</p>
        <p>{t(eventLabels[record.editorial_state]||'Draft')}</p>
        <div className="row">
          {['draft_saved','draft_restored','review_rejected'].includes(record.editorial_state)&&<button type="button" className="secondary" disabled={busy||changed||record.archived} onClick={()=>action('review','Review requested')}>{t('Submit for review')}</button>}
          {record.editorial_state==='review_requested'&&<><button type="button" disabled={busy||changed} onClick={()=>action('approve','Approved')}>{t('Approve')}</button><button type="button" className="secondary" disabled={busy||changed} onClick={()=>action('reject','Rejected')}>{t('Reject')}</button></>}
          <button disabled={busy || changed || record.archived || ['review_requested','review_rejected'].includes(record.editorial_state) || !record.has_draft || !form.description.trim()}
            onClick={() => action('publish', 'Page publiée.')}><T>{"Publier"}</T></button>
          {record.published > 0 && <>
            <a className="btn secondary" href={'/pages/' + record.published_slug} target="_blank" rel="noreferrer"><T>{"Voir la page publiée"}</T></a>
            <button className="secondary" disabled={busy || changed} onClick={async () => {
              if (await ask({message:"Retirer cette page du shop ?",variant:"warning"})) action('unpublish', 'Page retirée du shop.');
            }}><T>{"Dépublier"}</T></button>
          </>}
          {!record.archived && <button className="danger" disabled={busy || changed} onClick={async () => {
            if (await ask({message:"Archiver cette page et la retirer du shop ?",variant:"danger",confirmLabel:"Archiver"})) {
              mutate(pagePath(record.id) + '?version=' + record.version, 'DELETE', undefined, 'Page archivée.', true);
            }
          }}><T>{"Archiver"}</T></button>}
        </div>
        {!record.archived&&<section className="bw-seo-preview"><h3>{t('Scheduled publication')}</h3>{schedule&&<p>{schedule.status} · {schedule.publish_at} UTC · v{schedule.version}</p>}{scheduleError&&<p role="alert" className="error">{scheduleError}</p>}<label>{t('Publication date (local time)')}<input type="datetime-local" value={publishAt} onChange={e=>setPublishAt(e.target.value)}/></label><div className="row"><button type="button" disabled={busy||changed||!publishAt||!record.has_draft||['review_requested','review_rejected'].includes(record.editorial_state)} onClick={async()=>{setBusy(true);setScheduleError('');try{setSchedule(await call(pagePath(record.id)+'/schedule',{method:'PUT',body:{version:record.version,publish_at:new Date(publishAt).toISOString()}}))}catch(e){setScheduleError(e.message)}finally{setBusy(false)}}}>{t('Schedule')}</button>{schedule?.status==='pending'&&<button type="button" className="secondary" disabled={busy||changed} onClick={async()=>{setBusy(true);setScheduleError('');try{await call(pagePath(record.id)+'/schedule?version='+record.version,{method:'DELETE'});setSchedule(s=>({...s,status:'cancelled'}))}catch(e){setScheduleError(e.message)}finally{setBusy(false)}}}>{t('Cancel schedule')}</button>}</div></section>}
        {historyError && <p className="error" role="alert">{t(historyError)}</p>}
        {history === null && !historyError && <LoadingState/>}
        {comparison&&<section className="bw-revision-comparison"><h3>{t('Revision comparison')} · v{comparison.version} / v{record.version}</h3><button type="button" className="secondary" onClick={()=>setComparison(null)}>{t('Fermer')}</button>{Object.keys(empty).filter(k=>(comparison.snapshot[k]??empty[k])!== (record[k]??empty[k])).map(k=><div key={k}><strong>{k}</strong><div className="bw-revision-columns"><pre>{String(comparison.snapshot[k]??empty[k])}</pre><pre>{String(record[k]??empty[k])}</pre></div></div>)}</section>}
        {history && <ul>{history.map(row => <li key={row.version}>
          <strong>v{row.version} · {t(eventLabels[row.type])}</strong> <span>{row.recorded_at} UTC · {row.actor}</span>{' '}
          <button type="button" className="secondary" disabled={busy} onClick={async()=>{setBusy(true);setHistoryError('');try{setComparison(await call(pagePath(record.id)+'/history/'+row.version))}catch(e){setHistoryError(e.message)}finally{setBusy(false)}}}>{t('Compare')}</button>{' '}
          {row.restored_from && <span> · {t('depuis')} v{row.restored_from}</span>}{' '}
          <button className="secondary" disabled={busy || changed || (!record.archived && Number(row.version) === record.version)}
            onClick={() => mutate(pagePath(record.id) + '/history/' + row.version + '/restore', 'POST',
              {version: record.version}, 'Ancienne révision restaurée comme brouillon.')}><T>{"Restaurer en brouillon"}</T></button>
        </li>)}</ul>}
        {moreHistory && history?.length > 0 && <button className="secondary" disabled={busy} onClick={loadOlder}><T>{"Voir les révisions précédentes"}</T></button>}
      </section>}
    </>}</Modal>
    <section className="card">
{analyticsOpen&&<EditorialAnalytics call={call} onClose={()=>setAnalyticsOpen(false)}/>}
<PageHeader title="Blog & CMS" description="Préparez vos pages, contrôlez leur aperçu et publiez-les dans le shop." actions={<><Button variant="secondary" className="bw-admin-action" title={t('Editorial Performance')} aria-label={t('Editorial Performance')} onClick={()=>setAnalyticsOpen(true)}><BarChart3 size={18}/></Button><Button className="bw-admin-action" title={t('Nouvelle page')} aria-label={t('Nouvelle page')} disabled={busy} onClick={()=>{setError('');open(null)}}><Plus size={18} aria-hidden="true"/></Button></>}/>
      <form className="row" onSubmit={event => {event.preventDefault(); setError(''); setPage(1); setSearch(criteria.trim()); setRevision(value => value + 1);}}>
        <label><T>{"Titre ou slug"}</T><input type="search" maxLength={120} value={criteria} onChange={event => setCriteria(event.target.value)}/></label>
        <label><T>{"Statut"}</T><select value={status} onChange={event => {setError(''); setPage(1); setStatus(event.target.value);}}>
          <option value=""><T>{"Tous"}</T></option><option value="published"><T>{"En ligne"}</T></option><option value="draft"><T>{"Brouillons hors ligne"}</T></option><option value="review">{t("In review")}</option><option value="approved">{t("Approved")}</option><option value="rejected">{t("Rejected")}</option><option value="archived"><T>{"Archivées"}</T></option>
        </select></label>
        <button><T>{"Rechercher"}</T></button>
      </form>
      <DataTable tableId="admin-blog" selectable exportPage caption="Pages" rows={results?.items||[]} rowKey={x=>x.id} loading={!results} onRefresh={()=>{setError('');setRevision(v=>v+1)}} page={page} total={results?.total||0} pageSize={results?.limit||50} onPageChange={setPage} columns={[
        {key:'title',title:'Titre',hideable:false,exportValue:x=>x.title,render:x=><><strong>{x.title}</strong><br/><small>/pages/{x.slug}</small></>},
        {key:'category',title:'Catégorie',exportValue:x=>t(categories[x.category]),render:x=>t(categories[x.category])},
        {key:'status',title:'Statut',exportValue:x=>t(eventLabels[x.editorial_state]||'Draft'),render:x=><span className={'bw-editorial-status bw-editorial-'+x.editorial_state}>{t(eventLabels[x.editorial_state]||'Draft')}</span>},
        {key:'actions',title:'Action',hideable:false,render:x=><Button variant="secondary" className="bw-admin-action" title={t('Ouvrir')} aria-label={t('Ouvrir')} disabled={busy} onClick={()=>{if(!record||record.id!==x.id||record.version!==x.version)open(x)}}><Pencil size={17} aria-hidden="true"/></Button>}
      ]}/>
    </section>
  </>;
}
