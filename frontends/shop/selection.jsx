import {Heart,ArrowLeftRight} from 'lucide-react';
import {useLocale} from '../shared/locale';
import React,{createContext,useContext,useState,useEffect,useRef} from 'react';
import {Link} from 'react-router-dom';
import {callForAccount,useShopAuth} from './commerce';
import {LIMITS,cleanIds,toggleId} from './selection-model';
const Context=createContext(null);
const key='bro-world-product-selection-v1';
function read(){try{const p=JSON.parse(localStorage.getItem(key)||'{}');return {favorites:cleanIds(p?.favorites,LIMITS.favorites),compare:cleanIds(p?.compare,LIMITS.compare)}}catch{return {favorites:[],compare:[]}}}
const wishlistPath='/api/users/me/wishlist';

export function SelectionProvider({children}){
 const [local,setLocal]=useState(read);
 const [remote,setRemote]=useState({account:null,items:[],ready:false,error:false});
 const [revision,setRevision]=useState(0);
 const [saving,setSaving]=useState(false);
 const pending=useRef(null);
 const guestFavorites=useRef(local.favorites);
 const {account,ready:authReady}=useShopAuth();
 const sync=useRef(null);
 const current=remote.account===account&&remote.ready;
 const favorites=account ? (current ? remote.items : []) : local.favorites;

 useEffect(()=>{
  guestFavorites.current=local.favorites;
  try{localStorage.setItem(key,JSON.stringify(local))}catch{}
 },[local]);

 useEffect(()=>{
  if(!account)return;
  const controller=new AbortController();
  const {signal}=controller;
  sync.current=controller;
  setRemote({account,items:[],ready:false,error:false});
  setSaving(false);
  pending.current=null;
  const incoming=remote.account===account&&remote.ready ? [] : guestFavorites.current;
  const options=incoming.length ? {method:'POST',body:{productIds:incoming},signal} : {signal};
  callForAccount(account,wishlistPath+(incoming.length?'/merge':''),options)
   .then(({items})=>{
    if(signal.aborted)return;
    const ids=cleanIds(items,LIMITS.favorites);
    const imported=new Set(ids);
    if(incoming.length){
     setLocal(previous=>({...previous,favorites:previous.favorites.filter(id=>!imported.has(id))}));
    }
    setRemote({account,items:ids,ready:true,error:false});
   })
   .catch(()=>{if(!signal.aborted)setRemote({account,items:[],ready:false,error:true})});
  return()=>controller.abort();
 },[account,revision]);

 async function change(path,method){
  const operation=sync.current;
  if(!current||pending.current||!operation||operation.signal.aborted)return;
  pending.current=operation;
  setSaving(true);
  try{
   const {items}=await callForAccount(account,wishlistPath+path,{method,signal:operation.signal});
   if(!operation.signal.aborted)setRemote({account,items:cleanIds(items,LIMITS.favorites),ready:true,error:false});
  }catch{
   if(!operation.signal.aborted)setRemote(previous=>({...previous,error:true}));
  }finally{
   if(pending.current===operation){pending.current=null;setSaving(false);}
  }
 }

 function toggle(kind,id){
  if(kind==='favorites'&&!authReady)return;
  if(kind==='favorites'&&account){
   void change('/items/'+encodeURIComponent(id),favorites.includes(id)?'DELETE':'PUT');
   return;
  }
  setLocal(old=>({...old,[kind]:toggleId(old[kind],id,LIMITS[kind])}));
 }

 function clear(kind){
  if(kind==='favorites'&&!authReady)return;
  if(kind==='favorites'&&account){void change('/items','DELETE');return;}
  setLocal(old=>({...old,[kind]:[]}));
 }

 const value={
  favorites,compare:local.compare,toggle,clear,
  wishlistPending:!authReady||Boolean(account&&((!current&&!remote.error)||saving)),
  wishlistOverflow:Boolean(account&&current&&favorites.length>=LIMITS.favorites&&local.favorites.length),
  wishlistError:Boolean(account&&remote.account===account&&remote.error),
  wishlistRetry:()=>{if(!saving)setRevision(n=>n+1)},
  wishlistDisabled:!authReady||Boolean(account&&(!current||saving)),
  account,
 };
 return <Context.Provider value={value}>{children}</Context.Provider>;
}
export const useSelection=()=>useContext(Context);
export function SelectionActions({id,compact=false}){
 const {t}=useLocale();const s=useSelection(),favorite=s.favorites.includes(id),compared=s.compare.includes(id);
 const favoriteLabel=t(favorite?'Retirer des favoris':'Ajouter aux favoris'),compareLabel=t(compared?'Retirer du comparateur':'Ajouter au comparateur');
 return <div className={'bw-selection-actions'+(compact?' bw-selection-compact':'')}>
  <button type="button" className={'bw-selection-button bw-selection-favorite '+(favorite?'bw-selection-active':'')} aria-pressed={favorite} disabled={s.wishlistDisabled||(!favorite&&s.favorites.length>=LIMITS.favorites)} onClick={()=>s.toggle('favorites',id)} aria-label={favoriteLabel} title={favoriteLabel}><Heart size={20} fill={favorite?'currentColor':'none'} aria-hidden="true"/>{!compact&&<small>{t("favorites")}</small>}</button>
  <button type="button" className={'bw-selection-button bw-selection-compare '+(compared?'bw-selection-active':'')} aria-pressed={compared} disabled={!compared&&s.compare.length>=LIMITS.compare} onClick={()=>s.toggle('compare',id)} aria-label={compareLabel} title={compareLabel}><ArrowLeftRight size={20} aria-hidden="true"/>{!compact&&<small>{t("compare")}</small>}</button>
 </div>
}
export function SelectionLinks(){const {t}=useLocale();const s=useSelection();return <><Link className="store-icon bw-selection-link" to="/favorites" aria-label={t('favorites')+' ('+s.favorites.length+')'}><span aria-hidden="true">♡</span>{s.favorites.length>0&&<small>{s.favorites.length}</small>}</Link><Link className="store-icon bw-selection-link" to="/compare" aria-label={t('compare')+' ('+s.compare.length+')'}><span aria-hidden="true">⇄</span>{s.compare.length>0&&<small>{s.compare.length}</small>}</Link></>}
