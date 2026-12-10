import React from 'react';
import {useLocale} from '../shared/locale';
import {THEMES,resolveTheme} from '../shop/themes/registry.js';
import './theme-gallery.css';
import {previewPayload,PREVIEW_READY} from '../shared/theme-preview.js';

const styles={marketplace:['#152235','#e8b44d'],luxury:['#24221e','#e8d4a9'],next:['#5031a0','#b9a2ff']};
const previewPaths=['/','/catalog','/sale','/brands','/gift-cards','/favorites','/compare','/recent','/cart'];
export function ThemeGallery({value,onChange,tokens}){
 const {t}=useLocale(),[page,setPage]=React.useState('/'),[device,setDevice]=React.useState('desktop');
 const selected=resolveTheme({configured:value});
 const [published,setPublished]=React.useState(false),frame=React.useRef(null);
 const [appearance,setAppearance]=React.useState('light');
 const url=page+(published?'':'?'+new URLSearchParams({themePreview:selected}));
 const send=React.useCallback(()=>{
  if(!published)frame.current?.contentWindow?.postMessage(previewPayload(selected,tokens?.[selected],appearance),window.location.origin);
 },[published,selected,tokens,appearance]);
 React.useEffect(()=>{const ready=e=>{if(e.origin===window.location.origin&&e.source===frame.current?.contentWindow&&e.data?.type===PREVIEW_READY)send()};window.addEventListener('message',ready);send();return()=>window.removeEventListener('message',ready)},[send]);
 return <section className="bw-theme-gallery">
 <h3>Storefront Theme Studio</h3>
 <div className="bw-theme-gallery-grid">{THEMES.map(theme=><button type="button" className="secondary bw-theme-gallery-card" key={theme.id} aria-pressed={selected===theme.id} onClick={()=>onChange(theme.id)}>
 <span aria-hidden="true" className="bw-theme-gallery-art" style={{'--preview-primary':styles[theme.id][0],'--preview-accent':styles[theme.id][1]}} data-variant={theme.id}><i/><b/><span><i/><i/><i/></span></span>
 <strong>{theme.name}</strong><small>{selected===theme.id?'✓ '+t('Sélection'):t('Choisir')}</small></button>)}</div>
 <div className="bw-theme-gallery-tools"><label>{t('Appearance')}<select value={appearance} disabled={published} onChange={e=>setAppearance(e.target.value)}><option value="light">{t('Light Mode')}</option><option value="dark">{t('Dark Mode')}</option></select></label><label>{t("Preview mode")}<select value={published?"published":"draft"} onChange={e=>setPublished(e.target.value==="published")}><option value="draft">{t("Brouillon")}</option><option value="published">{t("Publiée")}</option></select></label><label>{t('Page')}<select value={page} onChange={e=>setPage(e.target.value)}>{previewPaths.map(p=><option key={p} value={p}>{p}</option>)}</select></label><label>{t('Aperçu de la boutique')}<select value={device} onChange={e=>setDevice(e.target.value)}><option value="desktop">Desktop</option><option value="tablet">Tablet</option><option value="mobile">Mobile</option></select></label><a href={url} target="_blank" rel="noopener noreferrer">{t('Aperçu de la boutique')} ↗</a></div>
 <div className="bw-theme-gallery-frame" data-device={device}><iframe key={published?"published":"draft"} ref={frame} onLoad={send} title={t('Aperçu de la boutique')} src={url} loading="lazy" referrerPolicy="same-origin"/></div>
 <p className="muted">{t('Enregistrer le brouillon')} → {t('Publier')}</p>
 </section>;
}
