import test from 'node:test';
import assert from 'node:assert/strict';
import {remainingTime,flashLabel} from '../shop/sale-countdown-model.js';
test('UTC deadline, no negative countdown',()=>{
 const end='2026-12-06T01:00:00Z',now=Date.parse(end);
 assert.equal(remainingTime(end,now).seconds,0);
 assert.equal(remainingTime(end,now+1000).seconds,0);
 assert.equal(flashLabel(remainingTime(end,now-3661000)),'01:01:01');
 assert.equal(remainingTime('bad',now),null);
 assert.equal(remainingTime(null,now),null);
 assert.equal(remainingTime(end,now-1).seconds,1);
});
