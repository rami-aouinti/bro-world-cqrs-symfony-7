import React, {createContext, useContext} from 'react';
import {DEFAULT_THEME} from './registry.js';
import {resolveSlot} from './slots.js';
import {MarketplaceHero,LuxuryHero,NextHero} from './PremiumHeroes.jsx';

// Register presentation components here, never data providers or business logic.
const overrides = Object.freeze({
  marketplace: Object.freeze({hero:MarketplaceHero}),
  luxury: Object.freeze({hero:LuxuryHero}),
  next: Object.freeze({hero:NextHero}),
});
const ThemeContext = createContext(DEFAULT_THEME);
export function StorefrontThemeProvider({theme, children}) {
  return <ThemeContext.Provider value={theme}>{children}</ThemeContext.Provider>;
}
export function useStorefrontTheme() {
  return useContext(ThemeContext);
}
export function ThemeSlot({name, fallback, ...props}) {
  const theme = useStorefrontTheme();
  const Component = resolveSlot(overrides, theme, name, fallback);
  return <Component {...props}/>;
}
