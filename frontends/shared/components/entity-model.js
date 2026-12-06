export function entityInitials(name){
 return String(name??'').trim().split(/\s+/u).filter(Boolean).slice(0,2).map(word=>Array.from(word)[0].toLocaleUpperCase()).join('')||'?';
}
