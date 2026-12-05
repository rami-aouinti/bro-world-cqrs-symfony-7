import test from 'node:test';
import assert from 'node:assert/strict';
import {sectionMarkup,columnCount,normalizeSectionLayout} from '../shared/cms-section.js';
test('valid section layouts have correct column counts',()=>{assert.equal(columnCount('equal-3'),3);assert.equal(columnCount('wide-left'),2);assert.equal(normalizeSectionLayout('invalid'),null);assert.equal(columnCount('invalid'),0)});
test('section serializes columns without changing their fragments',()=>{assert.equal(sectionMarkup('equal-2',['<p>A</p>','<p>B</p>']),'<div data-bw-section="equal-2"><div data-bw-column="1"><p>A</p></div><div data-bw-column="1"><p>B</p></div></div>');assert.throws(()=>sectionMarkup('equal-3',['a','b']));assert.throws(()=>sectionMarkup('invalid',[]))});
