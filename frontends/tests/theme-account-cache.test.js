import test from 'node:test';
import assert from 'node:assert/strict';
import {normalizeAppearance,resolveAppearance,normalizePalette,readableInk} from '../shared/theme-model.js';
import {activeAccountTab,accountReturnPath,filterInvoices} from '../shop/account-model.js';
import {publicCatalogCache} from '../shared/query-policy.js';
test('appearance modes and contrast',()=>{
 assert.equal(normalizeAppearance(null),'system');
 assert.equal(resolveAppearance('system',true),'dark');
 assert.equal(resolveAppearance('light',true),'light');
 assert.equal(readableInk('#ffffff'),'#000000');
 assert.equal(readableInk('#000000'),'#ffffff');
 assert.deepEqual(normalizePalette({theme:'midnight',themes:{midnight:{accent:'bad'}}}),{primary:'#152235',secondary:'#344457',accent:'#3156d3'});
});
test('account navigation and invoice filters',()=>{
 assert.equal(activeAccountTab('unknown'),'information');
 assert.equal(accountReturnPath('//example.com'),null);
 assert.equal(accountReturnPath('/checkout'),'/checkout');
 const rows=[{number:'INV-1',documentReady:true},{number:'INV-2',documentReady:false}];
 assert.deepEqual(filterInvoices(rows,'inv-','ready'),[rows[0]]);
 assert.deepEqual(filterInvoices(rows,'2','pending'),[rows[1]]);
});
test('public cache is restricted to public catalog endpoints',()=>{
 assert.equal(publicCatalogCache('/api/catalog/public/categories').staleTime,120000);
 assert.equal(publicCatalogCache('/api/catalog/public/products/abc').staleTime,15000);
 for(const path of ['/api/catalog/products/abc','/api/users/me','/api/catalog/public/products/batch','/api/orders/quote'])assert.equal(publicCatalogCache(path),null);
});
