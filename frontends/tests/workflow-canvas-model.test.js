import test from 'node:test';
import assert from 'node:assert/strict';
import {linearEdges,orderedNodes,canConnect,canvasPosition} from '../admin/workflow-canvas-model.js';
const nodes=[{id:'a',type:'newsletter_confirmed'},{id:'b',type:'wait'},{id:'c',type:'send_email'}];
test('linear workflow order',()=>assert.deepEqual(orderedNodes(nodes,linearEdges(nodes)),nodes));
test('disconnected workflow rejected',()=>assert.equal(orderedNodes(nodes,[{source:'a',target:'b'}]),null));
test('connection rejects trigger target and occupied ports',()=>{assert.equal(canConnect(nodes,[],'c','a'),false);assert.equal(canConnect(nodes,[{source:'a',target:'b'}],'a','c'),false);assert.equal(canConnect(nodes,[{source:'a',target:'b'}],'b','c'),true)});
test('connection rejects cycles',()=>assert.equal(canConnect(nodes,[{source:'b',target:'c'}],'c','b'),false));
test('positions bounded and rounded',()=>assert.deepEqual(canvasPosition({x:10001,y:-2.7},0),{x:10000,y:-3}));
