import test from 'node:test';
import assert from 'node:assert/strict';
import {normalizeSectionProperties,sectionPropertyAttributes} from '../shared/cms-section.js';
test('only allowlisted section options survive',()=>{assert.deepEqual(normalizeSectionProperties({gap:'large',padding:'url(evil)',background:'contrast',visibility:'mobile'}),{gap:'large',padding:'none',background:'contrast',border:'none',align:'start',visibility:'mobile'});assert.equal(sectionPropertyAttributes({align:'center'})['data-bw-align'],'center');assert.equal(normalizeSectionProperties(null).visibility,'all')});
