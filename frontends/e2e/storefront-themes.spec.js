import {test,expect} from '@playwright/test';
const themes=[['marketplace','.bw-premium-market'],['luxury','.lx-editorial-hero'],['next','.bw-premium-next']];
for(const [theme,hero] of themes){
 test(theme+' renders its own hero and catalog without horizontal overflow',async({page})=>{
  await page.route('**/api/homepage/public',r=>r.fulfill({json:{slides:[{title:'Theme test',subtitle:'Preview',target:'/catalog'}],products:[],sections:[]}}));
  await page.route('**/api/catalog/public/products?**',r=>r.fulfill({json:{items:[],total:0,page:1,limit:20,facets:{}}}));
  await page.route('**/api/catalog/public/categories',r=>r.fulfill({json:{items:[]}}));
  await page.route('**/api/catalog/public/brands',r=>r.fulfill({json:{items:[]}}));
  await page.goto('/?themePreview='+theme);
  await expect(page.locator('.shop-shell')).toHaveAttribute('data-storefront-theme',theme);
  await expect(page.locator(hero)).toBeVisible();
  for(const width of [1440,1024,768,390,320]){
   await page.setViewportSize({width,height:900});
   await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1)).toBe(true);
  }
  await page.locator(hero).getByRole('link').first().click();
  await expect(page).toHaveURL(/\/catalog(?:\?|$)/);
  await expect(page.locator('.shop-shell')).toHaveAttribute('data-storefront-theme',theme);
  await expect(page.locator('.bw-footer,.lx-footer')).toHaveCount(0);
  if(theme==='luxury'){
   await expect(page.locator('.lx-header')).toBeVisible();
   await expect(page.locator('.lx-catalog')).toBeVisible();
   await page.locator('.lx-filter-trigger').click();
   await expect(page.locator('.store-drawer')).toBeVisible();
   await page.keyboard.press('Escape');
   await expect(page.locator('.store-drawer')).not.toBeVisible();
   await expect(page.locator('.lx-filter-trigger')).toBeFocused();
  }
  await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1)).toBe(true);
 });
}
