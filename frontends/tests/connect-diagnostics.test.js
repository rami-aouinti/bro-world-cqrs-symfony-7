import test from 'node:test';
import assert from 'node:assert/strict';
import {draftPath,diagnosticStatus,diagnosticError,canTestDraft} from '../shop/connect-diagnostics-model.js';
const id='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
test('scopes diagnostic paths to verified UUID shapes',()=>{assert.ok(draftPath(id).endsWith('/connector-drafts'));assert.ok(draftPath(id,id,'test').endsWith('/'+id+'/test'));assert.throws(()=>draftPath(id,'../admin','test'));assert.throws(()=>draftPath(id,id,'delete'))});
test('test controls require explicit server flag and supported draft',()=>{assert.equal(canTestDraft({test_enabled:true},{id,connector:'shopware'}),true);assert.equal(canTestDraft({test_enabled:false},{id,connector:'shopware'}),false);assert.equal(canTestDraft({test_enabled:true},{id,connector:'odoo'}),false)});
test('diagnostic success distinguishes authentication from read permission',()=>{assert.equal(diagnosticStatus('authenticated').label,'OAuth authenticated');assert.equal(diagnosticStatus('product_read_allowed').label,'Product read verified');assert.equal(diagnosticStatus('product_access_denied').tone,'danger');assert.equal(diagnosticStatus('__proto__').label,'Unknown status')});
test('rate limit error does not promise automatic retry',()=>assert.match(diagnosticError(429),/Wait/));
