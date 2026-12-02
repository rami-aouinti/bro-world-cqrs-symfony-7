import {useLocale} from '../locale';
import {T} from '../locale';
import React,{useMemo,useState} from 'react';
import {monthDays} from '../calendar';
import {Button,EmptyState} from '../ui';
export function Calendar({events}){
 const {locale,t}=useLocale();
 const now=new Date(),[month,setMonth]=useState(()=>new Date(Date.UTC(now.getUTCFullYear(),now.getUTCMonth(),1))),[selected,setSelected]=useState(null);
 const days=monthDays(month.getUTCFullYear(),month.getUTCMonth()),today=now.toISOString().slice(0,10);
 const grouped=useMemo(()=>{const map=new Map();for(const e of events){if(!map.has(e.day))map.set(e.day,[]);map.get(e.day).push(e)}return map},[events]);
 const move=delta=>{setMonth(d=>new Date(Date.UTC(d.getUTCFullYear(),d.getUTCMonth()+delta,1)));setSelected(null)};
 return <section className="card bw-calendar"><div className="bw-calendar-heading"><div><h2>{new Intl.DateTimeFormat(locale,{month:'long',year:'numeric',timeZone:'UTC'}).format(month)}</h2><small><T>{"Dates en UTC"}</T></small></div><div className="row"><Button variant="secondary" onClick={()=>move(-1)} aria-label={t("Mois précédent")}>‹</Button><Button variant="secondary" onClick={()=>{setMonth(new Date(Date.UTC(now.getUTCFullYear(),now.getUTCMonth(),1)));setSelected(today)}}><T>{"Aujourd’hui"}</T></Button><Button variant="secondary" onClick={()=>move(1)} aria-label={t("Mois suivant")}>›</Button></div></div><div className="bw-calendar-grid">{Array.from({length:7},(_,i)=>new Intl.DateTimeFormat(locale,{weekday:'short',timeZone:'UTC'}).format(new Date(Date.UTC(2024,0,i+1)))).map(day=><strong key={day} className="bw-calendar-weekday">{day}</strong>)}{days.map(day=>{const list=grouped.get(day.key)||[];return <button type="button" key={day.key} className={'bw-calendar-day '+(!day.current?'bw-calendar-outside ':'')+(day.key===today?'bw-calendar-today ':'')+(selected===day.key?'bw-calendar-selected':'')} aria-label={day.key+', '+list.length+' événement(s)'} aria-pressed={selected===day.key} onClick={()=>setSelected(day.key)}><span>{day.day}</span>{list.slice(0,2).map(e=><small key={e.id} className={e.active?'':'bw-event-inactive'}>{e.title.replace(/^(Début|Fin)(?= · )/,v=>t(v))}</small>)}{list.length>2&&<small>+{list.length-2}</small>}</button>})}</div>{selected&&<div className="bw-calendar-agenda"><h3>{selected}</h3>{(grouped.get(selected)||[]).length?grouped.get(selected).map(e=><p key={e.id}>{e.title.replace(/^(Début|Fin)(?= · )/,v=>t(v))} · {t(e.active?'Actif':'Inactif')}</p>):<EmptyState title="Aucun événement"/>}</div>}</section>;
}
