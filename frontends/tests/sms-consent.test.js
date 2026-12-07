import test from 'node:test';
import assert from 'node:assert/strict';
import {consentLookupBody,consentRevokeBody,consentSnapshot} from '../admin/sms-consent.js';
test('validates numbers, purpose and pagination',()=>{assert.deepEqual(consentLookupBody('+491234567890'),{recipient:'+491234567890',page:1});assert.throws(()=>consentLookupBody('01234'));assert.throws(()=>consentLookupBody('+491234',1001));assert.throws(()=>consentRevokeBody('+491234','invalid'));});
test('rejects missing consent and ambiguous grants',()=>{const p={consents:[{purpose:'marketing',granted:false,updated_at:null},{purpose:'transactional',granted:false,updated_at:null}],history:{items:[],page:1,has_more:false}};assert.equal(consentSnapshot(p,1).consents.length,2);assert.throws(()=>consentSnapshot({...p,consents:[p.consents[0]]},1));p.consents[0].granted=true;assert.throws(()=>consentSnapshot(p,1));});
