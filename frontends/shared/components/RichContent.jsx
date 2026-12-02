import React from 'react';
import DOMPurify from 'dompurify';
import {decodeRich} from '../rich-content';
export function sanitizeRich(html){return DOMPurify.sanitize(html,{ALLOWED_TAGS:['p','br','strong','b','em','i','s','strike','u','h2','h3','ul','ol','li','blockquote','pre','code','hr'],ALLOWED_ATTR:[],ALLOW_DATA_ATTR:false,ALLOW_ARIA_ATTR:false})}
export function RichContent({value,className=''}){
 const html=decodeRich(value);
 return html===null?<div className={className} style={{whiteSpace:'pre-wrap'}}>{value}</div>:<div className={'bw-rich-content '+className} dangerouslySetInnerHTML={{__html:sanitizeRich(html)}}/>;
}
