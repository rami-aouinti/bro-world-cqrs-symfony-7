import test from 'node:test';
import assert from 'node:assert/strict';
import {normalizeSelection,toggleConnector,createDemoWorkspace,validDemoName} from '../shop/connect-workspace-model.js';
test('starter cannot exceed one connector',()=>assert.deepEqual(toggleConnector(['Shopware'],'Odoo','starter'),['Shopware']));
test('downgrade trims selections and removes duplicates',()=>assert.deepEqual(normalizeSelection(['Shopware','Shopware','unknown','Akeneo'],'starter'),['Shopware']));
test('selected connector can be removed',()=>assert.deepEqual(toggleConnector(['Odoo'],'Odoo','starter'),[]));
test('invalid plans and names are rejected',()=>{assert.equal(validDemoName(' '),false);assert.throws(()=>createDemoWorkspace('Demo','unknown',[]))});
test('workspace contains only demo configuration',()=>assert.deepEqual(createDemoWorkspace(' Demo ','professional',['Odoo']),{name:'Demo',planId:'professional',connectors:['Odoo']}));
