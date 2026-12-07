import React from 'react';
import {useLocale} from '../shared/locale';
import {resolveTheme} from '../shop/themes/registry.js';
import {themeTokens,THEME_TOKEN_DEFAULTS,tokenVariables} from '../shared/storefront-tokens.js';
export function ThemeCustomizer({theme,value,onChange}){
 const {t}=useLocale(),id=resolveTheme({configured:theme}),tokens=themeTokens(id,value?.[id]);
 const set=(key,v)=>onChange({...value,[id]:{...tokens,[key]:v}});
 return <section className="bw-theme-customizer"><h3>Design Tokens</h3>
 <label>{t('Accent')}<input type="color" value={tokens.accent} onChange={e=>set('accent',e.target.value)}/></label>
 <label>{t('Border radius')} · {tokens.radius}px<input type="range" min="0" max="32" value={tokens.radius} onChange={e=>set('radius',Number(e.target.value))}/></label>
 <label>{t('Density')}<select value={tokens.density} onChange={e=>set('density',e.target.value)}>{['compact','comfortable','spacious'].map(x=><option key={x}>{x}</option>)}</select></label>
 <label>{t('Typography')}<select value={tokens.typography} onChange={e=>set('typography',e.target.value)}><option value="sans">Sans serif</option><option value="serif">Serif</option></select></label>
 <div style={{...tokenVariables(tokens),border:'1px solid var(--line)',borderRadius:tokens.radius,padding:16,fontFamily:tokenVariables(tokens)['--bw-custom-font']}}><strong>{t('Aperçu de la boutique')}</strong><div style={{height:8,background:tokens.accent,borderRadius:tokens.radius,marginTop:12}}/></div>
 <button type="button" className="secondary" onClick={()=>onChange({...value,[id]:{...THEME_TOKEN_DEFAULTS[id]}})}>{t('Reset to default')}</button>
 </section>;
}
