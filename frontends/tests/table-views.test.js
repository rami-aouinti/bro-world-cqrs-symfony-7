import test from 'node:test';
import assert from 'node:assert/strict';
import {normalizeDensity,normalizeLayout,normalizeViews,saveView} from '../shared/components/table-views.js';
const columns=[{key:'name',hideable:false},{key:'price'},{key:'status'}];
test('normalizes density and outdated column preferences',()=>{
 assert.equal(normalizeDensity('invalid'),'standard');
 const result=normalizeLayout({density:'compact',prefs:{order:['missing','price'],hidden:['name','status'],widths:{price:900}},pinning:{left:['missing','name','name','price','status']}},columns);
 assert.deepEqual(result.prefs.order,['price','name','status']);
 assert.deepEqual(result.prefs.hidden,['status']);
 assert.equal(result.prefs.widths.price,720);
 assert.deepEqual(result.pinning.left,['name','price']);
 assert.equal(result.density,'compact');
});
test('saved layouts are bounded, named and replaceable',()=>{
 const views=normalizeViews(Array.from({length:20},(_,i)=>({name:'View '+i,layout:{}})),columns);
 assert.equal(views.length,12);
 const updated=saveView(views,' View 1 ',{density:'comfortable'},columns);
 assert.equal(updated.length,12);
 assert.equal(updated[0].name,'View 1');
 assert.equal(updated[0].layout.density,'comfortable');
 assert.equal(updated.filter(v=>v.name==='View 1').length,1);
});
