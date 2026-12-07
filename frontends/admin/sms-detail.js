import {operationsPage} from './sms-operations.js';

export function detailUrl(row){
 const id=row?.notification_id,attempt=row?.attempt;
 if(typeof id!=='string'||!/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/i.test(id)||!Number.isInteger(attempt)||attempt<1||attempt>4294967295)throw new Error('Invalid SMS detail identity');
 return '/api/notifications/operations/sms/attempts/'+encodeURIComponent(id)+'/'+attempt;
}
export function detailSnapshot(data,requested){
 if(!data||typeof data.segments_truncated!=='boolean'||typeof data.receipts_truncated!=='boolean')throw new Error('Invalid SMS detail response');
 const attempt=operationsPage({items:[data.attempt],page:1,has_more:false},'attempts',1).rows[0];
 if(attempt.notification_id!==requested.notification_id||attempt.attempt!==requested.attempt)throw new Error('Invalid SMS detail identity');
 const validate=(rows,states,fields)=>{
  if(!Array.isArray(rows)||rows.length>100)throw new Error('Invalid SMS history');
  return rows.map(row=>{
   if(!row||!states.includes(row.status)||fields.some(key=>typeof row[key]!=='string'||!/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z)?$/.test(row[key])))throw new Error('Invalid SMS history');
   return {status:row.status,...Object.fromEntries(fields.map(key=>[key,row[key]]))};
  });
 };
 return {attempt,segments:validate(data.segments,['accepted','delivered','undeliverable'],['created_at','updated_at']),receipts:validate(data.receipts,['delivered','undeliverable'],['received_at']),segments_truncated:data.segments_truncated,receipts_truncated:data.receipts_truncated};
}
