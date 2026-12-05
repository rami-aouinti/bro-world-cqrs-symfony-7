export const sectionLayouts=Object.freeze(['equal-2','wide-left','wide-right','equal-3']);
export function normalizeSectionLayout(value){return sectionLayouts.includes(value)?value:null}
export function columnCount(layout){return layout==='equal-3'?3:normalizeSectionLayout(layout)?2:0}
export function sectionMarkup(layout,columns){
 const count=columnCount(layout);
 if(!count||!Array.isArray(columns)||columns.length!==count||columns.some(x=>typeof x!=='string'))throw new Error('Invalid section layout');
 return '<div data-bw-section="'+layout+'">'+columns.map(html=>'<div data-bw-column="1">'+(html||'<p></p>')+'</div>').join('')+'</div>';
}

export const sectionOptions=Object.freeze({
 gap:['default','none','small','large'],
 padding:['none','small','medium','large'],
 background:['none','muted','contrast'],
 border:['none','line','rounded'],
 align:['start','center','end'],
 visibility:['all','desktop','mobile']
});
export function normalizeSectionProperties(input={}){
 return Object.fromEntries(Object.entries(sectionOptions).map(([key,values])=>[key,values.includes(input?.[key])?input[key]:values[0]]));
}
export function readSectionProperties(element){return normalizeSectionProperties(Object.fromEntries(Object.keys(sectionOptions).map(key=>[key,element.getAttribute('data-bw-'+key)])))}
export function sectionPropertyAttributes(input){return Object.fromEntries(Object.entries(normalizeSectionProperties(input)).map(([key,value])=>['data-bw-'+key,value]))}
