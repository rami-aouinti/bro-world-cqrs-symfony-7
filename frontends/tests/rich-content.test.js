import {test} from 'node:test';import assert from 'node:assert/strict';import {encodeRich,decodeRich,legacyHtml} from '../shared/rich-content.js';
test('versioned rich content roundtrip',()=>assert.equal(decodeRich(encodeRich('<p>Test</p>')),'<p>Test</p>'));
test('legacy stays plain and is escaped for editor',()=>{assert.equal(decodeRich('<script>'),null);assert.equal(legacyHtml('<script>\nhi'),'<p>&lt;script&gt;</p><p>hi</p>')});
