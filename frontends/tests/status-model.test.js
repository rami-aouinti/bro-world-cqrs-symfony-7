import test from 'node:test';
import assert from 'node:assert/strict';
import {normalizeStatus,statusTone} from '../shared/status-model.js';
test('business statuses use consistent semantic tones',()=>{
 for(const [status,tone] of Object.entries({paid:'success',delivered:'success',recovered:'success',pending:'warning',partially_refunded:'warning',degraded:'warning',failed:'danger',declined:'danger',open:'info',in_transit:'info',archived:'neutral',unrecognized:'neutral'}))assert.equal(statusTone(status),tone,status);
});
test('normalization handles external status spelling and unsafe class characters',()=>{
 assert.equal(normalizeStatus(' IN-REVIEW '),'in_review');
 assert.equal(statusTone('Partially Refunded'),'warning');
 assert.equal(normalizeStatus(null),'unknown');
 assert.equal(normalizeStatus('<script>'),'script');
 assert.equal(statusTone('__proto__'),'neutral');
});
