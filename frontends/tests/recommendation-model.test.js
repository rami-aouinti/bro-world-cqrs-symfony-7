import test from 'node:test';
import assert from 'node:assert/strict';
import {recommendationIds,orderedProducts} from '../shop/recommendation-model.js';
const a='aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa',b='bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb';
test('recommendation IDs are validated, deduplicated and excluded',()=>assert.deepEqual(recommendationIds([a,a.toUpperCase(),b,'invalid'],[b]),[a]));
test('batch hydration preserves recommendation order and skips missing entries',()=>assert.deepEqual(orderedProducts([b,a],[{id:a,name:'A',currency:'EUR'},{id:b,name:'B',currency:'EUR'}]).map(p=>p.id),[b,a]));
