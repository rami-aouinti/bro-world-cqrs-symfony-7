import test from 'node:test';
import assert from 'node:assert/strict';
import {canManageMember,memberMutation,memberPath} from '../shop/connect-members-model.js';
const id='f8ad5eba-96bf-4f89-9d65-fb48b2f457ad';
test('member management requires explicit flag and valid editable membership',()=>{
 assert.equal(canManageMember({id,role:'admin'},true),true);
 assert.equal(canManageMember({id,role:'owner'},true),false);
 assert.equal(canManageMember({id,role:'member'},false),false);
 assert.equal(canManageMember({id:'invalid',role:'member'},true),false);
});
test('role mutation excludes ownership transfer',()=>{
 assert.deepEqual(memberMutation('role','viewer'),{method:'PATCH',body:{role:'viewer'}});
 assert.throws(()=>memberMutation('role','owner'));
});
test('removal sends DELETE without identity fields',()=>assert.deepEqual(memberMutation('remove'),{method:'DELETE'}));
test('member path rejects untrusted references',()=>{
 assert.ok(memberPath(id,id).endsWith('/members/'+id));
 assert.throws(()=>memberPath(id,'../admin'));
});
