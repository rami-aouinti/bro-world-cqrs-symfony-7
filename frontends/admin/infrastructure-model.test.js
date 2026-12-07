import test from 'node:test';
import assert from 'node:assert/strict';
import {graphModel,impactOf,brokerModel,layoutNodes} from './infrastructure-model.js';
test('missing expected worker is down and stale state unknown',()=>{
 const r={expected_runtime:{missing:['order-worker']},containers:[]};
 assert.equal(graphModel(r).nodes[0].status,'Down');
 assert.equal(graphModel(r,true).nodes[0].status,'Unknown');
});
test('impact follows reverse dependency edges without cycles',()=>{
 const edges=[{source:'a',target:'b'},{source:'b',target:'c'},{source:'c',target:'b'}];
 assert.deepEqual([...impactOf('b',edges)].sort(),['a','c']);
 assert.equal(layoutNodes(['a','b','c'].map(id=>({id})),edges).size,3);
});
test('broker bindings preserve routing keys and avoid fabricated health',()=>{
 const r={broker_bindings:{bindings:[{source_name:'orders',destination_name:'billing',destination_kind:'queue',routing_key:'paid'}]}};
 const m=brokerModel(r);
 assert.equal(m.edges[0].label,'paid');
 assert.equal(m.nodes.length,2);
 assert.ok(m.nodes.every(n=>n.status==='Unknown'));
});

import {simulateFailure,workerSummary} from './infrastructure-model.js';
test('simulation is isolated from observed status',()=>{const m=graphModel({infrastructure_graph:{services:[{id:'order-worker',dependencies:['rabbitmq']},{id:'rabbitmq',dependencies:[]}]},containers:[]});assert.deepEqual(simulateFailure(m,'rabbitmq').affected,['order-worker']);assert.equal(m.nodes[0].status,'Not created');assert.equal(workerSummary(m).other,1)});
