export const RICH_PREFIX='BW-RICH-HTML:v1\n';
export const isRich=value=>typeof value==='string'&&value.startsWith(RICH_PREFIX);
export const encodeRich=html=>RICH_PREFIX+html;
export const decodeRich=value=>isRich(value)?value.slice(RICH_PREFIX.length):null;
export function escapeText(text){return String(text??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]))}
export function legacyHtml(value){return String(value??'').split('\n').map(line=>'<p>'+escapeText(line)+'</p>').join('')}
