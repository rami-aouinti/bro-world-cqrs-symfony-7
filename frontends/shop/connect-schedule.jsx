import React,{useEffect,useRef,useState} from 'react';
import {useQuery,useQueryClient} from '@tanstack/react-query';
import {CalendarClock,Save,RefreshCw} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {schedulePath,scheduleRequest,scheduleError,intervalLabel,SCHEDULE_INTERVALS} from './connect-schedule-model.js';

export function ConnectorScheduleManager({account,id,draft}){
 const key=['connect-customer',account,id,'sync-schedule',draft];
 const client=useQueryClient();
 const q=useQuery({queryKey:key,queryFn:({signal})=>callForAccount(account,schedulePath(id,draft),{signal}),retry:false,gcTime:0,staleTime:0});
 const [edit,setEdit]=useState(null),[busy,setBusy]=useState(false),[error,setError]=useState('');
 const lock=useRef(false),controller=useRef(null);
 useEffect(()=>()=>controller.current?.abort(),[]);
 const state=q.data;
 const enabled=edit?.enabled??state?.enabled??false;
 const minutes=edit?.minutes??state?.interval_minutes??60;
 const writable=state?.write_enabled===true&&!q.isError;
 async function save(e){
  e.preventDefault();
  if(!writable||lock.current||!edit||(enabled&&!state.cursor_ready))return;
  let request;try{request=scheduleRequest(minutes,enabled)}catch(e){setError(e.message);return;}
  lock.current=true;setBusy(true);setError('');
  const abort=new AbortController();controller.current=abort;
  try{
   const result=await callForAccount(account,schedulePath(id,draft),{...request,signal:abort.signal});
   if(result?.changed!==true)throw new Error('Unconfirmed save');
   if(!abort.signal.aborted){await client.invalidateQueries({queryKey:key});setEdit(null);}
  }catch(e){if(!abort.signal.aborted){setError(scheduleError(e.status));await client.invalidateQueries({queryKey:key});}}
  finally{lock.current=false;if(!abort.signal.aborted)setBusy(false);}
 }
 return <section className="connect-diagnostic-history connect-schedule" aria-label="Automatic synchronization"><header><h4><CalendarClock size={16}/> Automatic synchronization</h4><button type="button" className="secondary" disabled={busy||q.isFetching} aria-label="Refresh schedule" onClick={()=>{setEdit(null);setError('');q.refetch()}}><RefreshCw size={15}/></button></header>{q.isPending?<TableSkeleton rows={2} columns={2}/>:q.isError?<Feedback title="Schedule unavailable" onRetry={()=>q.refetch()}/>:<><div className="connect-draft-summary"><article><small>Status</small><strong>{state.enabled?'Enabled':'Disabled'}</strong></article><article><small>Next run (UTC)</small><strong>{state.next_run_at??'—'}</strong></article><article><small>Last run (UTC)</small><strong>{state.last_run_at??'—'}</strong></article></div>{state.last_error&&<p role="status">Last scheduling issue: {state.last_error.replaceAll('_',' ')}</p>}{!state.cursor_ready&&<p>Complete a full synchronization before enabling automatic imports.</p>}{!writable&&<p>Schedule configuration is disabled.</p>}<form className="connect-setup-form" onSubmit={save}><label><input type="checkbox" checked={enabled} disabled={!writable||busy||(!state.cursor_ready&&!enabled)} onChange={e=>setEdit({enabled:e.target.checked,minutes})}/> Enable automatic incremental synchronization</label><label>Frequency<select value={minutes} disabled={!writable||busy} onChange={e=>setEdit({enabled,minutes:Number(e.target.value)})}>{SCHEDULE_INTERVALS.filter(v=>state.intervals?.includes(v)).map(v=><option key={v} value={v}>{intervalLabel(v)}</option>)}</select></label><div className="connect-draft-actions"><button type="submit" className="secondary" disabled={!writable||busy||!edit||(enabled&&!state.cursor_ready)}><Save size={16}/>{busy?'Saving…':'Save schedule'}</button></div>{error&&<p role="alert">{error}</p>}</form></>}</section>;
}
