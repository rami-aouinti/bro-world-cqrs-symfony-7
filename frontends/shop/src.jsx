import {StorefrontLayout} from './layout.jsx';
import {ThemeSlot} from './themes/context.jsx';
import {defineRoutes} from '../shared/platform/routes.js';
import {PremiumAlertProvider,usePremiumAlert} from '../shared/components/PremiumAlert';


import {ProductQrCode} from './product-qr-code';
import {ScrollToTop} from '../shared/components/ScrollToTop.jsx';
import {QueryClientProvider} from '@tanstack/react-query';
import {resourceClient} from '../shared/query-client';
import {useCatalog,useProduct,useCatalogView} from './catalog-hooks';
import {ProductCard,Photo,Rating,Price,image} from './catalog-product';
import {normalizeCatalogParams,readFilters} from './catalog-filter-model';
import {FilterDrawer,CatalogSidebar} from './catalog-filters';
import {LayoutGrid,List} from 'lucide-react';
import {ProductGridSkeleton,StoreSkeleton,RouteSkeleton,ProductSectionSkeleton} from './skeletons';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import {LocaleProvider} from '../shared/locale';
import {HistoryProvider,RecordProductView} from './history';
import {SelectionProvider,SelectionActions} from './selection';
import {ProductGallery} from './gallery';
import {RouteErrorBoundary} from '../shared/components/ErrorBoundary';
import {ShopConfigProvider, useShopConfig} from '../shared/shop-config';
import React,{useEffect,useState,lazy,Suspense} from 'react';
import {createRoot} from 'react-dom/client';
import {BrowserRouter,Routes,Route,Navigate,Link,useParams,useNavigate,useLocation} from 'react-router-dom';
import {api,money} from '../shared/api';
import '../shared/style.css';
import './catalog.css';
import {CmsPage} from './footer';

import {StoreIcon} from './store-header';
import {CatalogSelect} from './catalog-select';
import {useSearchParams} from 'react-router-dom';

import {CommerceProvider,CartLink,AddToCart,Cart,Checkout,Orders,OrderPage} from './commerce';
import {CustomerReviews,ReviewPage} from './reviews';
import {useProductSeo} from './seo';
import {EmptyState} from '../shared/ui';
const GiftCards=lazy(()=>import('./gift-cards').then(m=>({default:m.GiftCards})));
const BrandDirectory=lazy(()=>import('./brand-directory').then(m=>({default:m.BrandDirectory})));
const SandboxPaymentLab=lazy(()=>import('./sandbox-payment').then(m=>({default:m.SandboxPaymentLab})));
const HomePage=lazy(()=>import('./home/HomePage').then(m=>({default:m.HomePage})));
function HomeRoute(){const {search}=useLocation();return search&&[...new URLSearchParams(search).keys()].some(k=>['q','category','brand','currency','option','minCents','maxCents','sort','page'].includes(k))?<Navigate to={'/catalog'+search} replace/>:<HomePage/>}
const Recommendations=lazy(()=>import('./recommendations').then(m=>({default:m.Recommendations})));
const RecentProducts=lazy(()=>import('./recent-products').then(m=>({default:m.RecentProducts})));
const SelectionPage=lazy(()=>import('./selection-pages').then(m=>({default:m.SelectionPage})));
const AccountPage=lazy(()=>import('./account').then(m=>({default:m.AccountPage})));

