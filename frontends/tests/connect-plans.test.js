import test from 'node:test';
import assert from 'node:assert/strict';
import {connectPlans,connectPrice} from '../shop/connect-plans.js';
test('commercial preview matches initial backend plan catalog',()=>{assert.deepEqual(connectPlans.map(p=>[p.id,p.monthlyCents,p.connections,p.products]),[['starter',4900,1,1000],['professional',14900,5,20000],['enterprise',49900,25,100000]])});
test('price formatting uses EUR cents',()=>{assert.equal(connectPrice(14900,'en-IE'),'€149')});
