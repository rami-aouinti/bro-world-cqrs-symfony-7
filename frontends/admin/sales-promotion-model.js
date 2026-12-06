export function promotionStatus(p,now=Date.now()){
 if(!Number(p.active))return 'disabled';
 const date=s=>Date.parse(s.replace(' ','T')+(s.endsWith('Z')?'':'Z'));
 return now<date(p.starts_at)?'scheduled':now>=date(p.ends_at)?'expired':'active';
}
export function monthDays(month){
 const [year,m]=month.split('-').map(Number);
 const first=new Date(Date.UTC(year,m-1,1));
 return {offset:(first.getUTCDay()+6)%7,days:Array.from({length:new Date(Date.UTC(year,m,0)).getUTCDate()},(_,i)=>new Date(Date.UTC(year,m-1,i+1)).toISOString().slice(0,10))};
}
export function promotionsOnDay(rows,day){
 return rows.filter(r=>r.starts_at.replace(' ','T')<day+'T23:59:59.999'&&r.ends_at.replace(' ','T').replace(/Z$/,'')>day+'T00:00:00');
}
