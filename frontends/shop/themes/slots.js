import {DEFAULT_THEME, isTheme} from './registry.js';

export const THEME_SLOTS = Object.freeze(['header','footer','home','hero','catalog','productDetails','productCard','cart','checkout','profile']);
export function resolveSlot(overrides, theme, slot, fallback) {
  if (!THEME_SLOTS.includes(slot)) throw new Error('Unknown storefront slot: '+slot);
  const id = isTheme(theme) ? theme : DEFAULT_THEME;
  return overrides[id]?.[slot] ?? overrides[DEFAULT_THEME]?.[slot] ?? fallback;
}
export function storefrontThemeForPath(path, theme) {
  return path === '/connect' || path.startsWith('/connect/') ? DEFAULT_THEME : isTheme(theme) ? theme : DEFAULT_THEME;
}
