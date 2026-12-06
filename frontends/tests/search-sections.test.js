import test from 'node:test';
import assert from 'node:assert/strict';
import {normalizeSearch,normalizeSearchHistory,rememberSearch} from '../shop/search-model.js';
import {createSectionRegistry,resolveSections} from '../shop/home/section-registry.js';
test('search history is normalized, deduplicated and bounded',()=>{
 assert.equal(normalizeSearch('  smart   watch '),'smart watch');
 assert.equal(normalizeSearch(1),'');
 assert.equal(normalizeSearch('x'.repeat(200)).length,100);
 assert.deepEqual(normalizeSearchHistory([' a ','Phone','phone','Laptop',null]),['Phone','Laptop']);
 assert.deepEqual(rememberSearch(['Phone','Laptop'],' phone '),['phone','Laptop']);
 assert.equal(normalizeSearchHistory(Array.from({length:10},(_,i)=>'term '+i)).length,6);
});
test('CMS sections preserve configured order and reject unknown or duplicate IDs',()=>{
 const registry=createSectionRegistry({featured:()=>1,recent:()=>2,campaigns:()=>3});
 assert.deepEqual(resolveSections(registry,['recent','unknown','featured','recent']).map(x=>x.render()),[2,1]);
 assert.deepEqual(resolveSections(registry,[]),[]);
 assert.deepEqual(resolveSections(registry,null).map(x=>x.id),['featured','recent','campaigns']);
});
