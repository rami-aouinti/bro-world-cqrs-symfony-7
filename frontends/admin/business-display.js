export const isTechnical=value=>typeof value==='string'&&(/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i.test(value)||/^[a-f0-9]{32,64}$/i.test(value));
export function formatDate(value,locale='en',time=true){
 if(typeof value!=='string'||!value)return '—';
 if(/^\d{4}-\d{2}$/.test(value))value+='-01';
 if(/^\d{4}$/.test(value))return value;
 const dateOnly=/^\d{4}-\d{2}-\d{2}$/.test(value);
 const normalized=/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?$/.test(value)?value.replace(' ','T')+'Z':value;
 const date=new Date(normalized);
 if(Number.isNaN(date.getTime()))return '—';
 return new Intl.DateTimeFormat(locale,{dateStyle:'medium',...(time&&!dateOnly?{timeStyle:'short'}:{timeZone:'UTC'})}).format(date);
}
export function formatMinor(value,currency,locale){try{const f=new Intl.NumberFormat(locale,{style:'currency',currency});return f.format(Number(value)/10**f.resolvedOptions().maximumFractionDigits)}catch{return '—'}}
