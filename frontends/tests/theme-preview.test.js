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

test('V3 mode palettes remain independent and invalid fields never reach CSS',()=>{
 const p=previewPayload('next',{light:{accent:'#112233',background:'#ffffff',css:'arbitrary'},dark:{accent:'#aabbcc',background:'#101010',surface:'url(evil)'},elevation:'material'},'dark');
 assert.equal(p.appearance,'dark');
 assert.deepEqual(p.tokens.light,{accent:'#112233',background:'#ffffff'});
 assert.deepEqual(p.tokens.dark,{accent:'#aabbcc',background:'#101010'});
 const vars=tokenVariables(p.tokens);
 assert.equal(vars['--bw-mode-light-accent'],'#112233');
 assert.equal(vars['--bw-mode-dark-accent'],'#aabbcc');
 assert.equal(vars['--bw-mode-light-background'],'#ffffff');
 assert.equal(vars['--bw-mode-dark-background'],'#101010');
 assert.equal(vars['--bw-mode-dark-surface'],undefined);
 assert.equal(vars['--bw-mode-dark-accent-ink'],'#000000');
 assert.match(vars['--bw-custom-elevation'],/4px 6px/);
});
test('V3 legacy tokens keep their shape and preview rejects invalid appearance',()=>{
 const p=previewPayload('luxury',{radius:7},'unexpected');
 assert.equal(p.appearance,undefined);
 assert.equal(p.tokens.radius,7);
 assert.equal(p.tokens.light,undefined);
 assert.equal(p.tokens.dark,undefined);
 assert.equal(tokenVariables(p.tokens)['--bw-custom-elevation'],undefined);
 assert.equal(themeTokens('next',{elevation:'url(evil)'}).elevation,undefined);
});
