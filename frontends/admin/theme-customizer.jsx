import React,{useState} from 'react';
import {useLocale} from '../shared/locale';
import {resolveTheme} from '../shop/themes/registry.js';
import {themeTokens,THEME_TOKEN_DEFAULTS,modePalette,tokenVariables} from '../shared/storefront-tokens.js';
import {readableInk} from '../shared/theme-model.js';

const fields=[['primary','Primary'],['secondary','Secondary'],['accent','Accent'],['background','Background'],['surface','Surface']];
export function ThemeCustomizer({theme,value,onChange}){
 const {t}=useLocale(),id=resolveTheme({configured:theme}),tokens=themeTokens(id,value?.[id]);
 const [mode,setMode]=useState('light');
 const palette=modePalette(id,mode,{...(mode==='light'?{accent:tokens.accent}:{}),...tokens[mode]});
 const vars=tokenVariables(tokens);
 const update=next=>onChange({...value,[id]:next});
 const set=(key,v)=>update({...tokens,[key]:v});
 const setColor=(key,v)=>set(mode,{...tokens[mode],[key]:v});
 const resetMode=()=>{const next={...tokens};delete next[mode];update(next)};
 return <section className="bw-theme-customizer"><h3>Design Tokens</h3>
 <fieldset style={{minWidth:0,border:'1px solid var(--line)',borderRadius:12,padding:16,display:'grid',gap:12}}>
 <legend>{t('Appearance')}</legend>
 <div role="group" aria-label={t('Appearance')} style={{display:'flex',gap:8,flexWrap:'wrap'}}>
 {['light','dark'].map(m=><button type="button" className={mode===m?'':'secondary'} aria-pressed={mode===m} key={m} onClick={()=>setMode(m)}>{t(m==='light'?'Light Mode':'Dark Mode')}</button>)}
 </div>
 {fields.map(([key,label])=><label key={key} style={{display:'flex',alignItems:'center',justifyContent:'space-between',gap:8,flexWrap:'wrap'}}>{t(label)}<span style={{display:'flex',alignItems:'center',gap:8}}><code>{palette[key]}</code><input type="color" aria-label={t(label)} value={palette[key]} onChange={e=>setColor(key,e.target.value)}/></span></label>)}
 <button type="button" className="secondary" onClick={resetMode}>{t('Reset to default')} — {t(mode==='light'?'Light Mode':'Dark Mode')}</button>
 </fieldset>
 <label>{t('Accent')} ({t('Default')})<input type="color" value={tokens.accent} onChange={e=>set('accent',e.target.value)}/></label>
 <label>{t('Border radius')} · {tokens.radius}px<input type="range" min="0" max="32" value={tokens.radius} onChange={e=>set('radius',Number(e.target.value))}/></label>
 <label>{t('Density')}<select value={tokens.density} onChange={e=>set('density',e.target.value)}>{['compact','comfortable','spacious'].map(x=><option key={x} value={x}>{t(x)}</option>)}</select></label>
 <label>{t('Typography')}<select value={tokens.typography} onChange={e=>set('typography',e.target.value)}><option value="sans">Sans serif</option><option value="serif">Serif</option></select></label>
 <label>{t('Elevation')}<select value={tokens.elevation||'default'} onChange={e=>set('elevation',e.target.value)}>{['default','flat','soft','material'].map(x=><option key={x} value={x}>{t(x)}</option>)}</select></label>
 <div style={{background:palette.background,color:readableInk(palette.background),border:'1px solid var(--line)',borderRadius:tokens.radius,padding:16,fontFamily:vars['--bw-custom-font'],display:'grid',gap:12,minWidth:0}}>
 <strong>{t('Aperçu de la boutique')} — {t(mode==='light'?'Light Mode':'Dark Mode')}</strong>
 <div style={{background:palette.primary,color:readableInk(palette.primary),borderRadius:tokens.radius,padding:12}}>BRO WORLD / {id.toUpperCase()}</div>
 <div style={{background:palette.surface,color:readableInk(palette.surface),borderRadius:tokens.radius,padding:16,boxShadow:vars['--bw-custom-elevation']||(id==='luxury'?'none':'0 6px 20px #00000012'),display:'grid',gap:12}}>
 <div style={{background:palette.secondary,color:readableInk(palette.secondary),borderRadius:tokens.radius,padding:16}}>{t('Catalogue')}</div>
 <strong>{t('Produits')}</strong>
 <span style={{background:palette.accent,color:readableInk(palette.accent),borderRadius:tokens.radius,padding:10,textAlign:'center'}}>{t('Découvrir le catalogue')}</span>
 </div>
 </div>
 <button type="button" className="secondary" onClick={()=>update({...THEME_TOKEN_DEFAULTS[id]})}>{t('Reset to default')} — {id}</button>
 </section>;
}
