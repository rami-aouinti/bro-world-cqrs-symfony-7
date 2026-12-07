import test from 'node:test';
import assert from 'node:assert/strict';
import {operationsUrl,operationsPage} from '../admin/sms-operations.js';
test('validates filters and bounds pagination',()=>{
 assert.match(operationsUrl('inbox',2,'review','twilio'),/page=2&status=review&provider=twilio$/);
 assert.throws(()=>operationsUrl('inbox',1001));
 assert.throws(()=>operationsUrl('inbox',1,'delivered'));
 assert.throws(()=>operationsUrl('attempts',1,'','invalid'));
});
test('preserves exact identifiers and monetary amounts',()=>{
 const attempt={notification_id:'12345678-1234-1234-1234-123456789abc',attempt:'1',provider:'twilio',status:'unknown',reserved_micros:'9007199254740993000',recipient:'private'};
 const p=operationsPage({items:[attempt],page:1,has_more:false},'attempts',1);
 assert.equal(p.rows[0].attempt,1);assert.equal(p.rows[0].reserved_micros,attempt.reserved_micros);assert.equal('recipient' in p.rows[0],false);
});
test('rejects invalid rows and duplicate inbox identifiers',()=>{
 const item={id:'9007199254740993',provider:'vonage',state:'review',outcome:'delivered'};
 assert.equal(operationsPage({items:[item],page:1,has_more:true},'inbox',1).rows[0].id,item.id);
 assert.throws(()=>operationsPage({items:[item,item],page:1,has_more:false},'inbox',1));
 assert.throws(()=>operationsPage({items:[{...item,state:'bad'}],page:1,has_more:false},'inbox',1));
});
