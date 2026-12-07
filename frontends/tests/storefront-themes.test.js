import test from 'node:test';
import assert from 'node:assert/strict';
import {DEFAULT_THEME, THEMES, isTheme, resolveTheme} from '../shop/themes/registry.js';
test('registry has three unique themes and marketplace fallback', () => {
  assert.equal(new Set(THEMES.map(t => t.id)).size, 3);
  assert.equal(resolveTheme(), DEFAULT_THEME);
});
test('preview takes precedence over configured theme', () => {
  assert.equal(resolveTheme({preview:'luxury', configured:'next'}), 'luxury');
});
test('invalid input falls back safely', () => {
  for (const value of [null, undefined, {}, 'constructor', '__proto__', 'LUXURY']) {
    assert.equal(isTheme(value), false);
    assert.equal(resolveTheme({preview:value, configured:value}), DEFAULT_THEME);
    assert.equal(resolveTheme({preview:value, configured:'next'}), 'next');
  }
});
