export const attemptStates=['reserved','dispatching','accepted','unknown','rejected','delivered','undeliverable'];
export const inboxStates=['pending','applied','review'];
const count=value=>{if(!Number.isSafeInteger(value)||value<0)throw new Error('Invalid SMS governance response');return value};
export function governanceSnapshot(data){
 if(!data||typeof data.live_dispatch_enabled!=='boolean')throw new Error('Invalid SMS governance response');
 const quotas=Object.fromEntries(['day','month'].map(period=>{
  const q=data.quotas?.[period];
  if(!q||typeof q.period_start!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(q.period_start)||typeof q.reserved_micros!=='string'||!/^\d{1,20}$/.test(q.reserved_micros))throw new Error('Invalid SMS governance response');
  return [period,{...q,reserved_count:count(q.reserved_count)}];
 }));
 const states=(source,keys)=>Object.fromEntries(keys.map(key=>[key,count(source?.[key])]));
 return {quotas,attempts:states(data.attempts,attemptStates),inbox:states(data.inbox,inboxStates),oldest_pending_seconds:count(data.oldest_pending_seconds),live_dispatch_enabled:data.live_dispatch_enabled};
}
export function formatMicros(value,locale){
 const n=BigInt(value),whole=n/1000000n,fraction=(n%1000000n).toString().padStart(6,'0').replace(/0+$/,'');
 const formatter=new Intl.NumberFormat(locale);
 const decimal=new Intl.NumberFormat(locale).formatToParts(1.1).find(p=>p.type==='decimal')?.value||'.';
 const digits=new Intl.NumberFormat(locale,{useGrouping:false});
 return formatter.format(whole)+(fraction?decimal+[...fraction].map(d=>digits.format(Number(d))).join(''):'');
}
