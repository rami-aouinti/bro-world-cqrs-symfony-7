import {test,expect} from '@playwright/test';
test('sales route sends real promotion filter',async({page})=>{
 const requests=[];
 await page.route('**/api/catalog/public/products?**',async route=>{
  requests.push(new URL(route.request().url()).searchParams);
  await route.fulfill({json:{items:[],total:0,page:1,limit:20,facets:{}}});
 });
 await page.route('**/api/catalog/public/categories',r=>r.fulfill({json:{items:[]}}));
 await page.route('**/api/catalog/public/brands',r=>r.fulfill({json:{items:[]}}));
 await page.goto('/sale?minDiscount=30');
 await expect.poll(()=>requests.some(p=>p.get('sale')==='1'&&p.get('minDiscount')==='30')).toBe(true);
});
