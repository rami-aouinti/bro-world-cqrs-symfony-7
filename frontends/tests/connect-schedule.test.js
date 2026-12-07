import test from 'node:test';
import assert from 'node:assert/strict';
import {schedulePath,scheduleRequest,intervalLabel,SCHEDULE_INTERVALS} from '../shop/connect-schedule-model.js';
const org='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
const draft='f8ad5eba-96bf-4f89-9d65-fb48b2f457ae';
test('schedule route is scoped to validated organization and connector IDs',()=>{
 assert.ok(schedulePath(org,draft).endsWith('/organizations/'+org+'/connector-drafts/'+draft+'/sync-schedule'));
 assert.throws(()=>schedulePath('../admin',draft));
 assert.throws(()=>schedulePath(org,'../admin'));
});
test('all supported intervals create exact boolean payloads',()=>{
 for(const interval of SCHEDULE_INTERVALS){
  assert.deepEqual(scheduleRequest(interval,true),{method:'PUT',body:{interval_minutes:interval,enabled:true}});
  assert.deepEqual(scheduleRequest(interval,false),{method:'PUT',body:{interval_minutes:interval,enabled:false}});
 }
});
test('unsupported intervals and nonboolean flags fail closed',()=>{
 for(const interval of [0,14,61,10081,'60',NaN])assert.throws(()=>scheduleRequest(interval,true));
 for(const enabled of [0,1,'true',null,undefined])assert.throws(()=>scheduleRequest(60,enabled));
});
test('interval labels distinguish minutes, hours, day and week',()=>{
 assert.equal(intervalLabel(15),'15 minutes');
 assert.equal(intervalLabel(60),'1 hour');
 assert.equal(intervalLabel(360),'6 hours');
 assert.equal(intervalLabel(1440),'1 day');
 assert.equal(intervalLabel(10080),'1 week');
});
