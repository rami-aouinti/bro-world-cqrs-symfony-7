export const PAGE_SIZE=50;
export function notificationPage(value){
 const page=Number(value);
 return Number.isInteger(page)?Math.max(1,Math.min(1000,page)):1;
}
export function notificationRows(response){
 if(!Array.isArray(response?.items))throw new Error('Unexpected API response');
 return response.items.filter(row=>row&&typeof row.id==='string'&&['email','push','sms'].includes(row.channel)&&['queued','processing','sent','failed'].includes(row.status));
}
export function notificationDate(value,locale){
 if(typeof value!=='string')return '—';
 const date=new Date(value.replace(' ','T').replace(/(\.\d{3})\d+$/,'$1')+(/(?:Z|[+-]\d\d:\d\d)$/.test(value)?'':'Z'));
 return Number.isFinite(date.getTime())?new Intl.DateTimeFormat(locale,{dateStyle:'medium',timeStyle:'short'}).format(date):'—';
}
