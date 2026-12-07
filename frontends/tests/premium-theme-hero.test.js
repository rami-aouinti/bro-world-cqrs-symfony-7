import test from 'node:test';
import assert from 'node:assert/strict';
import {resolveHero,heroImage} from '../shop/themes/hero-model.js';
test('fallback and wrap',()=>{assert.equal(resolveHero(null).target,'/catalog');assert.equal(resolveHero([null,{title:'A'},{title:'B'}],-1).slide.title,'B');assert.equal(resolveHero([{target:'/catalog?q=x'}]).target,'/catalog?q=x')});
test('unsafe destinations and images rejected',()=>{assert.equal(resolveHero([{target:'//evil.example'}]).target,'/catalog');assert.equal(heroImage('javascript:alert(1)'),null);assert.equal(heroImage('https://cdn.dummyjson.com/a.png'),'https://cdn.dummyjson.com/a.png')});
