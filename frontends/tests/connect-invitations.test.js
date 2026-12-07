import test from 'node:test';
import assert from 'node:assert/strict';
import {invitationAcceptance,invitationRevokePath,invitationError} from '../shop/connect-invitation-model.js';
const org='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad',id='8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10',token='a'.repeat(64);
test('secret stays in request body, never URL',()=>{const result=invitationAcceptance(org,token);assert.equal(result.path.includes(token),false);assert.deepEqual(result.body,{token});assert.equal(result.organization,org)});
test('rejects malformed org and invitation token',()=>{assert.throws(()=>invitationAcceptance('../other',token));assert.throws(()=>invitationAcceptance(org,'bad'))});
test('revocation paths require UUIDs',()=>{assert.ok(invitationRevokePath(org,id).endsWith(id+'/revoke'));assert.throws(()=>invitationRevokePath(org,'../other'))});
test('disabled and forbidden responses are safe',()=>{assert.match(invitationError(404),/not available/);assert.match(invitationError(403),/unavailable/);assert.match(invitationError(429),/Too many/)});
