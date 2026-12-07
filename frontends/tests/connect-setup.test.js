import test from 'node:test';
import assert from 'node:assert/strict';
import {credentialRequirements,normalizePreviewOrigin,validatePreview} from '../shop/connect-setup-model.js';
test('valid HTTPS preview origin is normalized',()=>assert.equal(normalizePreviewOrigin('https://EXAMPLE.com/'),'https://example.com'));
test('rejects credentials paths IPs ports and private suffixes',()=>{for(const origin of ['http://example.com','https://user@example.com','https://example.com/api','https://example.com:443','https://127.0.0.1','https://foo.internal','https://example.com?q=x','https://a..com'])assert.throws(()=>normalizePreviewOrigin(origin),undefined,origin)});
test('credential metadata matches supported connector shapes',()=>{assert.deepEqual(credentialRequirements('shopware'),['Client ID','Client secret']);assert.deepEqual(credentialRequirements('odoo'),['Access token','Database name']);assert.deepEqual(credentialRequirements('unknown'),[])});
test('preview returns no credentials and rejects unknown connector',()=>{assert.deepEqual(validatePreview(' Demo ','https://example.com','shopware'),{name:'Demo',origin:'https://example.com',connector:'shopware'});assert.throws(()=>validatePreview('Demo','https://example.com','unknown'));assert.throws(()=>validatePreview(' ','https://example.com','shopware'))});
