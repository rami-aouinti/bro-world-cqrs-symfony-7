import test from 'node:test';
import assert from 'node:assert/strict';
import {nextCatalogPage,mergeCatalogPages} from './infinite-catalog-model.js';
test('loads until last page',()=>{assert.equal(nextCatalogPage({items:[{}],total:42,limit:20},2),3);assert.equal(nextCatalogPage({items:[{}],total:42,limit:20},3),undefined);assert.equal(nextCatalogPage({items:[],total:42,limit:20},2),undefined)});
test('deduplicates in stable order',()=>assert.deepEqual(mergeCatalogPages([{items:[{id:1},{id:2}]},{items:[{id:2},{id:3}]}]).map(x=>x.id),[1,2,3]));
