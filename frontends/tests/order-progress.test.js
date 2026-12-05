import test from 'node:test';
import assert from 'node:assert/strict';
import {orderProgress} from '../shop/order-progress.js';
test('progress reflects server state without claiming shipping',()=>{
 assert.deepEqual(orderProgress('reserved').stages.map(s=>s.state),['complete','current','upcoming','upcoming']);
 assert.ok(orderProgress('paid').stages.every(s=>s.state==='complete'));
 assert.ok(orderProgress('cancelled').interrupted);
 assert.ok(orderProgress('unrecognized').stages.every(s=>s.state==='unknown'));
});
