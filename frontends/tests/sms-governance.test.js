import test from 'node:test';
import assert from 'node:assert/strict';
import {governanceSnapshot,formatMicros,attemptStates,inboxStates} from '../admin/sms-governance.js';
const payload=()=>({quotas:{day:{period_start:'2026-12-07',reserved_count:0,reserved_micros:'0'},month:{period_start:'2026-12-01',reserved_count:1,reserved_micros:'1234567'}},attempts:Object.fromEntries(attemptStates.map(k=>[k,0])),inbox:Object.fromEntries(inboxStates.map(k=>[k,0])),oldest_pending_seconds:0,live_dispatch_enabled:false});
test('validates governance snapshot without inventing missing metrics',()=>{assert.equal(governanceSnapshot(payload()).quotas.month.reserved_micros,'1234567');assert.throws(()=>governanceSnapshot({}),/Invalid SMS/);const p=payload();delete p.inbox.review;assert.throws(()=>governanceSnapshot(p),/Invalid SMS/);});
test('formats millionths without rounding or floating-point conversion',()=>{assert.equal(formatMicros('1234567','en'),'1.234567');assert.equal(formatMicros('1000000','de'),'1');assert.equal(formatMicros('9007199254740993000001','en'),'9,007,199,254,740,993.000001');});
