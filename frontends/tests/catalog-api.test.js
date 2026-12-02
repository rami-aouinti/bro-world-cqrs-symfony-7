import {test} from 'node:test';
import assert from 'node:assert/strict';
import {catalogPaths} from '../shared/catalog-api.js';

test('catalog pagination preserves filters and overrides limit without mutation',()=>{
 const input=new URLSearchParams({q:'phone & tablet',category:'electronics',page:'2',limit:'99'});
 const path=catalogPaths.products(input);
 const query=new URLSearchParams(path.split('?')[1]);
 assert.equal(query.get('q'),'phone & tablet');
 assert.equal(query.get('category'),'electronics');
 assert.equal(query.get('page'),'2');
 assert.equal(query.get('limit'),'20');
 assert.equal(input.get('limit'),'99');
});
test('product id is encoded as one path segment',()=>{
 assert.equal(catalogPaths.product('a/b?c'),'/api/catalog/public/products/a%2Fb%3Fc');
});
test('suggestion query is trimmed and encoded',()=>{
 assert.equal(catalogPaths.suggestions('  a & b  '),'/api/catalog/public/suggestions?q=a+%26+b');
});
test('taxonomy endpoints remain stable',()=>{
 assert.equal(catalogPaths.brands(),'/api/catalog/public/brands');
 assert.equal(catalogPaths.categories(),'/api/catalog/public/categories');
});
