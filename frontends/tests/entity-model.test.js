import test from 'node:test';
import assert from 'node:assert/strict';
import {entityInitials} from '../shared/components/entity-model.js';
test('entity initials handle names, whitespace and missing values',()=>{
 assert.equal(entityInitials('  Bro World Supplier  '),'BW');
 assert.equal(entityInitials('Élodie Martin'),'ÉM');
 assert.equal(entityInitials(''),'?');
 assert.equal(entityInitials(null),'?');
 assert.equal(entityInitials('Supplier'),'S');
});
