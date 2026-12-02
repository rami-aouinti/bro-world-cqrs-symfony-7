import {test} from 'node:test';
import assert from 'node:assert/strict';
import {normalizeCatalogParams,readFilters} from '../shop/catalog-filter-model.js';

test('price filters and price sorting require an explicit currency',()=>{
 const input=new URLSearchParams('q=phone&minCents=100&maxCents=500&sort=price_asc');
 const output=normalizeCatalogParams(input);
 assert.equal(output.toString(),'q=phone');
 assert.equal(input.get('minCents'),'100');
});

test('currency preserves price range and sorting',()=>{
 const output=normalizeCatalogParams('currency=EUR&minCents=1250&maxCents=9999&sort=price_desc');
 assert.equal(output.get('sort'),'price_desc');
 const filters=readFilters(output);
 assert.equal(filters.currency,'EUR');
 assert.equal(filters.min,'12.5');
 assert.equal(filters.max,'99.99');
});

test('default filters and taxonomy selection',()=>{
 const filters=readFilters(new URLSearchParams('category=phones&brand=example&option=red'));
 assert.equal(filters.category,'phones');
 assert.equal(filters.brand,'example');
 assert.equal(filters.option,'red');
 assert.equal(filters.sort,'relevance');
 assert.equal(filters.min,'');
});
