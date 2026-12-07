export const DEFAULT_THEME = 'marketplace';
export const THEMES = Object.freeze([
  Object.freeze({id:'marketplace', name:'Bro Marketplace'}),
  Object.freeze({id:'luxury', name:'Bro Luxury'}),
  Object.freeze({id:'next', name:'Bro Next'}),
]);
export function isTheme(value) {
  return THEMES.some(theme => theme.id === value);
}
export function resolveTheme({preview, configured} = {}) {
  if (isTheme(preview)) return preview;
  return isTheme(configured) ? configured : DEFAULT_THEME;
}
