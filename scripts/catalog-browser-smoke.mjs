import {chromium} from 'playwright';
import assert from 'node:assert/strict';
const origin=process.env.SHOP_URL||'http://localhost:5173';
const browser=await chromium.launch({headless:true});
try{
 const page=await browser.newPage();
 const errors=[];
 page.on('pageerror',e=>errors.push(e.message));
 await page.goto(origin,{waitUntil:'domcontentloaded'});
 await page.getByRole('region',{name:'Produits'}).waitFor();
 await page.getByRole('button',{name:'Filtres & tri'}).click();
 await page.getByRole('dialog',{name:'Filtres & tri'}).waitFor();
 await page.getByRole('button',{name:'Fermer les filtres'}).click();
 await page.getByRole('dialog',{name:'Filtres & tri'}).waitFor({state:'hidden'});
 await page.getByRole('button',{name:'Compte',exact:true}).click();
 await page.getByRole('button',{name:'Login',exact:true}).waitFor();
 await page.keyboard.press('Escape');
 const response=await page.request.get(origin+'/api/catalog/public/products?limit=1');
 assert.equal(response.status(),200);
 const {items}=await response.json();
 if(items.length){
  await page.goto(origin+items[0].canonical_path);
  await page.getByRole('heading',{level:1,name:items[0].name,exact:true}).waitFor();
  assert.ok(await page.locator('link[rel=canonical]').count());
  await page.locator('script[type="application/ld+json"]').waitFor({state:'attached'});
 }
 await page.goto(origin);
 await page.getByRole('searchbox').fill('iph');
 await page.getByRole('button',{name:'Rechercher',exact:true}).click();
 await page.getByRole('region',{name:'Produits'}).waitFor();
 assert.deepEqual(errors,[]);
 console.log('Browser smoke passed');
}finally{await browser.close()}
