import {lifecyclePath} from './connect-lifecycle-model.js';
const uuid=/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i;
export function syncPath(org,draft,job=null,products=false,offset=0){
 let path=lifecyclePath(org,draft)+'/sync-jobs';
 if(job!==null){if(typeof job!=='string'||!uuid.test(job))throw new Error('Invalid job ID');path+='/'+job;}
 if(products){if(job===null)throw new Error('Job required');path+='/products';}
 if(!Number.isInteger(offset)||offset<0||offset>10000)throw new Error('Invalid offset');
 return path+(offset?'?offset='+offset:'');
}
export function syncActive(status){return status==='queued'||status==='running'}
export function syncStatus(status){
 return ({queued:{label:'Queued',tone:'neutral'},running:{label:'Running',tone:'warning'},completed:{label:'Completed',tone:'success'},failed:{label:'Failed',tone:'danger'},cancelled:{label:'Cancelled',tone:'neutral'}})[status]||{label:'Unknown',tone:'neutral'};
}
export function syncError(status){
 return status===409?'Synchronization requirements are not met. Refresh the history.':status===403?'Synchronization permission unavailable.':'Request not confirmed. Refresh before retrying.';
}

export function syncActionPath(org,draft,job,action){
 if(!['retry','cancel'].includes(action)||job===null||job===undefined)throw new Error('Invalid job action');
 return syncPath(org,draft,job)+'/'+action;
}
export function canSyncAction(job,action,flags){
 if(action==='cancel')return flags?.cancel_enabled===true&&syncActive(job?.status);
 if(action==='retry')return flags?.start_enabled===true&&['failed','cancelled'].includes(job?.status);
 return false;
}

export function syncHistoryPath(org,draft,job,kind,offset=0){
 if(!['audit','retries'].includes(kind)||typeof job!=='string')throw new Error('Invalid history reference');
 if(!Number.isInteger(offset)||offset<0||offset>10000)throw new Error('Invalid offset');
 return syncPath(org,draft,job)+'/'+kind+(offset?'?offset='+offset:'');
}

export const SYNC_REPORT_PERIODS=Object.freeze([7,14,30]);
export function syncAnalyticsPath(org,draft,days=7,csv=false){
 if(!SYNC_REPORT_PERIODS.includes(days)||typeof csv!=='boolean')throw new Error('Invalid reporting options');
 return syncPath(org,draft)+'/analytics'+(csv?'.csv':'')+'?days='+days;
}

export function syncChangesPath(org,draft,job,type='all',offset=0){
 if(typeof job!=='string'||!['all','added','modified'].includes(type)||!Number.isInteger(offset)||offset<0||offset>10000)throw new Error('Invalid change report options');
 return syncPath(org,draft,job)+'/changes?type='+type+'&offset='+offset;
}
export function diffValue(present,value){
 if(present!==true)return 'Not present';
 if(value===null)return 'Null';
 if(typeof value==='boolean')return value?'Yes':'No';
 return typeof value==='string'||typeof value==='number'?String(value):'—';
}

export function syncPresencePath(org,draft,filter='missing',offset=0){
 if(!['all','present','missing'].includes(filter)||!Number.isInteger(offset)||offset<0||offset>10000)throw new Error('Invalid presence report options');
 return syncPath(org,draft)+'/presence?filter='+filter+'&offset='+offset;
}
