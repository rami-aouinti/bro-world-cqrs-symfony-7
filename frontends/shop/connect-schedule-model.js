import {lifecyclePath} from './connect-lifecycle-model.js';
export const SCHEDULE_INTERVALS=[15,30,60,120,360,720,1440,10080];
export function schedulePath(org,draft){return lifecyclePath(org,draft)+'/sync-schedule'}
export function scheduleRequest(minutes,enabled){
 if(!SCHEDULE_INTERVALS.includes(minutes)||typeof enabled!=='boolean')throw new Error('Invalid schedule.');
 return {method:'PUT',body:{interval_minutes:minutes,enabled}};
}
export function scheduleError(status){
 return status===409?'Complete a full synchronization before enabling scheduling.':status===403?'Schedule permission unavailable.':'Save not confirmed. Refresh before retrying.';
}
export function intervalLabel(minutes){
 return minutes<60?minutes+' minutes':minutes<1440?minutes/60+' hour'+(minutes===60?'':'s'):minutes===10080?'1 week':'1 day';
}
