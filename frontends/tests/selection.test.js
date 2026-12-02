import {test} from 'node:test';
import assert from 'node:assert/strict';
import {cleanIds,toggleId} from '../shop/selection-model.js';
const a='11111111-1111-1111-1111-111111111111',b='22222222-2222-2222-2222-222222222222';
test('storage validates and deduplicates ids',()=>assert.deepEqual(cleanIds([a,a,'bad',b],2),[a,b]));
test('limit and remove',()=>{assert.deepEqual(toggleId([a],b,1),[a]);assert.deepEqual(toggleId([a],a,1),[]);assert.deepEqual(toggleId([],b,1),[b])});
