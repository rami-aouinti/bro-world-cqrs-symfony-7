import test from 'node:test';
import assert from 'node:assert/strict';
import {syncAnalyticsPath,SYNC_REPORT_PERIODS} from '../shop/connect-sync-model.js';
const org='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
const draft='f8ad5eba-96bf-4f89-9d65-fb48b2f457ae';
const base='/api/integration/saas/customer/organizations/'+org+'/connector-drafts/'+draft+'/sync-jobs/analytics';
test('report paths preserve tenant and connector scope',()=>{
 for(const days of SYNC_REPORT_PERIODS){
  assert.equal(syncAnalyticsPath(org,draft,days),base+'?days='+days);
  assert.equal(syncAnalyticsPath(org,draft,days,true),base+'.csv?days='+days);
 }
});
test('report paths reject unsupported periods and invalid identifiers',()=>{
 for(const days of [0,1,31,365,'7',null,NaN])assert.throws(()=>syncAnalyticsPath(org,draft,days));
 assert.throws(()=>syncAnalyticsPath('../admin',draft,7));
 assert.throws(()=>syncAnalyticsPath(org,'../other',7));
 assert.throws(()=>syncAnalyticsPath(org,draft,7,'true'));
});