function Catalog(){const {t}=useLocale();const [searchParams,setParams]=useSearchParams(),params=normalizeCatalogParams(searchParams),sale=useLocation().pathname==='/sale',key=(sale?new URLSearchParams([...params].filter(([k])=>k!=='sale').concat([['sale','1']])):params).toString(),filters=readFilters(params);const {data,error,refresh,facets,taxonomy,brands,taxonomyError,hasNextPage,fetchNextPage,isFetchingNextPage,isFetching,nextError}=useCatalog(key);const sentinel=React.useRef(null);useEffect(()=>{const node=sentinel.current;if(!node||!hasNextPage||isFetching||nextError||!('IntersectionObserver' in window))return;const observer=new IntersectionObserver(entries=>{if(entries.some(e=>e.isIntersecting))void fetchNextPage({cancelRefetch:false})},{rootMargin:'350px'});observer.observe(node);return()=>observer.disconnect()},[key,hasNextPage,isFetching,nextError,fetchNextPage]);const [open,setOpen]=useState(false);const [view,changeView]=useCatalogView();const filterButton=React.useRef(null);const [scrolled,setScrolled]=useState(false);useEffect(()=>{const sync=()=>setScrolled(window.scrollY>180);sync();window.addEventListener('scroll',sync,{passive:true});return()=>window.removeEventListener('scroll',sync)},[]);
const update=(next)=>{const p=new URLSearchParams(params);for(const [k,v] of Object.entries(next)){if(v)p.set(k,v);else p.delete(k)}p.delete('page');setParams(normalizeCatalogParams(p))};
const close=()=>{setOpen(false);requestAnimationFrame(()=>filterButton.current?.focus())};
const apply=draft=>{const {min,max,...rest}=draft;update({...rest,minCents:draft.currency&&min!==''?String(Math.round(Number(min)*100)):'',maxCents:draft.currency&&max!==''?String(Math.round(Number(max)*100)):''});close()};
const activeCount=[filters.category,filters.brand,filters.currency,filters.option,filters.min,filters.max].filter(Boolean).length;
const activeFilters=[filters.category&&{key:'category',label:'Catégorie',value:taxonomy.find(x=>x.slug===filters.category)?.name||filters.category},filters.brand&&{key:'brand',label:'Marque',value:brands.find(x=>x.slug===filters.brand)?.name||filters.brand},filters.currency&&{key:'currency',label:'Devise',value:filters.currency},filters.option&&{key:'option',label:'Attribut',value:(facets.options||[]).find(x=>x.id===filters.option)?.label||'Sélectionné'},(filters.min||filters.max)&&{key:'price',label:'Prix',value:(filters.min||'0')+' – '+(filters.max||'∞')+' '+filters.currency},filters.sort!=='relevance'&&{key:'sort',label:'Tri',value:({name:'Nom',price_asc:'Prix croissant',price_desc:'Prix décroissant'})[filters.sort]||filters.sort},params.get('q')&&{key:'q',label:'Recherche',value:params.get('q')}].filter(Boolean);
const clearFilter=key=>key==='price'?update({minCents:'',maxCents:''}):update({[key]:''});
return <section className="store-catalog" aria-label={t(sale?"Sale":"Catalogue produits")}>

{filters.category&&<nav className="product-breadcrumb catalog-breadcrumb" aria-label={t("Fil d’Ariane")}><Link to="/catalog"><T>{"Catalogue"}</T></Link><span>/</span><span aria-current="page">{taxonomy.find(c=>c.slug===filters.category)?.name||filters.category}</span></nav>}
<div className="catalog-workspace"><CatalogSidebar filters={filters} taxonomy={taxonomy} brands={brands} facets={facets} onApply={draft=>{const {min,max,...rest}=draft;update({...rest,minCents:draft.currency&&min!==''?String(Math.round(Number(min)*100)):'',maxCents:draft.currency&&max!==''?String(Math.round(Number(max)*100)):''})}} onReset={()=>update({category:'',brand:'',currency:'',option:'',minCents:'',maxCents:'',sort:'',minDiscount:''})}/><div className="catalog-content">{sale&&<div className="bw-sale-hero"><div className="bw-sale-hero-copy"><span>{t("Limited-time offers")}</span><h1>{t("Sale")}</h1><p>{t("Discover active product discounts")}</p></div><span className="bw-sale-hero-symbol" aria-hidden="true">%</span></div>}<div className="catalog-controls">{sale&&<CatalogSelect label={t("Minimum discount")} value={params.get("minDiscount")||""} onChange={minDiscount=>update({minDiscount})} options={[{value:"",label:t("All discounts")},...["10","20","30","50","70"].map(v=>({value:v,label:v+"%+"}))]}/>} {data&&<span className="catalog-result-count" role="status"><strong>{new Intl.NumberFormat().format(data.total??data.items.length)}</strong><span>{t("Produits")}</span></span>}<button ref={filterButton} className={"store-filter-button"+(scrolled?" catalog-fixed-filter":"")} onClick={()=>setOpen(true)}><StoreIcon name="filter"/>{t("Filtres")}{activeCount>0&&<span>{activeCount}</span>}</button><CatalogSelect label={t("Trier les produits")} value={filters.sort} onChange={sort=>update({sort})} options={[{value:'relevance',label:t('Pertinence')},{value:'name',label:t('Nom')},{value:'price_asc',label:t('Prix croissant'),disabled:!filters.currency},{value:'price_desc',label:t('Prix décroissant'),disabled:!filters.currency}]}/><div className="catalog-view-switch"><button type="button" aria-label={t('Grid view')} title={t('Grid view')} aria-pressed={view==='grid'} onClick={()=>changeView('grid')}><LayoutGrid size={18}/></button><button type="button" aria-label={t('List view')} title={t('List view')} aria-pressed={view==='list'} onClick={()=>changeView('list')}><List size={18}/></button></div></div>
{activeFilters.length>0&&<div className="store-active-filters" aria-label={t("Filtres actifs")}>{activeFilters.map(x=><button type="button" key={x.key} onClick={()=>clearFilter(x.key)}><span>{t(x.label)} · {['sort','option'].includes(x.key)?t(x.value):x.value}</span><StoreIcon name="close"/></button>)}<button type="button" className="store-clear-filters" onClick={()=>setParams({})}><T>{"Tout effacer"}</T></button></div>}
{taxonomyError&&<p className="store-feedback error" role="alert">{t(taxonomyError)}</p>}
<FilterDrawer open={open} onClose={close} filters={filters} onApply={apply} taxonomy={taxonomy} brands={brands} facets={facets}/>
{error?<div className="store-feedback"><p className="error" role="alert">{t(error)}</p><button className="secondary" onClick={refresh}><T>{"Réessayer"}</T></button></div>:!data?<ProductGridSkeleton list={view==='list'}/>:!data.items.length?<EmptyState title="Aucun produit trouvé" description="Essayez une autre recherche ou modifiez vos filtres." action={<button onClick={()=>setParams({})}><T>{"Réinitialiser les filtres"}</T></button>}/>:<><div className={"store-product-grid"+(view==='list'?" is-list":"")}>{data.items.map(p=><ProductCard key={p.id} product={p}/>)}</div>{isFetchingNextPage&&<ProductGridSkeleton count={5} list={view==='list'}/>}<div ref={sentinel} className="bw-infinite-sentinel">{hasNextPage&&!isFetchingNextPage&&<button className="secondary" disabled={isFetching} onClick={()=>fetchNextPage({cancelRefetch:false})}>{t(nextError?'Réessayer':'Voir plus')}</button>}</div></>}
</div></div></section>}
function Detail(){const {locale:language,t}=useLocale();const {id}=useParams();const navigate=useNavigate(),location=useLocation();const {data:p,error}=useProduct(id);useProductSeo(p,language,image);useEffect(()=>{if(p?.id===id&&p.canonical_path&&location.pathname!==p.canonical_path)navigate({pathname:p.canonical_path,search:location.search,hash:location.hash},{replace:true});},[p,id,location.pathname,location.search,location.hash,navigate]);const gallery=p?[...new Set([...(p.images||[]),p.thumbnail].filter(image))]:[];const translated=p?.content?.translations?.[language];const description=translated?.description||p?.description||t('Description non disponible.');const specs=p? [...(p.attributes||[]).map(a=>[a.name,a.label]),['SKU',p.sku],['Marque',p.brand],['Catégorie',p.category],['Poids (source)',p.weight],['Dimensions (source)',p.dimensions?Object.values(p.dimensions).join(' × '):null],['Garantie',p.warrantyInformation],['Livraison',p.shippingInformation],['Retour',p.returnPolicy],['Quantité minimum',p.minimumOrderQuantity]].filter(([,v])=>v!=null):[];return <section className="product-experience"><nav className="product-breadcrumb" aria-label={t("Fil d’Ariane")}><Link to="/catalog"><T>{"Catalogue"}</T></Link><span>/</span>{p?.category&&<><span>{p.category}</span><span>/</span></>}<span>{p?.name||t('Produit')}</span></nav>{error?<div className="store-feedback"><p className="error" role="alert">{error}</p><button className="secondary" onClick={()=>navigate('/catalog')}><T>{"Retour au catalogue"}</T></button></div>:!p?<StoreSkeleton kind="detail"/>:<><RecordProductView id={p.id}/><div className="product-detail-layout"><ProductGallery key={p.id} images={gallery} name={p.name} renderPhoto={url=><Photo key={url} url={url} name={p.name} metadata={p.responsive_images?.[url]} detail/>} thumbnail={url=>p.responsive_images?.[url]?image(url)+'?size=thumbnail':image(url)}/><section className="product-detail-panel"><div className="product-detail-eyebrow"><span>{p.brand||'BRO WORLD'}</span><span className="product-detail-dot"/> <span>{p.category||t('Sélection')}</span></div><h1>{translated?.name||p.name}</h1><div className="product-detail-rating"><Rating value={p.rating}/>{p.reviews?.length>0&&<span>{t('reviews',{count:p.reviews.length})}</span>}</div><div className="product-detail-price"><Price product={p}/><small><T>{"Prix affiché selon la devise du catalogue."}</T></small></div><div className="product-detail-description">{description}</div>{p.variants?.items?.length>0&&<section className="product-variants"><div className="product-section-heading"><h2><T>{"Choisir une variante"}</T></h2><span>{p.variants.items.length} {t('options')}</span></div><div className="product-variant-list">{p.variants.items.map(v=><Link className={'product-variant '+(v.id===p.id?'selected':'')} aria-current={v.id===p.id?'page':undefined} key={v.id} to={v.canonical_path||'/products/'+v.id}><span>{v.attributes.map(a=>a.label).join(' / ')||t('Variante')}</span><strong>{money(v)}</strong></Link>)}</div></section>}{p.bundle&&<section className="product-bundle"><h2><T>{"Contenu du pack"}</T></h2>{p.bundle.components.map(c=><p key={c.id}><span>{c.quantity} ×</span> <Link to={"/products/"+c.id}>{c.name}</Link></p>)}<small>{t(p.bundle.configuration_available?"Stock vérifié lors de la commande.":"Composition actuellement indisponible.")}</small></section>}<SelectionActions id={p.id}/><div className="product-purchase">{p.bundle&&!p.bundle.configuration_available?<p className="error"><T>{"Pack indisponible"}</T></p>:<AddToCart key={p.id} product={p} sticky/>}</div><div className="product-assurances"><div><b>◇</b><span><strong><T>{"Informations claires"}</T></strong><small><T>{"Caractéristiques détaillées"}</T></small></span></div><div><b>↗</b><span><strong><T>{"Prix transparents"}</T></strong><small><T>{"Vérifiés à la commande"}</T></small></span></div><div><b>◎</b><span><strong><T>{"Suivi de commande"}</T></strong><small><T>{"Retrouvez vos achats"}</T></small></span></div></div><p className="product-stock-note"><T>{"Disponibilité du catalogue :"}</T> <strong>{t(p.availabilityStatus||'Non renseignée')}</strong>{p.sourceStock!=null?' · '+t('units',{count:Number(p.sourceStock)}):''}</p></section></div>{p.bundle&&<section className="product-information-card"><h2><T>{"Composition du pack"}</T></h2><p><T>{"Ce produit est proposé avec une composition définie dans le catalogue."}</T></p></section>}<section className="product-information-card"><div className="product-section-heading"><div><span className="store-kicker"><T>{"DÉTAILS DU PRODUIT"}</T></span><h2><T>{"Caractéristiques"}</T></h2></div><span>{t('specs',{count:specs.length})}</span></div><dl className="product-spec-grid">{specs.map(([k,v])=><div key={k}><dt>{t(k)}</dt><dd>{v}</dd></div>)}</dl><ProductQrCode product={p}/></section>{p.content?.relations?.length>0&&<section className="product-related"><div className="product-section-heading"><div><span className="store-kicker"><T>{"À EXPLORER AUSSI"}</T></span><h2><T>{"Produits associés"}</T></h2></div></div><div className="product-related-grid">{p.content.relations.map((r,i)=><Link className="product-related-card" key={r.id+":"+i} to={"/products/"+r.id}><small>{r.type}</small><h3>{r.name}</h3><strong>{money(r)}</strong><span><T>{"Découvrir ↗"}</T></span></Link>)}</div></section>}<Suspense fallback={<ProductSectionSkeleton title="Vous aimerez peut-être aussi"/>}><Recommendations product={p}/></Suspense><CustomerReviews key={id} id={id}/><Suspense fallback={<ProductSectionSkeleton title="Récemment consultés" count={4}/>}><RecentProducts exclude={p.id}/></Suspense><section className="product-source-reviews"><div className="product-section-heading"><div><span className="store-kicker"><T>{"RETOURS CLIENTS"}</T></span><h2><T>{"Avis du catalogue"}</T></h2></div><span>{t('reviews',{count:p.reviews?.length||0})}</span></div>{p.reviews?.length?<div className="product-source-review-grid">{p.reviews.map((review,i)=><article key={i}><Rating value={review.rating}/><h3>{review.reviewerName}</h3><p>{review.comment}</p><small>{review.date?.slice(0,10)}</small></article>)}</div>:<p className="muted"><T>{"Aucun avis source disponible pour le moment."}</T></p>}</section></>}</section>}

