export const sectionLayouts=Object.freeze(['equal-2','wide-left','wide-right','equal-3']);
export function normalizeSectionLayout(value){return sectionLayouts.includes(value)?value:null}
export function columnCount(layout){return layout==='equal-3'?3:normalizeSectionLayout(layout)?2:0}
export function sectionMarkup(layout,columns){
 const count=columnCount(layout);
 if(!count||!Array.isArray(columns)||columns.length!==count||columns.some(x=>typeof x!=='string'))throw new Error('Invalid section layout');
 return '<div data-bw-section="'+layout+'">'+columns.map(html=>'<div data-bw-column="1">'+(html||'<p></p>')+'</div>').join('')+'</div>';
}
