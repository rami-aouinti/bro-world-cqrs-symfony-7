import {attemptStates,inboxStates} from './sms-governance.js';
export function operationsUrl(kind,page,status='',provider=''){
 if(!['attempts','inbox'].includes(kind)||!Number.isInteger(page)||page<1||page>1000||!['','twilio','vonage'].includes(provider)||!['',...(kind==='attempts'?attemptStates:inboxStates)].includes(status))throw new Error('Invalid SMS operations filters');
 return '/api/notifications/operations/sms/'+kind+'?'+new URLSearchParams({page:String(page),status,provider}).toString();
}
export function operationsPage(data,kind,page){
 if(!['attempts','inbox'].includes(kind)||!Array.isArray(data?.items)||data.items.length>25||data.page!==page||typeof data.has_more!=='boolean'||(page===1000&&data.has_more))throw new Error('Invalid SMS operations response');
 const rows=data.items.map(row=>{
  if(!row||!['twilio','vonage'].includes(row.provider))throw new Error('Invalid SMS operations response');
  if(kind==='attempts'){
   const attempt=typeof row.attempt==='string'&&/^[1-9]\d{0,9}$/.test(row.attempt)?Number(row.attempt):row.attempt;
   if(typeof row.notification_id!=='string'||!/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/i.test(row.notification_id)||!Number.isSafeInteger(attempt)||attempt<1||!attemptStates.includes(row.status)||typeof row.reserved_micros!=='string'||!/^\d{1,20}$/.test(row.reserved_micros))throw new Error('Invalid SMS operations response');
   return {id:row.notification_id+':'+attempt,notification_id:row.notification_id,attempt,provider:row.provider,status:row.status,reserved_micros:row.reserved_micros,created_at:row.created_at,updated_at:row.updated_at};
  }
  if(typeof row.id!=='string'||!/^\d{1,20}$/.test(row.id)||!inboxStates.includes(row.state)||!['delivered','undeliverable'].includes(row.outcome))throw new Error('Invalid SMS operations response');
  return {id:row.id,provider:row.provider,state:row.state,outcome:row.outcome,received_at:row.received_at,next_attempt_at:row.next_attempt_at,processed_at:row.processed_at};
 });
 if(new Set(rows.map(r=>r.id)).size!==rows.length)throw new Error('Duplicate SMS operations row');
 return {rows,hasNext:data.has_more};
}
