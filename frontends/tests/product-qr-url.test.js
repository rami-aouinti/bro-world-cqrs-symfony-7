import {test} from 'node:test';
import assert from 'node:assert/strict';
import {productQrUrl} from '../shop/product-qr-url.js';
const origin='https://shop.example.com';
test('uses canonical storefront path without tracking or fragments',()=>{
 assert.equal(productQrUrl({id:'123',canonical_path:'/products/example-123?utm_source=x#review'},origin),origin+'/products/example-123');
});
test('falls back to product ID and rejects external URLs',()=>{
 for(const canonical_path of [undefined,'https://evil.example/products/123','//evil.example/products/123','/products/../admin']){
  assert.equal(productQrUrl({id:'123',canonical_path},origin),origin+'/products/123');
 }
});
