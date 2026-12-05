import test from 'node:test';
import assert from 'node:assert/strict';
import {galleryStep,swipeDirection} from '../shop/gallery-model.js';
test('gallery wraps and safely handles empty images',()=>{assert.equal(galleryStep(0,-1,3),2);assert.equal(galleryStep(2,1,3),0);assert.equal(galleryStep(0,1,0),0)});
test('swipes ignore vertical scrolling and respect RTL',()=>{assert.equal(swipeDirection(-60,10),1);assert.equal(swipeDirection(-60,10,true),-1);assert.equal(swipeDirection(20,0),0);assert.equal(swipeDirection(60,70),0)});
