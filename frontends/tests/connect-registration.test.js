import test from 'node:test';
import assert from 'node:assert/strict';
import {registrationPayload,registrationError} from '../shop/connect-registration-model.js';
test('registration sends only commercial fields',()=>assert.deepEqual(registrationPayload(' Demo ','demo-company','starter'),{name:'Demo',slug:'demo-company',plan:'starter'}));
test('invalid slug and plan fail closed',()=>{assert.throws(()=>registrationPayload('Demo','-demo','starter'));assert.throws(()=>registrationPayload('Demo','demo','free'))});
test('UTF-8 length matches backend constraint',()=>assert.throws(()=>registrationPayload('é'.repeat(81),'demo','starter')));
test('disabled registration is explained',()=>assert.equal(registrationError(404),'Registration is not enabled.'));
