import test from 'node:test';
import assert from 'node:assert/strict';
import {filterConnectors,connectorCapabilities,capabilityLabel} from '../shop/connect-marketplace-model.js';
const items=[{id:'shopware',name:'Shopware 6',category:'commerce',platform_capabilities:['products.read','products.delta'],planned_capabilities:['products.read','orders.read']},{id:'odoo',name:'Odoo',category:'erp',platform_capabilities:['products.read']}];
test('filters by category and case insensitive search',()=>{assert.deepEqual(filterConnectors(items,'commerce',' SHOPWARE ').map(x=>x.id),['shopware']);assert.equal(filterConnectors(items,'erp','shopware').length,0)});
test('search includes adapter capabilities',()=>assert.deepEqual(filterConnectors(items,'all','products.delta').map(x=>x.id),['shopware']));
test('planned capabilities exclude implemented capabilities',()=>assert.deepEqual(connectorCapabilities(items[0]),{implemented:['products.read','products.delta'],planned:['orders.read']}));
test('missing catalog and capability fields are handled',()=>{assert.deepEqual(filterConnectors(null),[]);assert.deepEqual(connectorCapabilities({}),{implemented:[],planned:[]});assert.equal(capabilityLabel('unknown'),'unknown')});
