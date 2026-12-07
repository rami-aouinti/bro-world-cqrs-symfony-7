export function registrationPayload(name,slug,plan){
 const clean=typeof name==='string'?name.trim():'';
 if(!clean||new TextEncoder().encode(clean).length>160)throw new Error('Enter a company name (maximum 160 UTF-8 bytes).');
 if(typeof slug!=='string'||!/^[a-z0-9](?:[a-z0-9-]{0,78}[a-z0-9])?$/.test(slug))throw new Error('Use 1–80 lowercase letters, digits or internal hyphens for the slug.');
 if(!['starter','professional','enterprise'].includes(plan))throw new Error('Select a valid plan.');
 return {name:clean,slug,plan};
}
export function registrationError(status){
 return ({400:'Check your organization details.',401:'Sign in again.',403:'Registration is not permitted.',404:'Registration is not enabled.',409:'This organization slug is unavailable.',429:'Too many requests. Try again later.'})[status]||'Registration could not be confirmed. Refresh your organization list before retrying.';
}
