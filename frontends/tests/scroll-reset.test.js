import test from 'node:test';
import assert from 'node:assert/strict';
import {resetPageScroll} from '../shared/scroll-reset.js';

test('resets viewport and marked page containers instantly',()=>{
  const calls=[];
  const target=name=>({scrollTo:options=>calls.push([name,options])});
  resetPageScroll(target('window'),{querySelectorAll:selector=>{
    assert.equal(selector,'[data-scroll-container]');
    return [target('content')];
  }});
  assert.deepEqual(calls,['window','content'].map(name=>[name,{top:0,left:0,behavior:'instant'}]));
});
