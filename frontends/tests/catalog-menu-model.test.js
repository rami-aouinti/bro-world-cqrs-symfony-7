import {test} from 'node:test';
import assert from 'node:assert/strict';
import {categoryTree,categoryHref} from '../shop/catalog-menu-model.js';
const item=(id,parent_id=null)=>({id,parent_id,slug:id,name:id});
test('groups nested categories regardless of input order',()=>{
 const tree=categoryTree([item('child','root'),item('leaf','child'),item('root')]);
 assert.equal(tree.length,1);assert.equal(tree[0].children[0].children[0].id,'leaf');
});
test('keeps orphaned and cyclic categories accessible',()=>{
 assert.deepEqual(categoryTree([item('orphan','missing'),item('a','b'),item('b','a')]).map(x=>x.id),['orphan','a','b']);
});
test('encodes category filters and resets other filters',()=>{
 assert.equal(categoryHref('home & living'),'/catalog?category=home+%26+living');assert.equal(categoryHref(''),'/catalog');
});
