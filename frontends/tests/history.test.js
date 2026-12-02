import {test} from 'node:test';
import assert from 'node:assert/strict';
import {recordView,HISTORY_LIMIT} from '../shop/history-model.js';
const ids=Array.from({length:13},(_,i)=>'00000000-0000-0000-0000-'+String(i).padStart(12,'0'));
test('most recent first and unique',()=>assert.deepEqual(recordView(ids.slice(0,3),ids[2]),[ids[2],ids[0],ids[1]]));
test('bounded history',()=>assert.equal(recordView(ids.slice(0,12),ids[12]).length,HISTORY_LIMIT));
test('invalid id ignored',()=>assert.deepEqual(recordView(ids.slice(0,1),'invalid'),ids.slice(0,1)));
