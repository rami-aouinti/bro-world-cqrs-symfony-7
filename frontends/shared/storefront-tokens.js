export const THEME_TOKEN_DEFAULTS=Object.freeze({
 marketplace:Object.freeze({radius:12,density:'compact',typography:'sans',accent:'#3156d3'}),
 luxury:Object.freeze({radius:0,density:'spacious',typography:'serif',accent:'#8a6333'}),
 next:Object.freeze({radius:24,density:'comfortable',typography:'sans',accent:'#5031a0'})
});
const COLOR_FIELDS=Object.freeze(['primary','secondary','accent','background','surface']);
const isColor=value=>typeof value==='string'&&/^#[0-9a-f]{6}$/i.test(value);
export const MODE_PALETTE_DEFAULTS=Object.freeze({
 marketplace:Object.freeze({light:Object.freeze({primary:'#152235',secondary:'#e8eef5',accent:'#3156b5',background:'#f1f4f8',surface:'#ffffff'}),dark:Object.freeze({primary:'#142235',secondary:'#24374b',accent:'#f7c66e',background:'#101a27',surface:'#1a293a'})}),
 luxury:Object.freeze({light:Object.freeze({primary:'#292520',secondary:'#efe8dc',accent:'#80572c',background:'#f7f3eb',surface:'#fffdf8'}),dark:Object.freeze({primary:'#211b16',secondary:'#352c25',accent:'#e0bb83',background:'#1c1815',surface:'#27211c'})}),
 next:Object.freeze({light:Object.freeze({primary:'#30205b',secondary:'#eae3f9',accent:'#5935aa',background:'#f3f0fc',surface:'#fefcff'}),dark:Object.freeze({primary:'#211641',secondary:'#302347',accent:'#c5a9ff',background:'#130e24',surface:'#211832'})})
});
export function modePalette(theme,mode,value){
 const defaults=(MODE_PALETTE_DEFAULTS[theme]||MODE_PALETTE_DEFAULTS.marketplace)[mode==='dark'?'dark':'light'];
 return {...defaults,...Object.fromEntries(COLOR_FIELDS.filter(key=>isColor(value?.[key])).map(key=>[key,value[key]]))};
}
export function themeTokens(theme,value){
 const defaults=Object.hasOwn(THEME_TOKEN_DEFAULTS,theme)?THEME_TOKEN_DEFAULTS[theme]:THEME_TOKEN_DEFAULTS.marketplace;
 const v=value&&typeof value==='object'?value:{};
 const result={radius:Number.isInteger(v.radius)&&v.radius>=0&&v.radius<=32?v.radius:defaults.radius,density:['compact','comfortable','spacious'].includes(v.density)?v.density:defaults.density,typography:['sans','serif'].includes(v.typography)?v.typography:defaults.typography,accent:isColor(v.accent)?v.accent:defaults.accent};
 for(const mode of ['light','dark']){
  const palette=Object.fromEntries(COLOR_FIELDS.filter(key=>isColor(v[mode]?.[key])).map(key=>[key,v[mode][key]]));
  if(Object.keys(palette).length)result[mode]=palette;
 }
 if(['default','flat','soft','material'].includes(v.elevation))result.elevation=v.elevation;
 return result;
}
import {readableInk} from './theme-model.js';
export function tokenVariables(tokens){
 const vars={'--bw-custom-radius':tokens.radius+'px','--bw-custom-gap':({compact:12,comfortable:20,spacious:32})[tokens.density]+'px','--bw-custom-font':tokens.typography==='serif'?'Georgia, serif':'system-ui, sans-serif','--bw-custom-accent':tokens.accent};
 for(const mode of ['light','dark']){
  for(const key of COLOR_FIELDS){
   const color=tokens[mode]?.[key];
   if(!isColor(color))continue;
   vars['--bw-mode-'+mode+'-'+key]=color;
   if(['primary','accent','surface','background','secondary'].includes(key))vars['--bw-mode-'+mode+'-'+key+'-ink']=readableInk(color);
  }
 }
 const elevation={flat:'none',soft:'0 2px 8px rgb(0 0 0 / 8%)',material:'0 4px 6px -1px rgb(0 0 0 / 10%), 0 2px 4px -1px rgb(0 0 0 / 6%)'};
 if(Object.hasOwn(elevation,tokens.elevation))vars['--bw-custom-elevation']=elevation[tokens.elevation];
 return vars;
}
