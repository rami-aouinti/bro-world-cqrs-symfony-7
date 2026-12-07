import test from 'node:test';
import assert from 'node:assert/strict';
import {resolveSlot, storefrontThemeForPath, THEME_SLOTS} from '../shop/themes/slots.js';
const fallback=()=>null, base=()=>null, custom=()=>null;
test('all slots support default and per-theme overrides',()=>{
 for(const slot of THEME_SLOTS){
  assert.equal(resolveSlot({},'next',slot,fallback),fallback);
  assert.equal(resolveSlot({marketplace:{[slot]:base}},'luxury',slot,fallback),base);
  assert.equal(resolveSlot({marketplace:{[slot]:base},next:{[slot]:custom}},'next',slot,fallback),custom);
 }
});
test('unknown themes and slots are handled defensively',()=>{
 assert.equal(resolveSlot({marketplace:{header:base}},'constructor','header',fallback),base);
 assert.throws(()=>resolveSlot({},'next','constructor',fallback));
});
test('Connect is isolated from storefront variants',()=>{
 assert.equal(storefrontThemeForPath('/connect','luxury'),'marketplace');
 assert.equal(storefrontThemeForPath('/connect/demo','next'),'marketplace');
 assert.equal(storefrontThemeForPath('/catalog','next'),'next');
 assert.equal(storefrontThemeForPath('/cart','invalid'),'marketplace');
});
