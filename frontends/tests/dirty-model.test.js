import test from 'node:test';
import assert from 'node:assert/strict';
import {isFormDirty} from '../shared/forms/dirty-model.js';
test('dirty tracking ignores object key order but detects changed values',()=>{
 assert.equal(isFormDirty({a:1,b:{x:2,y:3}},{b:{y:3,x:2},a:1}),false);
 assert.equal(isFormDirty({a:1},{a:'1'}),true);
 assert.equal(isFormDirty({a:[1,2]},{a:[2,1]}),true);
 assert.equal(isFormDirty({a:null},{}),true);
});