const ConnectCustomer=lazy(()=>import('./connect-customer.jsx').then(m=>({default:m.ConnectCustomer})));
const ConnectWorkspace=lazy(()=>import('./connect-workspace.jsx').then(m=>({default:m.ConnectWorkspace})));
const ConnectLanding=lazy(()=>import('./connect-landing.jsx').then(m=>({default:m.ConnectLanding})));
const appRoutes=defineRoutes([
  {path:"/connect/workspace",render:()=>(<ConnectCustomer/>)},
  {path:"/connect/demo",render:()=>(<ConnectWorkspace/>)},
  {path:"/connect",render:()=>(<ConnectLanding/>)},
  {path:"/",render:()=>(<ThemeSlot name="home" fallback={HomeRoute}/>)},
  {path:"/catalog",render:()=>(<ThemeSlot name="catalog" fallback={Catalog}/>)},
  {path:"/sale",render:()=>(<ThemeSlot name="catalog" fallback={Catalog}/>)},
  {path:"/brands",render:()=>(<BrandDirectory/>)},
  {path:"/gift-cards",render:()=>(<GiftCards/>)},
  {path:"/products/:id",render:()=>(<ThemeSlot name="productDetails" fallback={Detail}/>)},
  {path:"/products/:id/:slug",render:()=>(<ThemeSlot name="productDetails" fallback={Detail}/>)},
  {path:"/products/:id/review",render:()=>(<ReviewPage/>)},
  {path:"/recent",render:()=>(<RecentProducts full/>)},
  {path:"/favorites",render:()=>(<SelectionPage kind="favorites"/>)},
  {path:"/compare",render:()=>(<SelectionPage kind="compare"/>)},
  {path:"/profile",render:()=>(<ThemeSlot name="profile" fallback={AccountPage}/>)},
  {path:"/cart",render:()=>(<ThemeSlot name="cart" fallback={Cart}/>)},
  {path:"/checkout",render:()=>(<ThemeSlot name="checkout" fallback={Checkout}/>)},
  {path:"/orders",render:()=>(<Orders/>)},
  {path:"/orders/:id",render:()=>(<OrderPage/>)},
  {path:"/payment-sandbox",render:()=>(<SandboxPaymentLab/>)},
  {path:"/pages/:slug",render:()=>(<CmsPage/>)},
  {path:"*",render:()=>(<p><T>{"Page introuvable."}</T> <Link to="/"><T>{"Retour"}</T></Link></p>)}
]);
function App(){return <ShopConfigProvider><ShopApp/></ShopConfigProvider>}
function ShopTitle(){
 const {shopTitle}=useShopConfig(), {pathname}=useLocation();
 useEffect(()=>{
  if(!pathname.startsWith('/products/')&&!pathname.startsWith('/pages/'))document.title=shopTitle+' Shop';
 },[pathname,shopTitle]);
 return null;
}
function ShopApp(){return <BrowserRouter><ScrollToTop restoreCatalog/><ShopTitle/><CommerceProvider><SelectionProvider><HistoryProvider><StorefrontLayout><RouteErrorBoundary><Suspense fallback={<RouteSkeleton/>}><Routes>{appRoutes.map(({path,render})=><Route key={path} path={path} element={render()}/>)}</Routes></Suspense></RouteErrorBoundary></StorefrontLayout></HistoryProvider></SelectionProvider></CommerceProvider></BrowserRouter>}
createRoot(document.getElementById('root')).render(<QueryClientProvider client={resourceClient}><LocaleProvider><PremiumAlertProvider><App/></PremiumAlertProvider></LocaleProvider></QueryClientProvider>);
