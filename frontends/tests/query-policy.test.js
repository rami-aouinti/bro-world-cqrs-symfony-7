import test from 'node:test';
import assert from 'node:assert/strict';
import {resourceGroup,nextPagePath} from '../shared/query-policy.js';
test('resource groups isolate services',()=>{
 assert.equal(resourceGroup('/api/orders/admin?page=2'),'orders');
 assert.equal(resourceGroup('/api/catalog/products/search?q=book'),'catalog');
 assert.equal(resourceGroup('/api/users/admin/profiles'),'users');
 assert.equal(resourceGroup(null),'unknown');
 assert.equal(resourceGroup('/health'),'other');
});
test('prefetch preserves filters and advances only one page',()=>{
 const next=nextPagePath('/api/catalog/products/search?q=book&currency=EUR&page=2&limit=25',{items:[{}],page:2,limit:25,total:90});
 const p=new URL(next,'https://example.test');
 assert.equal(p.searchParams.get('page'),'3');
 assert.equal(p.searchParams.get('q'),'book');
 assert.equal(p.searchParams.get('currency'),'EUR');
});
test('prefetch refuses last pages, invalid bounds and sensitive endpoints',()=>{
 const page={items:[],page:2,limit:25,total:50};
 assert.equal(nextPagePath('/api/catalog/products?page=2',page),null);
 assert.equal(nextPagePath('/api/catalog/products?page=400',{...page,page:400,total:50000}),null);
 assert.equal(nextPagePath('/api/catalog/products?cursor=abc',{...page,total:500}),null);
 assert.equal(nextPagePath('/api/orders/admin?page=2',{...page,total:500}),null);
 assert.equal(nextPagePath('/api/catalog/products?page=2',{...page,limit:0,total:500}),null);
});
