import {test,expect} from '@playwright/test';
const locales=[['en','English','ltr','Search'],['fr','Français','ltr','Rechercher'],['de','Deutsch','ltr','Suchen'],['ar','العربية','rtl','بحث']];
for(const [locale,name,dir,search] of locales)test('shop language '+locale,async({page})=>{
 await page.goto('/');await page.locator('.bw-language-trigger').click();await page.locator('.bw-language-options button[lang="'+locale+'"]').click();
 await expect(page.locator('html')).toHaveAttribute('lang',locale);await expect(page.locator('html')).toHaveAttribute('dir',dir);
 await expect(page.locator('.bw-language-trigger')).toHaveAttribute('aria-label',new RegExp(name));await expect(page.locator('.search-autocomplete input')).toHaveAttribute('placeholder',search+'…');
 for(const route of ['/favorites','/compare','/recent','/cart'])await test.step('Render '+route,async()=>{await page.goto(route);await expect(page.locator('html')).toHaveAttribute('lang',locale);await expect(page.locator('main h1'),`Page heading for ${route}`).toBeVisible();await expect(page.locator('main .customer-cart, main .bw-selection-page, main .bw-recent-products'),`Page content for ${route}`).toBeVisible();await expect(page.locator('main')).not.toContainText('Cette page est indisponible')});
 await page.reload();await expect(page.locator('html')).toHaveAttribute('lang',locale);
});
