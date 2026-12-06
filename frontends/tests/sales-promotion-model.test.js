import test from 'node:test';
import assert from 'node:assert/strict';
import {promotionStatus,monthDays,promotionsOnDay} from '../admin/sales-promotion-model.js';
const p={active:1,starts_at:'2026-12-10 00:00:00',ends_at:'2026-12-12 00:00:00'};
test('promotion interval is start inclusive and end exclusive',()=>{
 assert.equal(promotionStatus(p,Date.parse('2026-12-09T23:59:59Z')),'scheduled');
 assert.equal(promotionStatus(p,Date.parse('2026-12-10T00:00:00Z')),'active');
 assert.equal(promotionStatus(p,Date.parse('2026-12-12T00:00:00Z')),'expired');
 assert.equal(promotionStatus({...p,active:0}),'disabled');
});
test('calendar respects UTC and exclusive end',()=>{
 assert.equal(monthDays('2026-12').days.length,31);
 assert.equal(monthDays('2028-02').days.length,29);
 assert.equal(promotionsOnDay([p],'2026-12-10').length,1);
 assert.equal(promotionsOnDay([p],'2026-12-12').length,0);
});
