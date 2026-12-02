export const LIMITS={favorites:50,compare:4};
export const validId=id=>typeof id==='string'&&/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(id);
export function cleanIds(value,limit){return Array.isArray(value)?[...new Set(value.filter(validId).map(id=>id.toLowerCase()))].slice(0,limit):[]}
export function toggleId(ids,id,limit){if(!validId(id))return ids;id=id.toLowerCase();if(ids.includes(id))return ids.filter(x=>x!==id);return ids.length>=limit?ids:[...ids,id]}
