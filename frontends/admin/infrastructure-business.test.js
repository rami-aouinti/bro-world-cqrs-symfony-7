import test from 'node:test';
import assert from 'node:assert/strict';
import {businessModel,workflows} from './infrastructure-business.js';
test('all route groups have nodes and valid edges',()=>{for(const key of Object.keys(workflows)){const g=businessModel({},true,key);const ids=new Set(g.nodes.map(n=>n.id));assert.ok(g.edges.length);assert.ok(g.edges.every(e=>ids.has(e.source)&&ids.has(e.target)));}});
test('exact broker evidence is distinct from declared consumer',()=>{const r={broker_bindings:{available:true,bindings:[{source_name:'order_events',destination_name:'billing_order_invoices',destination_kind:'queue',routing_key:'order.ready_for_invoicing.v1'}]}};const g=businessModel(r,false,'billing');assert.equal(g.edges.filter(e=>e.evidence==='Binding observed').length,1);assert.equal(g.edges.filter(e=>e.evidence==='Declared only').length,2);assert.equal(businessModel(r,true,'billing').edges.filter(e=>e.evidence==='Binding observed').length,0)});
