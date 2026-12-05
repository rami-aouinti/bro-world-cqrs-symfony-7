import test from 'node:test';
import assert from 'node:assert/strict';
import {newsletterMediaUrl} from '../admin/shared-media-model.js';
const path='/api/blog/public/media/12345678-1234-1234-1234-123456789abc';
test('newsletter uses absolute HTTPS original URL',()=>assert.equal(newsletterMediaUrl({url:path},'https://shop.example'), 'https://shop.example'+path));
test('rejects external, invalid and insecure URLs',()=>{
 for(const url of ['//evil.example/a','https://evil.example/a',path+'/thumbnail/320','/api/blog/public/media/invalid'])assert.throws(()=>newsletterMediaUrl({url},'https://shop.example'));
 assert.throws(()=>newsletterMediaUrl({url:path},'http://localhost:5173'));
});
