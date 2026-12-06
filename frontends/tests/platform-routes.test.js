import test from 'node:test';
import assert from 'node:assert/strict';
import {defineRoutes} from '../shared/platform/routes.js';
const render = () => null;
test('preserves order and freezes route definitions', () => {
  const routes = defineRoutes([{path:'/',render},{path:'/products/:id',render},{path:'*',render}]);
  assert.deepEqual(routes.map(r=>r.path),['/','/products/:id','*']);
  assert.ok(Object.isFrozen(routes));
  assert.ok(Object.isFrozen(routes[0]));
  assert.equal(routes[0].render,render);
});
test('rejects duplicate and malformed routes', () => {
  assert.throws(()=>defineRoutes([{path:'/',render},{path:'/',render}]),/Duplicate/);
  assert.throws(()=>defineRoutes([{path:'relative',render}]),TypeError);
  assert.throws(()=>defineRoutes([{path:'/missing'}]),TypeError);
});
