import test from 'node:test';
import assert from 'node:assert/strict';
import {percentile,summarizeTraces,observationWaterfall,traceExport} from '../admin/infrastructure-trace-analytics.js';
const row={correlation_id:'id',service:'order',kind:'http',operation:'POST',duration_ms:100,success:true,timestamp:'2026-12-07T10:00:00.100Z'};
test('nearest rank and empty values',()=>{assert.equal(percentile([1,2,3,100],.95),100);assert.equal(percentile([], .95),null)});
test('analytics distinguishes failures and retries',()=>{const r=summarizeTraces([row,{...row,kind:'consumer',success:false,retry:true,duration_ms:300}]);assert.equal(r.failed,1);assert.equal(r.retries,1);assert.equal(r.slow,1);assert.equal(r.services.length,2)});
test('waterfall uses overlapping time window not summed durations',()=>{const r=observationWaterfall([row,{...row,duration_ms:50}]);assert.equal(r.window,100);assert.equal(r.rows[1].offset,50)});
test('export excludes unknown fields',()=>{const r=traceExport([{...row,secret:'hidden'}],{partial:true});assert.equal(r.partial,true);assert.equal(r.observations[0].secret,undefined)});
