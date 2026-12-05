import test from 'node:test';
import assert from 'node:assert/strict';
import {moveIndex,moveTabIndex} from '../shared/components/keyboard-navigation.js';
test('list navigation wraps and handles empty results',()=>{
 assert.equal(moveIndex(2,'ArrowDown',3),0);
 assert.equal(moveIndex(0,'ArrowUp',3),2);
 assert.equal(moveIndex(0,'ArrowDown',0),-1);
 assert.equal(moveIndex(1,'Home',3),0);
 assert.equal(moveIndex(1,'End',3),2);
});
test('horizontal tabs reverse direction in RTL',()=>{
 assert.equal(moveTabIndex(0,'ArrowRight',3),1);
 assert.equal(moveTabIndex(0,'ArrowRight',3,true),2);
 assert.equal(moveTabIndex(0,'ArrowLeft',3,true),1);
});
