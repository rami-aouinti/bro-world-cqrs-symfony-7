import test from 'node:test';
import assert from 'node:assert/strict';
import {detailUrl,detailSnapshot} from '../admin/sms-detail.js';
const row={notification_id:'12345678-1234-1234-1234-123456789abc',attempt:1,provider:'twilio',status:'accepted',reserved_micros:'123456'};
const timestamp='2026-12-07 22:00:00.123456';
const response=()=>({attempt:row,segments:[{status:'accepted',created_at:timestamp,updated_at:timestamp}],receipts:[{status:'delivered',received_at:timestamp}],segments_truncated:false,receipts_truncated:true});
test('builds bounded detail URL',()=>{assert.match(detailUrl(row),/123456789abc\/1$/);assert.throws(()=>detailUrl({...row,attempt:4294967296}));assert.throws(()=>detailUrl({...row,notification_id:'../'}));});
test('validates detail and keeps truncation visible',()=>{const result=detailSnapshot(response(),row);assert.equal(result.receipts_truncated,true);assert.equal(result.attempt.reserved_micros,'123456');});
test('rejects mismatched identity and unsupported history states',()=>{assert.throws(()=>detailSnapshot(response(),{...row,attempt:2}));const data=response();data.receipts[0].status='accepted';assert.throws(()=>detailSnapshot(data,row));});
