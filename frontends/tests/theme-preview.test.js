import test from 'node:test';
import assert from 'node:assert/strict';
import {previewPayload,readPreview,PREVIEW_MESSAGE} from '../shared/theme-preview.js';
import {themeTokens,tokenVariables} from '../shared/storefront-tokens.js';
test('preview only accepts the same origin and expected parent',()=>{
 const parent={},origin='https://shop.example.test',data=previewPayload('luxury',{radius:8});
 assert.equal(readPreview({origin,source:parent,data},origin,parent).tokens.radius,8);
 assert.equal(readPreview({origin:'https://other.example.test',source:parent,data},origin,parent),null);
 assert.equal(readPreview({origin,source:{},data},origin,parent),null);
 assert.equal(readPreview({origin,source:parent,data:{type:'other'}},origin,parent),null);
 assert.equal(readPreview({origin,source:parent,data:{type:PREVIEW_MESSAGE,theme:'constructor'}},origin,parent),null);
});
test('preview sanitizes tokens and ignores arbitrary fields',()=>{
 const p=previewPayload('next',{radius:-1,accent:'url(evil)',density:'invalid',typography:'invalid',css:'arbitrary'});
 assert.deepEqual(p.tokens,themeTokens('next'));
 assert.equal(tokenVariables(p.tokens)['--bw-custom-radius'],'24px');
 assert.equal(Object.hasOwn(p.tokens,'css'),false);
});
