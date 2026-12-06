import {createContext, useContext, useEffect, useState} from 'react';
import {api} from './api';
import {defaultShopConfig} from './shop-config-defaults';
import {normalizePalette,readableInk} from './theme-model.js';

const ShopConfig = createContext(defaultShopConfig);

export function ShopConfigProvider({children}) {
  const [settings, setSettings] = useState(defaultShopConfig);
  useEffect(() => {
    let active = true;
    let pending = false;
    let lastLoaded = 0;
    async function refresh() {
      if (pending || Date.now() - lastLoaded < 30_000) return;
      pending = true;
      try {
        const {settings} = await api('/api/configuration/public/shop');
        if (active) setSettings({...defaultShopConfig, ...settings});
        lastLoaded = Date.now();
      } catch {
        // Keep the last successful configuration, or the bundled defaults on first load.
      } finally {
        pending = false;
      }
    }
    const timer = window.setInterval(() => {
      if (!document.hidden) refresh();
    }, 30_000);
    window.addEventListener('focus', refresh);
    refresh();
    return () => {
      active = false;
      window.clearInterval(timer);
      window.removeEventListener('focus', refresh);
    };
  }, []);
  useEffect(() => {
    const favicon = document.createElement('link');
    if (settings.favicon) {
      favicon.rel = 'icon';
      favicon.href = settings.favicon;
      document.head.append(favicon);
    }
    return () => favicon.remove();
  }, [settings.favicon]);
  return <ShopConfig.Provider value={settings}>{children}</ShopConfig.Provider>;
}

export function useShopConfig() {
  return useContext(ShopConfig);
}

export function themeVariables(settings) {
  const colors = normalizePalette(settings);
  return {'--shop-primary': colors.primary, '--shop-secondary': colors.secondary, '--shop-accent': colors.accent, '--shop-accent-ink':readableInk(colors.accent), '--shop-primary-ink':readableInk(colors.primary)};
}
