import test from 'node:test';
import assert from 'node:assert/strict';
import {readAuthCallback} from '../shop/auth-frame-model.js';

test('accepts a code with the current OIDC state',()=>{
 assert.deepEqual(readAuthCallback('#state=abc&code=123&session_state=x','abc'),{hash:'#state=abc&code=123&session_state=x',error:null});
});
test('accepts an OIDC error only from the current attempt',()=>{
 assert.equal(readAuthCallback('#state=abc&error=access_denied','abc').error,'access_denied');
 assert.equal(readAuthCallback('#state=old&error=access_denied','abc'),null);
});
test('rejects missing state, duplicate state/code, missing code and tokens',()=>{
 for(const hash of ['#code=123','#state=old&code=123','#state=abc&state=abc&code=123','#state=abc&code=123&code=456','#state=abc','#state=abc&code=123&access_token=x','#state=abc&error=access_denied&code=123','#state=abc&code=123&id_token=x']) assert.equal(readAuthCallback(hash,'abc'),null,hash);
});
