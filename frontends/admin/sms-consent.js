export const purposes=['transactional','marketing'];
export function consentLookupBody(recipient,page=1){
 if(typeof recipient!=='string'||!/^\+[1-9][0-9]{1,14}$/.test(recipient)||!Number.isInteger(page)||page<1||page>1000)throw new Error('Invalid consent lookup');
 return {recipient,page};
}
export function consentRevokeBody(recipient,purpose){
 consentLookupBody(recipient);
 if(!purposes.includes(purpose))throw new Error('Invalid consent purpose');
 return {recipient,purpose};
}
export function consentSnapshot(data,page){
 const validDate=v=>typeof v==='string'&&/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?Z?$/.test(v);
 const valid=row=>row&&purposes.includes(row.purpose)&&typeof row.granted==='boolean';
 if(!Array.isArray(data?.consents)||data.consents.length!==2||!purposes.every(p=>data.consents.filter(r=>r?.purpose===p).length===1)||!data.consents.every(r=>valid(r)&&(r.updated_at===null?!r.granted:validDate(r.updated_at))))throw new Error('Invalid consent response');
 const h=data.history;
 if(!h||h.page!==page||typeof h.has_more!=='boolean'||(page===1000&&h.has_more)||!Array.isArray(h.items)||h.items.length>25||!h.items.every(r=>valid(r)&&typeof r.id==='string'&&/^\d{1,20}$/.test(r.id)&&validDate(r.occurred_at))||new Set(h.items.map(r=>r.id)).size!==h.items.length)throw new Error('Invalid consent history');
 return {consents:data.consents.map(({purpose,granted,updated_at})=>({purpose,granted,updated_at})),history:{page,has_more:h.has_more,items:h.items.map(({id,purpose,granted,occurred_at})=>({id,purpose,granted,occurred_at}))}};
}
