import {translateText} from './messages';
import React,{createContext,useContext,useEffect,useState,useRef,useId} from 'react';
const dictionaries={fr:['Langue','Rechercher','Favoris','Comparer','Historique','Mon compte','Catalogue','Chargement…'],de:['Sprache','Suchen','Merkliste','Vergleichen','Verlauf','Mein Konto','Katalog','Wird geladen…'],en:['Language','Search','Favorites','Compare','History','My account','Catalog','Loading…'],ar:['اللغة','بحث','المفضلة','مقارنة','السجل','حسابي','الكتالوج','جار التحميل…']};
const keys=['language','search','favorites','compare','history','account','catalog','loading'];
const Context=createContext({locale:'en',setLocale:()=>{},t:key=>dictionaries.en[keys.indexOf(key)]||translateText(key,'en')});
export function LocaleProvider({children}){
 const [locale,setLocale]=useState(()=>{try{const x=localStorage.getItem('bw-ui-locale');return Object.hasOwn(dictionaries,x)?x:'en'}catch{return 'en'}});
 useEffect(()=>{document.documentElement.lang=locale;document.documentElement.dir=locale==='ar'?'rtl':'ltr';try{localStorage.setItem('bw-ui-locale',locale)}catch{}},[locale]);
 useEffect(()=>{const sync=e=>{if(e.key==='bw-ui-locale'&&Object.hasOwn(dictionaries,e.newValue))setLocale(e.newValue)};window.addEventListener('storage',sync);return()=>window.removeEventListener('storage',sync)},[]);
 return <Context.Provider value={{locale,setLocale,t:key=>dictionaries[locale][keys.indexOf(key)]||translateText(key,locale)}}>{children}</Context.Provider>
}
export const useLocale=()=>useContext(Context);
const languages=[{id:'fr',name:'Français'},{id:'de',name:'Deutsch'},{id:'en',name:'English'},{id:'ar',name:'العربية'}];
function Flag({locale}){
 return <svg className="bw-language-flag" viewBox="0 0 30 20" aria-hidden="true" focusable="false">
 {locale==='fr'?<><path fill="#183995" d="M0 0h10v20H0z"/><path fill="#fff" d="M10 0h10v20H10z"/><path fill="#ed2939" d="M20 0h10v20H20z"/></>:locale==='de'?<><path fill="#151515" d="M0 0h30v7H0z"/><path fill="#dd0000" d="M0 7h30v6H0z"/><path fill="#ffce00" d="M0 13h30v7H0z"/></>:locale==='en'?<><path fill="#16316f" d="M0 0h30v20H0z"/><path stroke="#fff" strokeWidth="4" d="M0 0l30 20M30 0L0 20"/><path stroke="#c8102e" strokeWidth="1.5" d="M0 0l30 20M30 0L0 20"/><path stroke="#fff" strokeWidth="7" d="M15 0v20M0 10h30"/><path stroke="#c8102e" strokeWidth="4" d="M15 0v20M0 10h30"/></>:<><path fill="#e70013" d="M0 0h30v20H0z"/><circle cx="15" cy="10" r="6.3" fill="#fff"/><circle cx="14.6" cy="10" r="4.3" fill="#e70013"/><circle cx="16" cy="9.5" r="3.3" fill="#fff"/><path fill="#e70013" d="m18 7.3.65 1.8 1.9.05-1.5 1.15.5 1.85L18 11l-1.55 1.15.5-1.85-1.5-1.15 1.9-.05z"/></>}
 </svg>
}
export function LanguageSelect(){
 const {locale,setLocale,t}=useLocale(),[open,setOpen]=useState(false),wrap=useRef(null),trigger=useRef(null),id=useId();
 const current=languages.find(l=>l.id===locale)||languages[0];
 useEffect(()=>{if(!open)return;const outside=e=>{if(!wrap.current?.contains(e.target))setOpen(false)};const key=e=>{if(e.key==='Escape'){setOpen(false);trigger.current?.focus()}};document.addEventListener('pointerdown',outside);document.addEventListener('keydown',key);return()=>{document.removeEventListener('pointerdown',outside);document.removeEventListener('keydown',key)}},[open]);
 return <div ref={wrap} className="bw-language-menu" onBlur={e=>{if(!e.currentTarget.contains(e.relatedTarget))setOpen(false)}}><button ref={trigger} type="button" className="store-icon bw-language-trigger" aria-label={t('language')+': '+current.name} aria-expanded={open} aria-controls={open?id:undefined} onClick={()=>setOpen(v=>!v)}><Flag locale={current.id}/><svg className="bw-language-chevron" viewBox="0 0 12 12" aria-hidden="true"><path d="m3 4.5 3 3 3-3" stroke="currentColor" fill="none" strokeWidth="1.5"/></svg></button>{open&&<div id={id} className="bw-language-options" role="group" aria-label={t('language')}>{languages.map(l=><button type="button" key={l.id} lang={l.id} aria-pressed={locale===l.id} onClick={()=>{setLocale(l.id);setOpen(false);trigger.current?.focus()}}><Flag locale={l.id}/><span>{l.name}</span>{locale===l.id&&<span aria-hidden="true" className="bw-language-check">✓</span>}</button>)}</div>}</div>
}

export function T({children}){const {t}=useLocale();return t(children)}
