# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: locale.spec.js >> shop language fr
- Location: e2e/locale.spec.js:3:47

# Error details

```
Error: page.goto: net::ERR_CONNECTION_REFUSED at http://host.docker.internal/
Call log:
  - navigating to "http://host.docker.internal/", waiting until "load"

```

# Test source

```ts
  1  | import {test,expect} from '@playwright/test';
  2  | const locales=[['en','English','ltr','Search'],['fr','Français','ltr','Rechercher'],['de','Deutsch','ltr','Suchen'],['ar','العربية','rtl','بحث']];
  3  | for(const [locale,name,dir,search] of locales)test('shop language '+locale,async({page})=>{
> 4  |  await page.goto('/');await page.locator('.bw-language-trigger').click();await page.locator('.bw-language-options button[lang="'+locale+'"]').click();
     |             ^ Error: page.goto: net::ERR_CONNECTION_REFUSED at http://host.docker.internal/
  5  |  await expect(page.locator('html')).toHaveAttribute('lang',locale);await expect(page.locator('html')).toHaveAttribute('dir',dir);
  6  |  await expect(page.locator('.bw-language-trigger')).toHaveAttribute('aria-label',new RegExp(name));await expect(page.locator('.search-autocomplete input')).toHaveAttribute('placeholder',search+'…');
  7  |  for(const route of ['/favorites','/compare','/recent','/cart']){await page.goto(route);await expect(page.locator('html')).toHaveAttribute('lang',locale);await expect(page.locator('main h1, main h2').first()).toBeVisible();await expect(page.locator('main')).not.toContainText('Cette page est indisponible')}
  8  |  await page.reload();await expect(page.locator('html')).toHaveAttribute('lang',locale);
  9  | });
  10 | 
```