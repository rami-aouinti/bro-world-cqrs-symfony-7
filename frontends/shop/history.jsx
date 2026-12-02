import React,{createContext,useContext,useState,useEffect,useCallback,useMemo} from 'react';
import {cleanIds} from './selection-model';
import {recordView,HISTORY_LIMIT} from './history-model';
const Context=createContext(null),key='bro-world-recently-viewed-v1';
function read(){try{return cleanIds(JSON.parse(sessionStorage.getItem(key)||'[]'),HISTORY_LIMIT)}catch{return []}}
export function HistoryProvider({children}){
 const [ids,setIds]=useState(read);
 const record=useCallback(id=>setIds(old=>old[0]===id?old:recordView(old,id)),[]);
 const clear=useCallback(()=>setIds([]),[]);
 useEffect(()=>{try{sessionStorage.setItem(key,JSON.stringify(ids))}catch{}},[ids]);
 const value=useMemo(()=>({ids,record,clear}),[ids,record,clear]);
 return <Context.Provider value={value}>{children}</Context.Provider>
}
export const useHistory=()=>useContext(Context);
export function RecordProductView({id}){const {record}=useHistory();useEffect(()=>{record(id)},[id,record]);return null}
