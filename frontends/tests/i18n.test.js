import {test} from 'node:test';import assert from 'node:assert/strict';import {readFileSync} from 'node:fs';
const load=l=>JSON.parse(readFileSync(new URL('../shared/i18n/'+l+'.json',import.meta.url)));
const en=load('en');
test('all locale catalogs contain English base keys',()=>{for(const l of ['fr','de','ar']){const d=load(l);for(const k of Object.keys(en))assert.ok(typeof d[k]==='string'&&d[k].length,l+': '+k)}});
test('interpolation variables are preserved',()=>{const vars=s=>[...new Set([...s.matchAll(/\{\{\s*(\w+)\s*\}\}/g)].map(m=>m[1]))].sort();for(const l of ['fr','de','ar']){const d=load(l);for(const [k,v] of Object.entries(en)){if(/_(zero|one|two|few|many|other)$/.test(k))continue;assert.deepEqual(vars(d[k]||''),vars(v),l+': '+k)}}});
