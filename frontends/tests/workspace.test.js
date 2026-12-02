import {test} from 'node:test';import assert from 'node:assert/strict';import {normalizeLayout,moveWidget,totalsByCurrency} from '../shared/workspace.js';import {csvCell} from '../shared/csv.js';
test('layout normalizes unknown and duplicate ids',()=>assert.deepEqual(normalizeLayout(['finance','finance','bad']),['finance','orders','payments','status','modules']));
test('move widget',()=>assert.deepEqual(moveWidget(['a','b','c'],'a','c'),['b','c','a']));
test('separate currencies',()=>assert.equal(totalsByCurrency([{currency:'EUR',captured_cents:100,refunded_cents:20},{currency:'USD',captured_cents:50,refunded_cents:0}]).length,2));
test('CSV formula injection and escaping',()=>{assert.equal(csvCell('=1+1'),"\"'=1+1\"");assert.equal(csvCell('a"b'),'"a""b"')});
