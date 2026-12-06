import {defaultShopConfig} from './shop-config-defaults.js';
export const appearanceModes=Object.freeze(['light','dark','system']);
export function normalizeAppearance(value){return appearanceModes.includes(value)?value:'system'}
export function resolveAppearance(value,systemDark=false){const mode=normalizeAppearance(value);return mode==='system'?(systemDark?'dark':'light'):mode}
export function normalizePalette(settings){
 const theme=settings?.theme;
 const defaults=Object.hasOwn(defaultShopConfig.themes,theme)?defaultShopConfig.themes[theme]:defaultShopConfig.themes.midnight;
 const colors=typeof theme==='string'&&Object.hasOwn(settings?.themes||{},theme)?settings.themes[theme]:null;
 return Object.fromEntries(['primary','secondary','accent'].map(key=>[key,typeof colors?.[key]==='string'&&/^#[a-f0-9]{6}$/i.test(colors[key])?colors[key]:defaults[key]]));
}
export function readableInk(hex){
 const rgb=hex.slice(1).match(/../g).map(x=>parseInt(x,16)/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4);
 const luminance=.2126*rgb[0]+.7152*rgb[1]+.0722*rgb[2];
 return luminance>.179?'#000000':'#ffffff';
}
