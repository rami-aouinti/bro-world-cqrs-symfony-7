import {test} from 'node:test';
import assert from 'node:assert/strict';
import {utcDay,monthDays,couponEvents} from '../shared/calendar.js';
test('UTC date conversion',()=>{assert.equal(utcDay('2026-12-01 23:59:00'),'2026-12-01');assert.equal(utcDay('2026-12-01T23:59:00-02:00'),'2026-12-02');assert.equal(utcDay('bad'),null)});
test('month grid starts Monday and handles year transition',()=>{const days=monthDays(2026,0);assert.equal(days.length,42);assert.equal(days[0].key,'2025-12-29');assert.equal(days.filter(d=>d.current).length,31)});
test('coupon events use real boundaries only',()=>{assert.deepEqual(couponEvents([{code:'TEST',starts_at:'2026-12-01 10:00:00',ends_at:'bad',active:1}]),[{id:'TEST:starts_at',day:'2026-12-01',title:'Début · TEST',active:true}])});
