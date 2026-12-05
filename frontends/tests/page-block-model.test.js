import test from 'node:test';
import assert from 'node:assert/strict';
import {moveBlock,duplicateBlock,removeBlock} from '../admin/page-block-model.js';
const blocks=['<h2>A</h2>','<div data-bw-products="x">Products</div>','<img src="/a" alt="A">'];
test('reorder preserves original fragments and does not mutate',()=>{assert.deepEqual(moveBlock(blocks,0,2),[blocks[1],blocks[2],blocks[0]]);assert.equal(blocks.length,3);assert.equal(moveBlock(blocks,0,-1),blocks)});
test('duplicate and remove',()=>{assert.deepEqual(duplicateBlock(blocks,1),[blocks[0],blocks[1],blocks[1],blocks[2]]);assert.deepEqual(removeBlock(blocks,1),[blocks[0],blocks[2]]);assert.equal(removeBlock(blocks,99),blocks)});
