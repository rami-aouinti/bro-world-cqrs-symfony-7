import test from 'node:test';
import assert from 'node:assert/strict';
import {metrics,defaultPreferences,normalizePreferences,readPreferences,savePreferences,toggleColumn,preferenceKey} from '../admin/reporting-preferences.js';
test('invalid preferences fall back to defaults',()=>{
 assert.deepEqual(normalizePreferences({metric:'unknown',columns:['invalid']}),defaultPreferences());
 assert.deepEqual(readPreferences({getItem:()=>'{broken'}),defaultPreferences());
});
test('columns are allowlisted, deduplicated and ordered',()=>{
 assert.deepEqual(normalizePreferences({metric:'paidOrders',columns:['paidOrders','invalid','capturedMinor','paidOrders']}),{metric:'paidOrders',columns:['capturedMinor','paidOrders']});
});
test('last visible column cannot be hidden',()=>{
 const value={metric:'netMinor',columns:['netMinor']};
 assert.deepEqual(toggleColumn(value,'netMinor'),value);
 assert.deepEqual(toggleColumn(value,'paidOrders').columns,['netMinor','paidOrders']);
});
test('preferences round trip and tolerate storage failures',()=>{
 const map=new Map(),storage={getItem:k=>map.get(k),setItem:(k,v)=>map.set(k,v)};
 const value={metric:'paidOrders',columns:['paidOrders']};
 savePreferences(storage,value);
 assert.ok(map.has(preferenceKey));
 assert.deepEqual(readPreferences(storage),value);
 assert.doesNotThrow(()=>savePreferences({setItem(){throw Error('denied')}},value));
 assert.equal(defaultPreferences().columns.length,metrics.length);
});
