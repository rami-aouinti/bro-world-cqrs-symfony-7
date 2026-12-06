import {useLocale} from './locale';
import React,{useSyncExternalStore} from 'react';
import {Sun,Moon,Monitor} from 'lucide-react';
import {normalizeAppearance,resolveAppearance,appearanceModes} from './theme-model.js';
const key='bw-theme',media=window.matchMedia('(prefers-color-scheme: dark)');
function read(){try{return normalizeAppearance(localStorage.getItem(key))}catch{return 'system'}}
let mode=read();
function apply(){document.documentElement.dataset.theme=resolveAppearance(mode,media.matches);document.documentElement.dataset.appearance=mode;}
apply();
const listeners=new Set();
function notify(){apply();for(const fn of listeners)fn();}
media.addEventListener('change',notify);
window.addEventListener('storage',e=>{if(e.key===key||e.key===null){mode=read();notify()}});
function subscribe(fn){listeners.add(fn);return()=>listeners.delete(fn)}
function setMode(value){mode=normalizeAppearance(value);try{localStorage.setItem(key,mode)}catch{}notify();window.dispatchEvent(new Event('bw-theme-change'))}
export function ThemeToggle({labeled=false}={}){
 const {t}=useLocale(),current=useSyncExternalStore(subscribe,()=>mode);
 const next=appearanceModes[(appearanceModes.indexOf(current)+1)%appearanceModes.length];
 const icons={light:Sun,dark:Moon,system:Monitor},Icon=icons[current];
 const labels={light:'Light',dark:'Dark',system:'System'};
 const label=t('Thème')+' · '+t(labels[current])+' → '+t(labels[next]);
 return <button type="button" className="theme-toggle" aria-label={label} title={label} onClick={()=>setMode(next)}><Icon size={22} aria-hidden="true"/>{labeled&&<span>{t('Thème')} · {t(labels[current])}</span>}</button>;
}
