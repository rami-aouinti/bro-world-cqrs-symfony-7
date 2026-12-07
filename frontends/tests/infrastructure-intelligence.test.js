import test from 'node:test';
import assert from 'node:assert/strict';
import {analyzeInfrastructure} from '../admin/infrastructure-intelligence.js';
const base={generated_at:'2026-12-07T20:00:00Z',resources:{memory:{used:96,total:100}},rabbitmq:{available:true,ready:300,queues:[{name:'orders',messages_ready:300,consumers:0}]},expected_runtime:{configured:true,missing:['order-worker']},infrastructure_graph:{available:true,services:[{id:'order-worker',dependencies:['rabbitmq']},{id:'rabbitmq',dependencies:[]}]},containers:[]};
test('stale and incomplete snapshots withhold score',()=>{assert.equal(analyzeInfrastructure(base,true).score,null);assert.equal(analyzeInfrastructure({...base,resources:null}).score,null)});
test('pressure, missing worker and backlog are distinct findings',()=>{const r=analyzeInfrastructure(base);assert.ok(r.findings.some(f=>f.id==='pressure:RAM'));assert.ok(r.findings.some(f=>f.id==='component:order-worker'));assert.ok(r.findings.some(f=>f.id==='queue:orders'));assert.equal(r.score,55);assert.equal(r.risks[0].id,'rabbitmq')});
test('historical deviation requires six prior buckets',()=>{const t=Date.parse(base.generated_at)/1000;const r=analyzeInfrastructure({...base,metrics_history:Array.from({length:6},(_,i)=>({ts:t-300*(i+1),ready:20}))});assert.ok(r.findings.some(f=>f.id==='backlog-anomaly'))});
test('missing broker data never interpreted as zero backlog',()=>{const r=analyzeInfrastructure({...base,rabbitmq:{available:false}});assert.equal(r.score,null);assert.ok(!r.findings.some(f=>f.id.startsWith('queue:')))});
