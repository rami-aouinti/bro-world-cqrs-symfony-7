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
  // Material tokens must be loaded in the actual storefront, not only in source files.
  const shell=page.locator('.shop-shell');
  await expect.poll(()=>shell.evaluate(el=>getComputedStyle(el).getPropertyValue('--bw-material-shadow-card').trim())).not.toBe('');
  await expect.poll(()=>shell.evaluate(el=>getComputedStyle(el).getPropertyValue('--bw-material-radius').trim())).not.toBe('');
  const header=page.locator('.'+({marketplace:'mp',luxury:'lx',next:'nx'})[theme]+'-header');
  await expect(header).toBeVisible();
  // Luxury V3 deliberately uses a flat editorial header; other themes retain elevation.
  if(theme==='luxury')await expect(header).toHaveCSS('box-shadow','none');
  else await expect.poll(()=>header.evaluate(el=>getComputedStyle(el).boxShadow)).not.toBe('none');
  const previousMode=await page.evaluate(()=>document.documentElement.getAttribute('data-theme'));
  await page.evaluate(()=>document.documentElement.setAttribute('data-theme','dark'));
  await expect.poll(()=>shell.evaluate(el=>getComputedStyle(el).getPropertyValue('--bw-material-shadow-card').trim())).toContain('25%');
  await page.evaluate(mode=>{if(mode===null)document.documentElement.removeAttribute('data-theme');else document.documentElement.setAttribute('data-theme',mode)},previousMode);

  await expect(page.locator(hero)).toBeVisible();
  for(const width of [1920,1440,1024,768,390,320]){
   await page.setViewportSize({width,height:900});
   await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1)).toBe(true);
  }
  await page.locator(hero).getByRole('link').first().click();
  await expect(page).toHaveURL(/\/catalog(?:\?|$)/);
  await expect(page.locator('.shop-shell')).toHaveAttribute('data-storefront-theme',theme);
  await expect(page.locator('.bw-footer,.lx-footer,.mp-footer,.nx-footer')).toHaveCount(0);
  if(theme==='marketplace'||theme==='next'){
   const prefix=theme==='next'?'nx':'mp';
   await expect(page.locator('.'+prefix+'-header')).toBeVisible();
   await expect(page.locator('.'+prefix+'-catalog')).toBeVisible();
   await page.locator('.'+prefix+'-mega-trigger').click();
   await expect(page.locator('.'+prefix+'-mega-panel')).toBeVisible();
   await page.keyboard.press('Escape');
   await expect(page.locator('.'+prefix+'-mega-panel')).toHaveCount(0);
   await expect(page.locator('.'+prefix+'-mega-trigger')).toBeFocused();
   await page.setViewportSize({width:1440,height:900});
   await expect(page.locator('.'+prefix+'-catalog .catalog-sidebar')).toBeVisible();
   await expect(page.locator('.'+prefix+'-catalog .catalog-sidebar')).toHaveCSS('position','fixed');
   await page.setViewportSize({width:390,height:900});
   await page.locator('.'+prefix+'-catalog .store-filter-button').click();
   await expect(page.locator('.store-drawer')).toBeVisible();
   await page.keyboard.press('Escape');
   await expect(page.locator('.store-drawer')).not.toBeVisible();
  }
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


// Verify exact semantic colors across public routes, independently of saved appearance.
const identities={
 marketplace:{light:['#f1f4f8','#fff'],dark:['#101a27','#1a293a']},
 luxury:{light:['#f7f3eb','#fffdf8'],dark:['#1c1815','#27211c']},
 next:{light:['#f3f0fc','#fefcff'],dark:['#130e24','#211832']}
};
for(const [theme,modes] of Object.entries(identities)){
 test(theme+' V3 palette is available on shared public routes',async({page})=>{
  for(const path of ['/brands','/gift-cards','/recent','/favorites','/compare']){
   await page.goto(path+'?themePreview='+theme);
   const shell=page.locator('.shop-shell');
   await expect(shell).toHaveAttribute('data-storefront-theme',theme);
   await expect(shell).toHaveAttribute('data-storefront-area','shop');
   for(const [mode,expected] of Object.entries(modes)){
    await page.evaluate(value=>document.documentElement.setAttribute('data-theme',value),mode);
    await expect.poll(()=>shell.evaluate(el=>['--bg','--surface'].map(name=>getComputedStyle(el).getPropertyValue(name).trim()))).toEqual(expected);
   }
  }
 });
}
