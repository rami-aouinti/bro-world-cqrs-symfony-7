import {test} from 'node:test';import assert from 'node:assert/strict';import {formatDate,isTechnical,formatMinor} from '../admin/business-display.js';
test('date only remains UTC calendar day',()=>assert.equal(formatDate('2026-12-04','en',false),'Dec 4, 2026'));
test('invalid dates and technical identifiers',()=>{assert.equal(formatDate('bad'),'—');assert.equal(isTechnical('12345678-1234-1234-1234-123456789abc'),true);assert.equal(isTechnical('Product name'),false)});
test('minor money formatting',()=>assert.equal(formatMinor(1234,'EUR','en-IE'),'€12.34'));
