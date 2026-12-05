import React from 'react';
import DOMPurify from 'dompurify';
import {decodeRich} from '../rich-content';
export function sanitizeRich(html){const fragment=DOMPurify.sanitize(html,{ALLOWED_TAGS:['p','br','strong','b','em','i','s','strike','u','h2','h3','ul','ol','li','blockquote','pre','code','hr','img','a'],ALLOWED_ATTR:['src','alt','href'],ALLOW_DATA_ATTR:false,ALLOW_ARIA_ATTR:false,RETURN_DOM_FRAGMENT:true});for(const img of fragment.querySelectorAll('img')){if(!safeContentUrl(img.getAttribute('src'),true)){img.remove();continue}img.setAttribute('loading','lazy');img.setAttribute('decoding','async')}for(const a of fragment.querySelectorAll('a')){if(!safeContentUrl(a.getAttribute('href')))a.removeAttribute('href')}const root=document.createElement('div');root.append(fragment);return root.innerHTML}
export function safeContentUrl(value,image=false){if(typeof value!=='string'||!value||/[\\\u0000-\u0020\u007f]/.test(value)||value.startsWith('//'))return false;if(value.startsWith('/'))return true;try{const url=new URL(value);return (image?url.protocol==='https:':['https:','http:'].includes(url.protocol))&&!url.username&&!url.password}catch{return false}}
export function RichContent({value,className=''}){
 const html=decodeRich(value);
 return html===null?<div className={className} style={{whiteSpace:'pre-wrap'}}>{value}</div>:<div className={'bw-rich-content '+className} dangerouslySetInnerHTML={{__html:sanitizeRich(html)}}/>;
}
