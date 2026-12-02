import {test} from 'node:test';import assert from 'node:assert/strict';import {ratingValue,ratingDistribution,reviewDate} from '../shop/review-model.js';
test('ratings are bounded',()=>{assert.equal(ratingValue(7),5);assert.equal(ratingValue(-1),0);assert.equal(ratingValue('bad'),0)});
test('distribution never extrapolates paginated reviews',()=>{assert.equal(ratingDistribution({total:21,items:[{rating:5}]}),null);assert.deepEqual(ratingDistribution({total:1,items:[{rating:5}]}),[0,0,0,0,1]);assert.deepEqual(ratingDistribution({total:3,distribution:{4:1,5:2}}),[0,0,0,1,2])});
test('UTC dates remain valid',()=>{assert.equal(reviewDate('2026-12-02 12:00:00.123456').toISOString(),'2026-12-02T12:00:00.123Z');assert.equal(reviewDate('bad'),null)});
