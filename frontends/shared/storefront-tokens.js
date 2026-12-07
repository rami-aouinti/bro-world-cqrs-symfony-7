export const THEME_TOKEN_DEFAULTS=Object.freeze({
 marketplace:Object.freeze({radius:12,density:'compact',typography:'sans',accent:'#3156d3'}),
 luxury:Object.freeze({radius:0,density:'spacious',typography:'serif',accent:'#8a6333'}),
 next:Object.freeze({radius:24,density:'comfortable',typography:'sans',accent:'#5031a0'})
});
export function themeTokens(theme,value){
 const defaults=Object.hasOwn(THEME_TOKEN_DEFAULTS,theme)?THEME_TOKEN_DEFAULTS[theme]:THEME_TOKEN_DEFAULTS.marketplace;
 const v=value&&typeof value==='object'?value:{};
 return {radius:Number.isInteger(v.radius)&&v.radius>=0&&v.radius<=32?v.radius:defaults.radius,density:['compact','comfortable','spacious'].includes(v.density)?v.density:defaults.density,typography:['sans','serif'].includes(v.typography)?v.typography:defaults.typography,accent:typeof v.accent==='string'&&/^#[0-9a-f]{6}$/i.test(v.accent)?v.accent:defaults.accent};
}
export function tokenVariables(tokens){
 return {'--bw-custom-radius':tokens.radius+'px','--bw-custom-gap':({compact:12,comfortable:20,spacious:32})[tokens.density]+'px','--bw-custom-font':tokens.typography==='serif'?'Georgia, serif':'system-ui, sans-serif','--bw-custom-accent':tokens.accent};
}
