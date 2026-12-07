import test from 'node:test';
import assert from 'node:assert/strict';
import {shopwareDraftPayload,draftCreationError} from '../shop/connect-real-setup-model.js';
test('builds exact Shopware API payload without altering credentials',()=>assert.deepEqual(shopwareDraftPayload(' Demo ','https://example.com/','id','secret '),{connector:'shopware',name:'Demo',endpoint:'https://example.com',credentials:{client_id:'id',client_secret:'secret '}}));
test('rejects invalid endpoints and missing credentials',()=>{assert.throws(()=>shopwareDraftPayload('Demo','http://example.com','id','secret'));assert.throws(()=>shopwareDraftPayload('Demo','https://example.com','id',' '));assert.throws(()=>shopwareDraftPayload('Demo','https://example.com','id','é'.repeat(2049)))});
test('unknown outcome requests refresh rather than automatic retry',()=>assert.match(draftCreationError(503),/Refresh/));
test('quota and permission errors are explicit',()=>{assert.match(draftCreationError(409),/quota/);assert.match(draftCreationError(403),/permission/)});
