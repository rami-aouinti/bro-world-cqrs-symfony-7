export function remainingTime(endsAt,now=Date.now()){
 if(typeof endsAt!=='string')return null;
 const end=Date.parse(endsAt);
 if(!Number.isFinite(end))return null;
 const seconds=Math.max(0,Math.ceil((end-now)/1000));
 return {seconds,days:Math.floor(seconds/86400),hours:Math.floor(seconds/3600)%24,minutes:Math.floor(seconds/60)%60,remainder:seconds%60};
}
export function flashLabel(time){
 if(!time||time.seconds===0)return '';
 const pad=n=>String(n).padStart(2,'0');
 return (time.days?time.days+'d ':'')+pad(time.hours)+':'+pad(time.minutes)+':'+pad(time.remainder);
}
