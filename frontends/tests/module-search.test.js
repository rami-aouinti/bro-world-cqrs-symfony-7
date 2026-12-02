import {test} from 'node:test';
import assert from 'node:assert/strict';
import {matchModules,normalizeSearch} from '../shared/module-search.js';
const groups=[['Catalogue',[['/categories','Catégories','≡'],['/products','Produits','▦']]],['Commerce',[['/payments','Paiements','€']]]];
test('accent and case insensitive',()=>{assert.equal(normalizeSearch('  CATÉGORIES  '),'categories');assert.equal(matchModules(groups,'categories')[0].path,'/categories')});
test('matches group and label',()=>assert.deepEqual(matchModules(groups,'commerce paiements').map(x=>x.path),['/payments']));
test('empty query returns all; unknown returns none',()=>{assert.equal(matchModules(groups,'').length,3);assert.equal(matchModules(groups,'missing').length,0)});
