import test from 'node:test';
import assert from 'node:assert/strict';
import {notificationPage,notificationRows,notificationDate} from '../admin/notification-jobs.js';
test('page stays within backend limits',()=>{
 assert.equal(notificationPage(-1),1);assert.equal(notificationPage(1001),1000);assert.equal(notificationPage('oops'),1);assert.equal(notificationPage(2),2);
});
test('delivery rows validate channel and status',()=>{
 const row={id:'a',channel:'email',status:'sent'};
 assert.deepEqual(notificationRows({items:[row,null,{...row,status:'read'}]}),[row]);
 assert.throws(()=>notificationRows({}),/Unexpected API response/);
});
test('SQL UTC timestamps and missing completion',()=>{
 assert.equal(notificationDate(null,'en'),'—');assert.equal(notificationDate('bad','en'),'—');
 assert.equal(notificationDate('2026-12-03 02:00:00.123456','en'),notificationDate('2026-12-03T02:00:00.123Z','en'));
});

test('includes SMS without accepting inactive channels',()=>{const row={id:'sms-1',channel:'sms',status:'queued'};assert.deepEqual(notificationRows({items:[row,{...row,channel:'webhook'}]}),[row]);});
