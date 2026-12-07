import test from 'node:test';
import assert from 'node:assert/strict';
import {syncActionPath,canSyncAction,syncStatus,syncActive} from '../shop/connect-sync-model.js';
const org='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
const draft='f8ad5eba-96bf-4f89-9d65-fb48b2f457ae';
const job='f8ad5eba-96bf-4f89-9d65-fb48b2f457af';
test('job action paths validate every identifier and action',()=>{
 for(const action of ['retry','cancel'])assert.equal(syncActionPath(org,draft,job,action),'/api/integration/saas/customer/organizations/'+org+'/connector-drafts/'+draft+'/sync-jobs/'+job+'/'+action);
 for(const invalid of [null,undefined,'../other',''])assert.throws(()=>syncActionPath(org,draft,invalid,'retry'));
 assert.throws(()=>syncActionPath(org,draft,job,'delete'));
 assert.throws(()=>syncActionPath('../admin',draft,job,'retry'));
 assert.throws(()=>syncActionPath(org,'../admin',job,'retry'));
});
test('job action permissions depend on state and explicit feature flags',()=>{
 for(const status of ['queued','running','completed','failed','cancelled','unknown']){
  assert.equal(canSyncAction({status},'cancel',{cancel_enabled:true}),['queued','running'].includes(status));
  assert.equal(canSyncAction({status},'retry',{start_enabled:true}),['failed','cancelled'].includes(status));
  assert.equal(canSyncAction({status},'cancel',{}),false);
  assert.equal(canSyncAction({status},'retry',{start_enabled:'true'}),false);
 }
 assert.equal(canSyncAction(null,'retry',{start_enabled:true}),false);
});
test('cancelled jobs are terminal and visibly labelled',()=>{
 assert.equal(syncStatus('cancelled').label,'Cancelled');
 assert.equal(syncActive('cancelled'),false);
});
