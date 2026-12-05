import test from 'node:test';
import assert from 'node:assert/strict';
import {campaignDays} from '../admin/campaign-calendar-model.js';
test('exclusive end and overlapping days',()=>{
 const rows=[{id:'a',status:'active',starts_at:'2026-12-01T12:00:00Z',ends_at:'2026-12-03T00:00:00Z'},{id:'b',status:'active',starts_at:'2026-12-02T00:00:00Z',ends_at:'2026-12-04T00:00:00Z'}];
 const days=campaignDays(rows,'2026-12');
 assert.equal(days.length,31);assert.equal(days[0].items.length,1);assert.equal(days[1].overlap,true);assert.equal(days[2].items.length,1);assert.equal(days[3].items.length,0);
});
