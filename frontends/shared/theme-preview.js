import {themeTokens} from './storefront-tokens.js';
export const PREVIEW_MESSAGE='bro-world:theme-preview:v1';
export const PREVIEW_READY='bro-world:theme-preview-ready:v1';
const ids=['marketplace','luxury','next'];
export function previewPayload(theme,tokens,appearance){
 if(!ids.includes(theme))return null;
 return {type:PREVIEW_MESSAGE,theme,tokens:themeTokens(theme,tokens),...(['light','dark'].includes(appearance)?{appearance}:{})};
}
export function readPreview(event,origin,parent){
 if(event.origin!==origin||event.source!==parent||event.data?.type!==PREVIEW_MESSAGE)return null;
 return previewPayload(event.data.theme,event.data.tokens,event.data.appearance);
}
