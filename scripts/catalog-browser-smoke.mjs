import {chromium} from 'playwright';
import assert from 'node:assert/strict';
const origin=process.env.SHOP_URL||'http://localhost:5173';
const browser=await chromium.launch({headless:true});
try{
 const page=await browser.newPage({locale:'fr-FR',viewport:{width:900,height:900}});
 await page.addInitScript(()=>localStorage.setItem('bw-ui-locale','fr'));
 const errors=[];
 page.on('pageerror',e=>errors.push(e.message));
 await page.goto(origin+'/catalog',{waitUntil:'domcontentloaded'});
 await page.getByRole('region',{name:'Catalogue produits'}).waitFor();
 await page.getByRole('region',{name:'Catalogue produits'}).getByRole('button',{name:'Filtres',exact:true}).filter({visible:true}).first().click();
 await page.getByRole('dialog',{name:'Filtres'}).waitFor();
 await page.getByRole('button',{name:'Fermer les filtres'}).click();
 await page.getByRole('dialog',{name:'Filtres'}).waitFor({state:'hidden'});
 await page.setViewportSize({width:1280,height:900});
 await page.getByRole('button',{name:'Mon compte',exact:true}).click();
 await page.getByRole('button',{name:'Login',exact:true}).waitFor();
 await page.keyboard.press('Escape');
 await page.getByRole('button',{name:'Login',exact:true}).waitFor({state:'hidden'});
 const response=await page.request.get(origin+'/api/catalog/public/products?limit=1');
 assert.equal(response.status(),200);
 const {items}=await response.json();
 if(items.length){
  await page.goto(origin+items[0].canonical_path);
  await page.getByRole('heading',{level:1,name:items[0].name,exact:true}).waitFor();
  assert.ok(await page.locator('link[rel=canonical]').count());
  await page.locator('script[type="application/ld+json"]').waitFor({state:'attached'});
 }
 await page.goto(origin+'/catalog');
 await page.getByRole('combobox',{name:'Rechercher',exact:true}).fill('iph');
 await page.getByRole('button',{name:'Rechercher',exact:true}).click();
 await page.waitForURL(url=>url.pathname==='/catalog'&&url.searchParams.get('q')==='iph');

 await page.goto(origin+'/catalog?q=iph&currency=EUR&minCents=100&maxCents=100000&sort=price_asc');
 const currencyChip=page.getByRole('button',{name:'Devise · EUR'});
 const [filteredResponse]=await Promise.all([
  page.waitForResponse(response=>{
   const url=new URL(response.url());
   return url.pathname==='/api/catalog/public/products'&&url.searchParams.get('q')==='iph'&&!url.searchParams.has('currency');
  }),
  currencyChip.click(),
 ]);
 assert.equal(filteredResponse.status(),200);
 for(const url of [page.url(),filteredResponse.url()]){
  const params=new URL(url).searchParams;
  for(const key of ['currency','minCents','maxCents','sort'])assert.equal(params.has(key),false,key);
 }
 await page.goBack();
 await currencyChip.waitFor();
 assert.equal(new URL(page.url()).searchParams.get('sort'),'price_asc');
 assert.deepEqual(errors,[]);
 console.log('Browser smoke passed');
}finally{await browser.close()}
