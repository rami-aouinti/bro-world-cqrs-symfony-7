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
 return ({queued:{label:'Queued',tone:'neutral'},running:{label:'Running',tone:'warning'},completed:{label:'Completed',tone:'success'},failed:{label:'Failed',tone:'danger'}})[status]||{label:'Unknown',tone:'neutral'};
}
export function syncError(status){
 return status===409?'A synchronization is already pending. Refresh the history.':status===403?'Synchronization permission unavailable.':'Request not confirmed. Refresh before retrying.';
}
