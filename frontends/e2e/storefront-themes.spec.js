import {test,expect} from '@playwright/test';
const themes=[['marketplace','.bw-premium-market'],['luxury','.bw-premium-luxury'],['next','.bw-premium-next']];
for(const [theme,hero] of themes){
 test(theme+' renders its own hero and catalog without horizontal overflow',async({page})=>{
  await page.route('**/api/homepage/public',r=>r.fulfill({json:{slides:[{title:'Theme test',subtitle:'Preview',target:'/catalog'}],products:[],sections:[]}}));
  await page.route('**/api/catalog/public/products?**',r=>r.fulfill({json:{items:[],total:0,page:1,limit:20,facets:{}}}));
  await page.route('**/api/catalog/public/categories',r=>r.fulfill({json:{items:[]}}));
  await page.route('**/api/catalog/public/brands',r=>r.fulfill({json:{items:[]}}));
  await page.goto('/?themePreview='+theme);
  await expect(page.locator('.shop-shell')).toHaveAttribute('data-storefront-theme',theme);
  await expect(page.locator(hero)).toBeVisible();
  for(const width of [1440,390]){
   await page.setViewportSize({width,height:900});
   await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1)).toBe(true);
  }
  await page.goto('/catalog?themePreview='+theme);
  await expect(page.locator('.shop-shell')).toHaveAttribute('data-storefront-theme',theme);
  await expect(page.locator('.bw-footer')).toHaveCount(0);
 });
}
