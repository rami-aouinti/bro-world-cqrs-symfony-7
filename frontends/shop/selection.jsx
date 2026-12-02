import {useLocale} from '../shared/locale';
import React,{createContext,useContext,useState,useEffect,useMemo,useCallback} from 'react';
import {Link} from 'react-router-dom';
import {LIMITS,cleanIds,toggleId} from './selection-model';
const Context=createContext(null);
const key='bro-world-product-selection-v1';
function read(){try{const p=JSON.parse(localStorage.getItem(key)||'{}');return {favorites:cleanIds(p?.favorites,LIMITS.favorites),compare:cleanIds(p?.compare,LIMITS.compare)}}catch{return {favorites:[],compare:[]}}}
export function SelectionProvider({children}){
 const [state,setState]=useState(read);
 useEffect(()=>{try{localStorage.setItem(key,JSON.stringify(state))}catch{}},[state]);
 const toggle=useCallback((kind,id)=>setState(old=>({...old,[kind]:toggleId(old[kind],id,LIMITS[kind])})),[]);
 const clear=useCallback(kind=>setState(old=>({...old,[kind]:[]})),[]);
 const value=useMemo(()=>({...state,toggle,clear}),[state,toggle,clear]);
 return <Context.Provider value={value}>{children}</Context.Provider>
}
export const useSelection=()=>useContext(Context);
export function SelectionActions({id}){
 const {t}=useLocale();const s=useSelection(),favorite=s.favorites.includes(id),compared=s.compare.includes(id);
 return <div className="bw-selection-actions"><button type="button" className={'bw-selection-button '+(favorite?'bw-selection-active':'')} aria-pressed={favorite} disabled={!favorite&&s.favorites.length>=LIMITS.favorites} onClick={()=>s.toggle('favorites',id)} aria-label={t(favorite?'Retirer des favoris':'Ajouter aux favoris')}><span aria-hidden="true">{favorite?'♥':'♡'}</span><small>{t("favorites")}</small></button><button type="button" className={'bw-selection-button '+(compared?'bw-selection-active':'')} aria-pressed={compared} disabled={!compared&&s.compare.length>=LIMITS.compare} onClick={()=>s.toggle('compare',id)} aria-label={t(compared?'Retirer du comparateur':'Ajouter au comparateur')}><span aria-hidden="true">⇄</span><small>{t("compare")}</small></button></div>
}
export function SelectionLinks(){const {t}=useLocale();const s=useSelection();return <><Link className="store-icon bw-selection-link" to="/favorites" aria-label={t('favorites')+' ('+s.favorites.length+')'}><span aria-hidden="true">♡</span>{s.favorites.length>0&&<small>{s.favorites.length}</small>}</Link><Link className="store-icon bw-selection-link" to="/compare" aria-label={t('compare')+' ('+s.compare.length+')'}><span aria-hidden="true">⇄</span>{s.compare.length>0&&<small>{s.compare.length}</small>}</Link></>}
