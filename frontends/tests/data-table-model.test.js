import test from 'node:test';
import assert from 'node:assert/strict';
import {visibleColumns,moveColumn,reorderColumn,normalizeTablePreferences,clampColumnWidth,csvCell,tableCsv} from '../shared/components/data-table-model.js';
const columns=[{key:'name',title:'Name',hideable:false,exportValue:r=>r.name},{key:'price',title:'Price',exportValue:r=>r.price},{key:'actions',title:'Actions'}];
test('normalizes obsolete and duplicate column keys',()=>{
 const p=normalizeTablePreferences({order:['price','missing','price'],hidden:['name','actions','missing'],widths:{name:999,price:20,missing:200}},columns);
 assert.deepEqual(p,{order:['price','name','actions'],hidden:['actions'],widths:{name:720,price:90}});
 assert.deepEqual(visibleColumns(columns,p).map(c=>c.key),['price','name']);
});
test('never hides every column',()=>{
 const p=normalizeTablePreferences({hidden:['a','b']},[{key:'a'},{key:'b'}]);
 assert.equal(p.hidden.length,1);
});
test('keyboard and pointer reordering preserve hidden columns',()=>{
 const p=normalizeTablePreferences({hidden:['price']},columns);
 assert.deepEqual(moveColumn(columns,p,'actions',-1).order,['name','actions','price']);
 assert.deepEqual(reorderColumn(columns,p,'actions','name').order,['actions','name','price']);
 assert.deepEqual(reorderColumn(columns,p,'missing','name'),p);
});
test('widths stay within bounds',()=>{
 assert.equal(clampColumnWidth(1),90);
 assert.equal(clampColumnWidth(9999),720);
 assert.equal(clampColumnWidth(NaN),160);
});
test('CSV escapes formula prefixes and quotes',()=>{
 for(const value of ['=1+1','+1','-1','@SUM(A1)','  =1','\tbad'])assert.ok(csvCell(value).startsWith("\"'"));
 assert.equal(csvCell('a"b'),'"a""b"');
 assert.equal(tableCsv(columns,[{name:'Product',price:42}]),'"Name","Price"\r\n"Product","42"');
});
