import test from 'node:test';
import assert from 'node:assert/strict';
import {sharedMediaPath} from '../admin/catalog-shared-media.js';
test('only canonical CMS original paths are accepted',()=>{
 const path='/api/blog/public/media/12345678-1234-1234-1234-123456789abc';
 assert.equal(sharedMediaPath(path),path);
 for(const value of [null,'https://evil.example/a','//evil.example/a',path+'?q=x',path+'/thumbnail/320'])assert.throws(()=>sharedMediaPath(value));
});
