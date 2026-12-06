import {EntityAvatar,EntityDetailDrawer} from '../shared/components/EntityDetailDrawer.jsx';
import {FormField} from '../shared/components/PageSection.jsx';
import {IconButton} from '../shared/components/IconButton.jsx';
import {createAuthenticatedCall,keycloakConfig} from '../shared/platform/auth-client.js';
import {modules as businessModules,validateModules} from './module-registry.js';
import {defineRoutes} from '../shared/platform/routes.js';
import {PremiumAlertProvider,usePremiumAlert} from '../shared/components/PremiumAlert';
import {Plus as AdminPlus,RotateCcw as AdminRotateCcw,Trash2 as AdminTrash2,PackageOpen as AdminPackageOpen,Eye as AdminEye,Pencil as AdminPencil,ExternalLink as AdminExternalLink} from 'lucide-react';
import {EnterpriseAdmin} from './enterprise.jsx';
import {IntegrationCenter} from './integration-center.jsx';
import {ScrollToTop} from '../shared/components/ScrollToTop.jsx';
import {CatalogExports} from './catalog-exports.jsx';
import {ProductExpressionEditor} from './product-expression-editor.jsx';
import {expressionValid} from './product-filter-expression.js';
import {productFilterSchema,readProductPresets,saveProductPreset} from './product-filter-presets.js';
import {QueryClientProvider} from '@tanstack/react-query';
import {resourceClient} from '../shared/query-client';
import {DataTable} from '../shared/components/DataTable';
import {Pagination} from '../shared/components/Pagination';
import {CatalogTable,ProductEditorTabs} from './catalog-workspace';
import {Modal} from '../shared/components/Modal';
import {CommerceDetailSections,OrderOverviewMetrics} from './commerce-workspace';
import {EmptyState} from '../shared/ui';
import {ProductReference,OrderReference,CustomerReference,TechnicalReference,ProductPicker} from './References';
import {useLocale} from '../shared/locale';
import {savedLocale} from '../shared/i18n/index';
import {T} from '../shared/locale';
import {LocaleProvider,LanguageSelect} from '../shared/locale';
import {CommandPalette} from './command-palette';
import {ToastProvider,useToast} from '../shared/components/Toast';
import {AdminNavigation,ModuleIcon} from './navigation';
import {Menu,LogOut,ExternalLink,RefreshCw,ArrowUpRight,AlertCircle,CheckCircle2,PanelLeftClose,PanelLeftOpen} from 'lucide-react';
import {TableSkeleton} from '../shared/components/Feedback';
import {RouteErrorBoundary} from '../shared/components/ErrorBoundary';
import React,{useEffect,useState,lazy,Suspense} from 'react';
import {createRoot} from 'react-dom/client';
import {BrowserRouter,Routes,Route,NavLink,useParams,Link,useNavigate} from 'react-router-dom';
import Keycloak from 'keycloak-js';
import {api,money} from '../shared/api';
import '../shared/style.css';
import './admin-layout.css';
import {ThemeToggle} from '../shared/theme';
import {Button,PageHeader,StatusBadge,LoadingState} from '../shared/ui';
import {Taxonomy,ProductTaxonomy} from './taxonomy';
import {Attributes,ProductVariants} from './variants';
import {ProductContent} from './content';
import {ProductMedia} from './media';
import {ProductBundle} from './bundles';
import {Pricing} from './pricing';
import {SalesManager} from './sales-manager';
import {Lifecycle} from './lifecycle';
import {Tiers,CouponAdmin} from './advancedPricing';
import {Reviews} from './reviews';
import {useResource} from '../shared/use-resource';
const HomepageAdmin=lazy(()=>import('./homepage').then(m=>({default:m.HomepageAdmin})));
const ConfigurationAdmin=lazy(()=>import('./configuration').then(m=>({default:m.ConfigurationAdmin})));
const MediaAdmin=lazy(()=>import('./cms-media').then(m=>({default:m.MediaAdmin})));
const BlogAdmin=lazy(()=>import('./blog').then(m=>({default:m.BlogAdmin})));
const CalendarAdmin=lazy(()=>import('./calendar').then(m=>({default:m.CalendarAdmin})));
const Workspace=lazy(()=>import('./workspace').then(m=>({default:m.Workspace})));
const ReturnsAdmin=lazy(()=>import('./returns').then(m=>({default:m.ReturnsAdmin})));
const BillingAdmin=lazy(()=>import('./billing').then(m=>({default:m.BillingAdmin})));
const Notifications=lazy(()=>import('./notifications').then(m=>({default:m.Notifications})));
const Reporting=lazy(()=>import('./reporting').then(m=>({default:m.Reporting})));
const Payments=lazy(()=>import('./payments').then(m=>({default:m.Payments})));
const kc=new Keycloak(keycloakConfig(import.meta.env.VITE_KEYCLOAK_URL));
const call=createAuthenticatedCall({request:api,getSession:async()=>{await kc.updateToken(30);return kc},onSessionError:()=>resourceClient.clear()});
const catalog='/api/catalog/products', suppliers='/api/catalog/suppliers', profiles='/api/users/admin/profiles', stock='/api/inventory/products/';
function useData(path){return useResource(call,path)}
function State({data,error}){return error?<p className="error" role="alert"><T>{error}</T></p>:!data?<LoadingState label="Chargement des données…"/>:null}
function Pager({data,page,setPage}){return data&&<Pagination page={page} total={data.total} pageSize={data.limit} onChange={setPage}/> }
function useAction(refresh){const notify=useToast();const [message,setMessage]=useState(''),[error,setError]=useState(''),[busy,setBusy]=useState(false);const run=async fn=>{setBusy(true);setError('');setMessage('');try{await fn();setMessage('Opération réussie. Les projections peuvent prendre quelques secondes.');notify('Opération réussie.');refresh?.()}catch(e){setError(e.message);notify(e.message,'error')}finally{setBusy(false)}};return {run,busy,feedback:<>{message&&<p className="notice"><T>{message}</T></p>}{error&&<p className="error"><T>{error}</T></p>}</>}}
function Products(){
 const {t}=useLocale(),navigate=useNavigate();
 const [page,setPage]=useState(1),[limit,setLimit]=useState(25),[filter,setFilter]=useState(''),[name,setName]=useState(''),[cents,setCents]=useState(''),[currency,setCurrency]=useState('EUR'),[open,setOpen]=useState(false),[search,setSearch]=useState(''),[query,setQuery]=useState(''),[filterCurrency,setFilterCurrency]=useState(''),[sort,setSort]=useState({key:'name',direction:'asc'});
 const [presets,setPresets]=useState(()=>{try{return readProductPresets(sessionStorage.getItem('bw.product-presets.v1'))}catch{return []}}),[presetName,setPresetName]=useState(''),[presetError,setPresetError]=useState('');
 const [selectedIds,setSelectedIds]=useState([]),[bulkOpen,setBulkOpen]=useState(false),[bulkAction,setBulkAction]=useState('archive'),[bulkReason,setBulkReason]=useState(''),[bulkItems,setBulkItems]=useState([]),[bulkBusy,setBulkBusy]=useState(false),[bulkResult,setBulkResult]=useState(null),[bulkError,setBulkError]=useState('');
 const [minPrice,setMinPrice]=useState(''),[maxPrice,setMaxPrice]=useState(''),[presetExpanded,setPresetExpanded]=useState(false),[activePreset,setActivePreset]=useState('');
 const [expression,setExpression]=useState(null);
 const filterState={status:filter,currency:filterCurrency,sort,limit,minCents:minPrice===''?null:Number(minPrice),maxCents:maxPrice===''?null:Number(maxPrice)};
 const validFilters={success:productFilterSchema.safeParse(filterState).success&&expressionValid(expression,filterCurrency)};
 function updatePresets(next){setPresets(next);try{sessionStorage.setItem('bw.product-presets.v1',JSON.stringify(next))}catch{}}
 function savePreset(){const next=saveProductPreset(presets,presetName,filterState);if(!next){setPresetError('Invalid preset');return}updatePresets(next);setPresetName('');setPresetError('')}
 function applyPreset(value){setExpression(null);setFilter(value.status);setFilterCurrency(value.currency);setSort(value.sort);setLimit(value.limit);setMinPrice(value.minCents==null?'':String(value.minCents));setMaxPrice(value.maxCents==null?'':String(value.maxCents));setPage(1);setSearch('');setQuery('')}
 useEffect(()=>{const timer=setTimeout(()=>{setQuery(search.trim());setPage(1)},300);return()=>clearTimeout(timer)},[search]);
 const sortValue=sort.key==='price'&&filterCurrency?'price_'+sort.direction:sort.direction==='desc'?'name_desc':'name';
 const params=new URLSearchParams({page:String(page),limit:String(limit),sort:sortValue,...(filter?{status:filter}:{}),...(filterCurrency?{currency:filterCurrency}:{}),...(query?{q:query}:{}),...(expression?{expression:JSON.stringify(expression)}:{}),...(filterState.minCents!==null?{minCents:String(filterState.minCents)}:{}),...(filterState.maxCents!==null?{maxCents:String(filterState.maxCents)}:{})});
 const [deep,setDeep]=useState(false),[cursorSource,setCursorSource]=useState('elastic'),[cursor,setCursor]=useState(null),[cursorPage,setCursorPage]=useState(1),[cursorRevision,setCursorRevision]=useState(0),[cursorState,setCursorState]=useState({key:'',data:null,error:''});
 const bodyKey=JSON.stringify({q:query,source:cursorSource==='sql'&&!query?'sql':'elastic',limit,sort:sortValue,status:filter||null,currency:filterCurrency||null,minCents:filterState.minCents,maxCents:filterState.maxCents,expression});
 const [cursorContext,setCursorContext]=useState('');
 const currentCursor=cursorContext===bodyKey?cursor:null;
 const cursorKey=JSON.stringify([bodyKey,currentCursor,cursorRevision]);
 const standard=useData(!deep&&validFilters.success?catalog+(query?'/search?':'/page?')+params:null);
 useEffect(()=>{
  if(!deep||!validFilters.success)return;
  const controller=new AbortController();
  setCursorState({key:cursorKey,data:null,error:''});
  call(catalog+'/cursor',{method:'POST',body:{...JSON.parse(bodyKey),...(currentCursor?{cursor:currentCursor}:{})},signal:controller.signal}).then(data=>{if(!controller.signal.aborted)setCursorState({key:cursorKey,data,error:''})}).catch(e=>{if(!controller.signal.aborted)setCursorState({key:cursorKey,data:null,error:e.message})});
  return()=>controller.abort();
 },[deep,validFilters.success,cursorKey]);
 function restartCursor(){setCursor(null);setCursorPage(1);setCursorContext(bodyKey);setCursorRevision(v=>v+1)}
 const current=cursorState.key===cursorKey?cursorState:{data:null,error:''};
 const d=deep?{...current,refresh:restartCursor}:standard,a=useAction(d.refresh);
 useEffect(()=>{if(!deep&&d.data){const last=Math.max(1,Math.min(Math.floor(10000/limit),Math.ceil(d.data.total/limit)));if(page>last)setPage(last)}},[deep,d.data,limit,page]);
 function openBulk(){const items=(d.data?.items||[]).filter(row=>selectedIds.includes(row.id)).map(row=>({id:row.id,version:Number(row.version)}));if(!items.length||items.length>50||items.some(x=>!Number.isSafeInteger(x.version)||x.version<0))return;setBulkItems(items);setBulkReason('');setBulkResult(null);setBulkError('');setBulkOpen(true)}
 async function runBulk(e){e.preventDefault();if(bulkBusy||bulkResult)return;setBulkBusy(true);setBulkError('');try{const result=await call('/api/catalog/lifecycle/bulk',{method:'POST',body:{items:bulkItems,action:bulkAction,reason:bulkReason.trim()}});setBulkResult(result.items);await d.refresh()}catch(error){setBulkError(error.message)}finally{setBulkBusy(false)}}
 return <>
 <Modal open={open} onClose={()=>{if(!a.busy)setOpen(false)}} title="Nouveau produit"><form onSubmit={e=>{e.preventDefault();if(a.busy)return;a.run(async()=>{const product=await call(catalog,{method:'POST',body:{name:name.trim(),cents:Number(cents),currency}});setOpen(false);setName('');setCents('');navigate('/products/'+product.id)})}}><label>{t('Nom')}<input required value={name} onChange={e=>setName(e.target.value)}/></label><div className="bw-catalog-form-grid"><label>{t('Prix en centimes')}<input required type="number" min="1" step="1" value={cents} onChange={e=>setCents(e.target.value)}/></label><label>{t('admin.catalog.currency')}<select value={currency} onChange={e=>setCurrency(e.target.value)}>{['EUR','USD','GBP'].map(c=><option key={c}>{c}</option>)}</select></label></div>{a.feedback}<div className="bw-catalog-form-actions"><Button variant="secondary" onClick={()=>setOpen(false)} disabled={a.busy}>{t('Fermer')}</Button><Button type="submit" disabled={a.busy||!name.trim()}>{t('Créer un brouillon')}</Button></div></form></Modal>
 <Modal open={bulkOpen} onClose={()=>{if(!bulkBusy)setBulkOpen(false)}} title="Actions groupées"><form onSubmit={runBulk}><p>{bulkItems.length} · {t('Produits')}</p><label>{t('Action')}<select disabled={bulkBusy||!!bulkResult} value={bulkAction} onChange={e=>setBulkAction(e.target.value)}>{['publish','suspend','archive'].map(v=><option key={v} value={v}>{t(v)}</option>)}</select></label><label>{t('Motif')}<textarea required maxLength={500} disabled={bulkBusy||!!bulkResult} value={bulkReason} onChange={e=>setBulkReason(e.target.value)}/></label>{bulkError&&<p role="alert" className="error">{t(bulkError)}</p>}{bulkResult&&<ul>{bulkResult.map(x=><li key={x.id}>{x.id} · {x.status===200?t('Opération réussie.'):t(x.error||'Erreur')}</li>)}</ul>}<Button type="submit" disabled={bulkBusy||!!bulkResult||!bulkReason.trim()}>{t('Confirmer')}</Button><Button variant="secondary" disabled={bulkBusy} onClick={()=>setBulkOpen(false)}>{t('Fermer')}</Button></form></Modal>
 <section className="card bw-catalog-list">
<PageHeader title="Produits" description="Gérez le catalogue, les prix et les statuts de publication." actions={<Button onClick={()=>setOpen(true)} className="bw-admin-action" title={t('Nouveau produit')} aria-label={t('Nouveau produit')} ><AdminPlus size={17} aria-hidden="true"/></Button>}/>


 <CatalogTable onSelectionChange={setSelectedIds} items={d.data?.items||[]} currency={filterCurrency} sort={sort} onSort={value=>{setSort(value);setPage(1)}} loading={validFilters.success&&!d.data&&!d.error} error={validFilters.success?d.error:'Invalid price range'} onRefresh={d.refresh} page={deep?(cursorContext===bodyKey?cursorPage:1):page} total={deep?undefined:d.data?.total||0} pageSize={limit} maxPage={Math.floor(10000/limit)} onPageChange={deep?undefined:setPage} cursorPager={deep?<><Button variant="secondary" onClick={restartCursor} className="bw-admin-action" title={t('Réinitialiser')} aria-label={t('Réinitialiser')} ><AdminRotateCcw size={17} aria-hidden="true"/></Button><span>{t('Page')} {cursorContext===bodyKey?cursorPage:1}</span><Button variant="secondary" disabled={!d.data?.nextCursor} onClick={()=>{setCursorContext(bodyKey);setCursor(d.data.nextCursor);setCursorPage(v=>cursorContext===bodyKey?v+1:2)}}>{t('Suivant')}</Button></>:undefined} onPageSizeChange={value=>{setLimit(value);setPage(1)}} toolbarActions={<><CatalogExports call={call} criteria={JSON.parse(bodyKey)} disabled={!validFilters.success||search.trim()!==query}/><ProductExpressionEditor value={expression} currency={filterCurrency} onApply={value=>{setExpression(value);setPage(1)}}/><Button variant="secondary" aria-pressed={deep} onClick={()=>{setDeep(v=>!v);restartCursor();setPage(1)}}>{deep?'Cursor · ON':'Cursor · OFF'}</Button>{deep&&<select aria-label="Cursor source" value={query?'elastic':cursorSource} disabled={!!query} onChange={e=>{setCursorSource(e.target.value);restartCursor()}}><option value="elastic">Elasticsearch PIT</option><option value="sql">SQL Keyset</option></select>}<Button variant="secondary" disabled={!selectedIds.length||selectedIds.length>50||bulkBusy} onClick={openBulk}>{t('Actions groupées')} · {selectedIds.length}/50</Button><Button variant="secondary" aria-expanded={presetExpanded} onClick={()=>setPresetExpanded(v=>!v)}>{t('Saved filters')}{presets.length>0?' · '+presets.length:''}</Button></>} toolbar={<div className="bw-product-filter-grid">
 <label className="bw-product-search-filter">{t('Recherche')}<input type="search" maxLength={50} value={search} onChange={e=>setSearch(e.target.value)} placeholder={t('Recherche')}/></label>
 <label>{t('Statut')}<select value={filter} onChange={e=>{setFilter(e.target.value);setPage(1)}}><option value="">{t('Tous les statuts')}</option>{['draft','in_review','approved','published','suspended','archived'].map(v=><option key={v} value={v}>{t(v)}</option>)}</select></label>
 <label>{t('Devise')}<select value={filterCurrency} onChange={e=>{setFilterCurrency(e.target.value);if(!e.target.value){setExpression(null);setMinPrice('');setMaxPrice('');if(sort.key==='price')setSort({key:'name',direction:'asc'})}setPage(1)}}><option value="">{t('Toutes les devises')}</option>{['EUR','USD','GBP'].map(v=><option key={v}>{v}</option>)}</select></label>
 <label>{t('Min. (¢)')}<input type="number" min="0" max="2147483647" step="1" disabled={!filterCurrency} value={minPrice} onChange={e=>{setMinPrice(e.target.value);setPage(1)}}/></label>
 <label>{t('Max. (¢)')}<input type="number" min="0" max="2147483647" step="1" disabled={!filterCurrency} value={maxPrice} onChange={e=>{setMaxPrice(e.target.value);setPage(1)}}/></label>
 <Button variant="secondary" onClick={()=>{setExpression(null);setMinPrice('');setMaxPrice('');setSearch('');setQuery('');setFilter('');setFilterCurrency('');setSort({key:'name',direction:'asc'});setPage(1)}} className="bw-admin-action" title={t('Réinitialiser')} aria-label={t('Réinitialiser')} ><AdminRotateCcw size={17} aria-hidden="true"/></Button>
 {presetExpanded&&<div className="bw-product-presets"><label>{t('Saved filters')}<select value={activePreset} onChange={e=>{setActivePreset(e.target.value);const p=presets.find(p=>p.name===e.target.value);if(p)applyPreset(p.value)}}><option value="">{t('Choisir')}</option>{presets.map(p=><option key={p.name} value={p.name}>{p.name}</option>)}</select></label><label>{t('Nom')}<input maxLength={40} value={presetName} onChange={e=>setPresetName(e.target.value)}/></label><Button variant="secondary" disabled={!presetName.trim()||!validFilters.success} onClick={()=>{savePreset();setActivePreset(presetName.trim())}}>{t('Enregistrer')}</Button><Button variant="secondary" disabled={!activePreset} onClick={()=>{updatePresets(presets.filter(p=>p.name!==activePreset));setActivePreset('')}} className="bw-admin-action" title={t('Supprimer')} aria-label={t('Supprimer')} data-danger="true"><AdminTrash2 size={17} aria-hidden="true"/></Button>{presetError&&<p role="alert" className="error">{t(presetError)}</p>}</div>}
 </div>}/>
 {d.data?.total>10000&&<p className="muted">{t('Affinez votre recherche pour afficher davantage de résultats.')}</p>}
 </section></>
}
function Product(){const {t}=useLocale();const {id}=useParams(),d=useData(catalog+'/'+id),a=useAction(d.refresh);const [sku,setSku]=useState(''),[description,setDescription]=useState(''),[cents,setCents]=useState('');useEffect(()=>{if(d.data){setSku(d.data.sku||'');setDescription(d.data.description||'');setCents(d.data.cents)}},[d.data]);const change=(path,method,body)=>a.run(()=>call(catalog+'/'+id+'/'+path,{method,body}));return <><PageHeader eyebrow="CATALOGUE / PRODUIT" title={d.data?.name||'Produit'} description="Modifiez les informations, le prix et le cycle de publication." actions={<><Link className="btn secondary" to="/products"><T>{"← Produits"}</T></Link><Button variant="secondary" onClick={d.refresh}><T>{"Actualiser"}</T></Button></>}/><State {...d}/>{a.feedback}{d.data&&<ProductEditorTabs key={id} product={d.data} sections={[{id:"general",content:<div className="grid"><section className="card"><h2><T>{"Détails"}</T></h2><form onSubmit={e=>{e.preventDefault();change('details','PATCH',{sku,description})}}><label>SKU<input required minLength="3" maxLength="64" value={sku} onChange={e=>setSku(e.target.value)}/></label><label><T>{"Description"}</T><textarea required maxLength="4000" value={description} onChange={e=>setDescription(e.target.value)}/></label><button disabled={a.busy}><T>{"Enregistrer"}</T></button></form></section><section className="card"><h2><T>{"Prix et publication"}</T></h2><form onSubmit={e=>{e.preventDefault();change('price','PATCH',{cents:Number(cents),currency:d.data.currency})}}><label><T>{"Centimes"}</T> ({d.data.currency})<input required type="number" min="1" step="1" value={cents} onChange={e=>setCents(e.target.value)}/></label><button disabled={a.busy}><T>{"Modifier le prix"}</T></button></form><p className="row"><T>{'Statut :'}</T> <StatusBadge status={d.data.status}/></p><div className="row"><button className="danger" disabled={a.busy||d.data.status==='archived'} onClick={()=>{if(confirm(t('Archiver ce produit ?')))change('archive','POST')}}><T>{"Archiver"}</T></button></div><Link to={'/inventory/'+id}><T>{"Gérer le stock →"}</T></Link></section><Lifecycle key={"lifecycle:"+id} id={id} call={call} onChange={d.refresh}/></div>},{id:"classification",content:<div className="grid"><ProductTaxonomy id={id} call={call}/><ProductVariants key={id} product={{...d.data,id}} call={call}/></div>},{id:"content",content:<div className="grid"><ProductContent key={id} id={id} call={call}/><ProductMedia key={"media:"+id} id={id} call={call}/></div>},{id:"relations",content:<div className="grid"><ProductBundle key={"bundle:"+id} id={id} call={call}/></div>},{id:"pricing",content:<div className="grid"><Pricing key={"pricing:"+id} id={id} currency={d.data.currency} call={call}/><Tiers key={"tiers:"+id} id={id} currency={d.data.currency} call={call}/></div>} ]}/>}</>}
function Inventory(){
 const {t}=useLocale(),navigate=useNavigate();
 const [id,setId]=useState(''),[page,setPage]=useState(1),[limit,setLimit]=useState(25),[search,setSearch]=useState(''),[query,setQuery]=useState(''),[open,setOpen]=useState(false),[filter,setFilter]=useState(''),[sort,setSort]=useState({key:'name',direction:'asc'});
 useEffect(()=>{const timer=setTimeout(()=>{setQuery(search.trim());setPage(1)},300);return()=>clearTimeout(timer)},[search]);
 const params=new URLSearchParams({page:String(page),limit:String(limit),sort:sort.direction==='desc'?'name_desc':'name',...(filter?{status:filter}:{}),...(query?{q:query}:{})});
 const d=useData(catalog+(query?'/search?':'/page?')+params);
 useEffect(()=>{if(d.data){const last=Math.max(1,Math.min(Math.floor(10000/limit),Math.ceil(d.data.total/limit)));if(page>last)setPage(last)}},[d.data,page,limit]);
 return <>
 <Modal open={open} onClose={()=>setOpen(false)} title="Ouvrir le stock"><form onSubmit={e=>{e.preventDefault();if(id){setOpen(false);navigate('/inventory/'+encodeURIComponent(id))}}}><ProductPicker call={call} value={id} onChange={setId} required/><Button type="submit" disabled={!id} className="bw-admin-action" title={t('Ouvrir le stock')} aria-label={t('Ouvrir le stock')} ><AdminPackageOpen size={17} aria-hidden="true"/></Button></form></Modal>
 <section className="card bw-catalog-list">
<PageHeader title="Inventaire" description="Consultez les produits et pilotez les niveaux de stock." actions={<Button onClick={()=>setOpen(true)} className="bw-admin-action" title={t('Ouvrir le stock')} aria-label={t('Ouvrir le stock')} ><AdminPackageOpen size={17} aria-hidden="true"/></Button>}/>
<DataTable tableId="admin-inventory" selectable exportPage caption="Inventaire" rows={d.data?.items||[]} rowKey={x=>x.id} loading={!d.data&&!d.error} error={d.error} onRefresh={d.refresh} page={page} total={d.data?.total||0} pageSize={limit} maxPage={Math.floor(10000/limit)} onPageChange={setPage} onPageSizeChange={n=>{setLimit(n);setPage(1)}} sort={sort} onSort={v=>{setSort(v);setPage(1)}} toolbar={<><label>{t('Recherche')}<input type="search" maxLength={50} value={search} onChange={e=>setSearch(e.target.value)}/></label><label>{t('Statut')}<select value={filter} onChange={e=>{setFilter(e.target.value);setPage(1)}}><option value="">{t('Tous')}</option>{['draft','in_review','approved','published','suspended','archived'].map(v=><option key={v} value={v}>{t(v)}</option>)}</select></label><Button variant="secondary" onClick={()=>{setSearch('');setQuery('');setFilter('');setSort({key:'name',direction:'asc'});setPage(1)}} className="bw-admin-action" title={t('Réinitialiser')} aria-label={t('Réinitialiser')} ><AdminRotateCcw size={17} aria-hidden="true"/></Button></>} columns={[
 {key:'name',title:'Nom',sortKey:'name',hideable:false,exportValue:p=>p.name},
 {key:'sku',title:'SKU',exportValue:p=>p.sku},
 {key:'status',title:'Statut',exportValue:p=>p.status,render:p=><StatusBadge status={p.status}/>},
 {key:'actions',title:'Actions',hideable:false,render:p=><Link className="btn secondary bw-admin-action" to={'/inventory/'+encodeURIComponent(p.id)} title={t('Voir le stock →')} aria-label={t('Voir le stock →')} ><AdminEye size={17} aria-hidden="true"/></Link>}
 ]}/></section></>
}
function Stock(){const {id}=useParams(),d=useData(stock+id),product=useData(catalog+"/"+id),a=useAction(d.refresh);const [quantity,setQuantity]=useState(10),[reservation,setReservation]=useState('');const command=(path,method,body)=>a.run(()=>call(stock+id+path,{method,body}));return <><PageHeader eyebrow="LOGISTIQUE" title={product.data?.name||"Stock"} description={product.data?.sku||undefined} actions={<><Link className="btn secondary" to="/inventory"><T>{"← Inventaire"}</T></Link><Button variant="secondary" onClick={d.refresh}><T>{"Actualiser"}</T></Button></>}/><State {...d}/>{d.data&&<div className="grid">{['on_hand','reserved','available'].map((k,i)=><div className="card" key={k}><p><T>{['En stock','Réservé','Disponible'][i]}</T></p><h1>{d.data[k]}</h1></div>)}</div>}<div className="card"><h2><T>{"Opérations"}</T></h2>{a.feedback}<form onSubmit={e=>{e.preventDefault();command('/receive','POST',{quantity:Number(quantity)})}}><label><T>{"Quantité"}</T><input type="number" required min="1" step="1" value={quantity} onChange={e=>setQuantity(e.target.value)}/></label><button disabled={a.busy}><T>{"Réceptionner"}</T></button></form><form onSubmit={e=>{e.preventDefault();command('/reservations/'+encodeURIComponent(reservation),'PUT',{quantity:Number(quantity)})}}><label><T>{"UUID réservation"}</T><input required value={reservation} onChange={e=>setReservation(e.target.value)}/></label><div className="row"><button type="button" className="secondary" onClick={()=>setReservation(crypto.randomUUID())}><T>{"Générer UUID"}</T></button><button disabled={a.busy}><T>{"Réserver"}</T></button><button type="button" disabled={a.busy||!reservation} onClick={()=>command('/reservations/'+encodeURIComponent(reservation)+'/confirm','POST')}><T>{"Confirmer"}</T></button><button type="button" disabled={a.busy||!reservation} className="secondary" onClick={()=>command('/reservations/'+encodeURIComponent(reservation)+'/release','POST')}><T>{"Libérer"}</T></button></div></form></div></>}
function Suppliers(){const {t}=useLocale();const ask=usePremiumAlert();const [preview,setPreview]=useState(null);const [page,setPage]=useState(1),[limit,setLimit]=useState(25),[term,setTerm]=useState(''),[query,setQuery]=useState(''),[sort,setSort]=useState({key:'name',direction:'asc'});
useEffect(()=>{const timer=setTimeout(()=>{setQuery(term.trim());setPage(1)},300);return()=>clearTimeout(timer)},[term]);
const params=new URLSearchParams({page:String(page),limit:String(limit),q:query,sort:sort.key+(sort.direction==='desc'?'_desc':'')});
const d=useData(suppliers+'?'+params),a=useAction(d.refresh);
useEffect(()=>{if(d.data){const last=Math.max(1,Math.min(Math.floor(10000/limit),Math.ceil(d.data.total/limit)));if(page>last)setPage(last)}},[d.data,page,limit]);const empty={name:'',email:'',phone:''};const [open,setOpen]=useState(false),[edit,setEdit]=useState(null),[form,setForm]=useState(empty);return <><EntityDetailDrawer open={!!preview} onClose={()=>setPreview(null)} title="Fournisseurs" name={preview?.name} subtitle={preview?.email} fields={[{label:'Email',value:preview?.email},{label:'Téléphone',value:preview?.phone}]} actions={<Button variant="secondary" onClick={()=>setPreview(null)}>{t('Fermer')}</Button>}/><Modal open={open} onClose={()=>{if(!a.busy)setOpen(false)}} title={edit?'Modifier le fournisseur':'Nouveau fournisseur'}><form onSubmit={e=>{e.preventDefault();a.run(async()=>{await call(suppliers+(edit?'/'+edit:''),{method:edit?'PUT':'POST',body:{name:form.name,email:form.email||null,phone:form.phone||null}});setEdit(null);setForm(empty);setOpen(false)})}}>{['name','email','phone'].map((k,i)=><FormField key={k} label={['Nom','Email','Téléphone'][i]} required={k==='name'}><input type={k==='email'?'email':k==='phone'?'tel':'text'} value={form[k]} onChange={e=>setForm({...form,[k]:e.target.value})}/></FormField>)}<div className="row"><button disabled={a.busy}><T>{"Enregistrer"}</T></button><button type="button" className="secondary" disabled={a.busy} onClick={()=>setOpen(false)}><T>{"Annuler"}</T></button></div></form>{a.feedback}</Modal>{!open&&a.feedback}<section className="card">
<PageHeader eyebrow="PARTENAIRES" title="Fournisseurs" description="Centralisez les coordonnées et les informations de vos fournisseurs." actions={<Button onClick={()=>{setEdit(null);setForm(empty);setOpen(true)}} className="bw-admin-action" title={t('Nouveau fournisseur')} aria-label={t('Nouveau fournisseur')} ><AdminPlus size={17} aria-hidden="true"/></Button>}/>
<DataTable tableId="admin-suppliers" selectable exportPage caption="Fournisseurs" rows={d.data?.items||[]} rowKey={x=>x.id} loading={!d.data&&!d.error} error={d.error} onRefresh={d.refresh} page={page} total={d.data?.total||0} pageSize={limit} maxPage={Math.floor(10000/limit)} onPageChange={setPage} onPageSizeChange={n=>{setLimit(n);setPage(1)}} sort={sort} onSort={v=>{setSort(v);setPage(1)}} toolbar={<><label>{t('Recherche')}<input type="search" maxLength={100} value={term} onChange={e=>setTerm(e.target.value)}/></label><Button variant="secondary" onClick={()=>{setTerm('');setQuery('');setSort({key:'name',direction:'asc'});setPage(1)}} className="bw-admin-action" title={t('Réinitialiser')} aria-label={t('Réinitialiser')} ><AdminRotateCcw size={17} aria-hidden="true"/></Button></>} columns={[
{key:'name',title:'Nom',sortKey:'name',hideable:false,exportValue:x=>x.name,render:x=><span className="bw-entity-inline"><EntityAvatar name={x.name}/><span>{x.name}</span></span>},
{key:'email',title:'Email',sortKey:'email',exportValue:x=>x.email},
{key:'phone',title:'Téléphone',exportValue:x=>x.phone},
{key:'actions',title:'Actions',hideable:false,render:s=><div className="bw-catalog-row-actions"><IconButton icon={AdminEye} label={t("Détails")} size="sm" onClick={()=>setPreview(s)}/><IconButton icon={AdminPencil} label={t('Modifier')} size="sm" disabled={a.busy} onClick={()=>{setOpen(true);setEdit(s.id);setForm({name:s.name,email:s.email||'',phone:s.phone||''})}}/><IconButton icon={AdminTrash2} label={t('Supprimer')} variant="danger" size="sm" disabled={a.busy} onClick={async()=>{if(await ask({message:'Supprimer ce fournisseur ?',variant:'danger'}))a.run(()=>call(suppliers+'/'+s.id,{method:'DELETE'}))}}/></div>}
]}/></section></>}
function Users(){
 const {t}=useLocale();const [preview,setPreview]=useState(null);
 const [page,setPage]=useState(1),[limit,setLimit]=useState(25),[term,setTerm]=useState(''),[query,setQuery]=useState(''),[sort,setSort]=useState({key:'name',direction:'asc'});
 useEffect(()=>{const timer=setTimeout(()=>{setQuery(term.trim());setPage(1)},300);return()=>clearTimeout(timer)},[term]);
 const d=useData(profiles+'?'+new URLSearchParams({page:String(page),limit:String(limit),q:query,sort:sort.key+(sort.direction==='desc'?'_desc':'')}));
 useEffect(()=>{if(d.data){const last=Math.max(1,Math.min(Math.floor(10000/limit),Math.ceil(d.data.total/limit)));if(page>last)setPage(last)}},[d.data,page,limit]);
 return <>
 <EntityDetailDrawer open={!!preview} onClose={()=>setPreview(null)} title="Utilisateurs" name={preview?.display_name||preview?.email} fields={[{label:'Email',value:preview?.email}]} actions={preview&&<Link className="btn" onClick={()=>setPreview(null)} to={'/users/'+encodeURIComponent(preview.id)}>{t('Détails')}</Link>}/>
 <section className="card">
<PageHeader eyebrow="IDENTITÉS" title="Utilisateurs" description="Consultez les profils applicatifs. Les comptes, rôles et mots de passe restent gérés dans Keycloak." actions={<a className="btn bw-admin-action" href={(import.meta.env.VITE_KEYCLOAK_URL || "http://localhost:8081")+"/admin/master/console/#/bro-world/users"} target="_blank" rel="noreferrer" title={t('Ouvrir Keycloak ↗')} aria-label={t('Ouvrir Keycloak ↗')} ><AdminExternalLink size={17} aria-hidden="true"/></a>}/>
<DataTable tableId="admin-users" caption="Utilisateurs" rows={d.data?.items||[]} rowKey={x=>x.id} loading={!d.data&&!d.error} error={d.error} onRefresh={d.refresh} page={page} total={d.data?.total||0} pageSize={limit} maxPage={Math.floor(10000/limit)} onPageChange={setPage} onPageSizeChange={n=>{setLimit(n);setPage(1)}} sort={sort} onSort={v=>{setSort(v);setPage(1)}} toolbar={<><label>{t('Recherche')}<input type="search" maxLength={100} value={term} onChange={e=>setTerm(e.target.value)}/></label><Button variant="secondary" onClick={()=>{setTerm('');setQuery('');setSort({key:'name',direction:'asc'});setPage(1)}} className="bw-admin-action" title={t('Réinitialiser')} aria-label={t('Réinitialiser')} ><AdminRotateCcw size={17} aria-hidden="true"/></Button></>} columns={[
 {key:'display_name',title:'Nom',sortKey:'name',hideable:false,render:x=><span className="bw-user-identity"><EntityAvatar name={x.display_name||x.email}/><Link to={'/users/'+encodeURIComponent(x.id)}>{x.display_name||x.email||'—'}</Link></span>},
 {key:'email',title:'Email',sortKey:'email',render:x=>x.email||'—'},{key:'actions',title:'Actions',hideable:false,render:x=><IconButton icon={AdminEye} label={t('Détails')} size="sm" onClick={()=>setPreview(x)}/>}
 ]}/></section></>
}
function UserDetail(){
 const {id}=useParams();
 const {t}=useLocale();
 const d=useData(profiles+'/'+encodeURIComponent(id));
 return <section className="card"><PageHeader eyebrow="IDENTITÉS" title={d.data?.display_name||t('Utilisateurs')} actions={<Link className="btn secondary" to="/users">{t('Utilisateurs')}</Link>}/><State data={d.data} error={d.error}/>{d.data&&<div className="bw-user-detail"><div className="bw-user-identity"><span className="bw-user-avatar">{(d.data.display_name||'?').trim().split(/\s+/).slice(0,2).map(x=>x[0]?.toUpperCase()).join('')}</span><strong>{d.data.display_name||'—'}</strong></div><dl><dt>{t('Email')}</dt><dd>{d.data.email||'—'}</dd></dl><TechnicalReference id={d.data.id}/></div>}</section>;
}
function CommerceList({type}){const {t,locale}=useLocale();
  const isOrder=type==='orders';
  const [query,setQuery]=useState(''),[term,setTerm]=useState(''),[status,setStatus]=useState(''),[currency,setCurrency]=useState(''),[page,setPage]=useState(1),[pageSize,setPageSize]=useState(25),[sort,setSort]=useState({key:'created',direction:'desc'}),[selected,setSelected]=useState(null);
  useEffect(()=>{const timer=setTimeout(()=>{setTerm(query.trim());setPage(1)},300);return()=>clearTimeout(timer)},[query]);
  const params=new URLSearchParams({page:String(page),limit:String(pageSize),sort:sort.key+(sort.direction==='desc'?'_desc':''),...(term?{q:term}:{}),...(status?{status}:{}),...(currency?{currency}:{})});
  const d=useData('/api/'+type+'/admin'+(isOrder?'?'+params:''));
  useEffect(()=>{if(d.data&&isOrder){const last=Math.max(1,Math.min(Math.floor(10000/pageSize),Math.ceil(d.data.total/pageSize)));if(page>last)setPage(last)}},[d.data,page,pageSize,isOrder]);
  const detail=useData(isOrder&&selected?.id?'/api/orders/admin/'+encodeURIComponent(selected.id):null);
  const paymentDetail=useData(isOrder&&selected?.id?'/api/payments/admin/'+encodeURIComponent(selected.id):null);
  const [refundCents,setRefundCents]=useState(''),[refundBusy,setRefundBusy]=useState(false),[refundError,setRefundError]=useState(''),[refundMessage,setRefundMessage]=useState(''),[refundKey,setRefundKey]=useState(()=>crypto.randomUUID());
  const [cancelReason,setCancelReason]=useState(''),[cancelBusy,setCancelBusy]=useState(false),[cancelError,setCancelError]=useState(''),[cancelMessage,setCancelMessage]=useState('');
  const [shipmentCarrier,setShipmentCarrier]=useState(''),[shipmentTracking,setShipmentTracking]=useState(''),[shipmentBusy,setShipmentBusy]=useState(false),[shipmentError,setShipmentError]=useState(''),[shipmentMessage,setShipmentMessage]=useState('');

  const detailRecord=isOrder?detail.data:selected;
  const submitCancellation=async()=>{
    if(cancelBusy||!selected)return;
    if(cancelReason.trim().length<5){setCancelError('Indiquez un motif de 5 caractères minimum.');return;}
    if(!confirm('Confirmer l’annulation de cette commande en attente ? Le coupon sera libéré.'))return;
    setCancelBusy(true);setCancelError('');setCancelMessage('');
    try{
      await call('/api/orders/admin/'+encodeURIComponent(selected.id)+'/cancel',{method:'POST',body:{reason:cancelReason.trim()}});
      setCancelMessage('Commande annulée. Le journal d’audit a été actualisé.');
      setCancelReason('');
      detail.refresh();d.refresh();
    }catch(error){setCancelError(error.message);}
    finally{setCancelBusy(false);}
  };
  useEffect(()=>{if(paymentDetail.data){const remaining=Math.max(0,Number(paymentDetail.data.captured_cents)-Number(paymentDetail.data.refunded_cents));setRefundCents(String(remaining));}},[paymentDetail.data?.order_id,paymentDetail.data?.version]);
  const submitRefund=async()=>{
    if(refundBusy||!selected)return;
    const remaining=Number(paymentDetail.data?.captured_cents)-Number(paymentDetail.data?.refunded_cents);
    const amount=refundCents===''?remaining:Number(refundCents);
    if(!Number.isSafeInteger(amount)||amount<1||amount>remaining){setRefundError('Saisissez un montant valide dans la limite du solde remboursable.');return;}
    if(!confirm('Confirmer le remboursement de '+money({cents:amount,currency:paymentDetail.data.currency})+' ?'))return;
    setRefundBusy(true);setRefundError('');setRefundMessage('');
    try{
      await call('/api/payments/admin/'+encodeURIComponent(selected.id)+'/refund',{method:'POST',body:{cents:amount},headers:{'Idempotency-Key':refundKey}});
      setRefundMessage('Remboursement enregistré.');
      setRefundKey(crypto.randomUUID());
      paymentDetail.refresh();
      detail.refresh();
      d.refresh();
    }catch(error){setRefundError(error.message);}
    finally{setRefundBusy(false);}
  };
  useEffect(()=>{if(detail.data){setShipmentCarrier(detail.data.carrier||'');setShipmentTracking(detail.data.tracking_number||'')}},[detail.data?.id,detail.data?.shipment_status,detail.data?.carrier,detail.data?.tracking_number]);
  const submitShipment=async()=>{
    if(shipmentBusy||!selected)return;
    const current=detailRecord?.shipment_status||null;
    const next=current===null?'preparing':current==='preparing'?'shipped':current==='shipped'?'delivered':null;
    if(!next)return;
    if(next==='shipped'&&(!shipmentCarrier.trim()||!shipmentTracking.trim())){setShipmentError('Le transporteur et le numéro de suivi sont obligatoires.');return;}
    if(!confirm(next==='preparing'?'Démarrer la préparation de cette commande ?':next==='shipped'?'Confirmer l’expédition de cette commande ?':'Confirmer la livraison de cette commande ?'))return;
    setShipmentBusy(true);setShipmentError('');setShipmentMessage('');
    try{
      await call('/api/orders/admin/'+encodeURIComponent(selected.id)+'/shipment',{method:'POST',body:{status:next,carrier:shipmentCarrier.trim()||null,tracking_number:shipmentTracking.trim()||null}});
      setShipmentMessage(next==='preparing'?'Préparation démarrée.':next==='shipped'?'Expédition enregistrée.':'Livraison confirmée.');
      detail.refresh();d.refresh();
    }catch(error){setShipmentError(error.message);}
    finally{setShipmentBusy(false);}
  };
  const rows=Array.isArray(d.data?.items)?d.data.items:[];
  const statuses=[...new Set([...rows.map(x=>x.status),...(status?[status]:[]),'pending','paid','cancelled'])].filter(Boolean).sort();
  const operationBusy=refundBusy||cancelBusy||shipmentBusy;
  const dateLabel=value=>{if(!value)return '—';const date=new Date(value);return Number.isNaN(date.getTime())?String(value):date.toLocaleString(document.documentElement.lang||'en',{dateStyle:'medium',timeStyle:'short'});};
  const fieldLabel=key=>key.replace(/_/g,' ').replace(/\b\w/g,c=>c.toUpperCase());
  const formatValue=value=>value===null||value===undefined?'—':typeof value==='object'?JSON.stringify(value,null,2):String(value);
  return <section className="bw-orders-page">
    <PageHeader eyebrow={isOrder?"COMMERCE / ORDER OPERATIONS":"COMMERCE / PAYMENT OPERATIONS"} title={isOrder?"Commandes":"Paiements"}/>
    <OrderOverviewMetrics rows={rows} loaded={!!d.data}/>
    <section className="card bw-orders-table-card">
<DataTable tableId="admin-orders-v2" selectable exportPage caption="Commandes" rows={rows} rowKey={x=>x.id||x.order_id} loading={!d.data&&!d.error} error={d.error} onRefresh={operationBusy?undefined:d.refresh} page={page} total={d.data?.total||0} pageSize={pageSize} maxPage={Math.floor(10000/pageSize)} onPageChange={setPage} onPageSizeChange={n=>{setPageSize(n);setPage(1)}} sort={sort} onSort={v=>{setSort(v);setPage(1)}} toolbar={<div className="bw-orders-filters">
       <label>{t('Référence')}<input type="search" maxLength={36} value={query} onChange={e=>setQuery(e.target.value)} placeholder={t('Référence')}/></label>
       <label>{t('Statut')}<select value={status} onChange={e=>{setStatus(e.target.value);setPage(1)}}><option value="">{t('Tous les statuts')}</option>{statuses.map(v=><option key={v} value={v}>{t(v)}</option>)}</select></label>
       <label>{t('Devise')}<select value={currency} onChange={e=>{setCurrency(e.target.value);if(!e.target.value&&sort.key==='amount')setSort({key:'created',direction:'desc'});setPage(1)}}><option value="">{t('Toutes les devises')}</option>{['EUR','USD','GBP'].map(v=><option key={v} value={v}>{v}</option>)}</select></label>
       <Button variant="secondary" onClick={()=>{setQuery('');setTerm('');setStatus('');setCurrency('');setSort({key:'created',direction:'desc'});setPage(1)}} className="bw-admin-action" title={t('Réinitialiser')} aria-label={t('Réinitialiser')} ><AdminRotateCcw size={17} aria-hidden="true"/></Button>
      </div>} columns={[
      {key:'id',title:'Référence',hideable:false,exportValue:x=>x.id,render:x=><OrderReference call={call} row={x} kind="order"/>},
      {key:'customer',title:'Client',render:x=><CustomerReference call={call} row={x}/>},
      {key:'amount',title:'Montant',sortKey:currency?'amount':undefined,exportValue:x=>Number(x.cents)/100+' '+x.currency,render:x=><span className="bw-order-amount">{money(x)}</span>},
      {key:'status',title:'Statut',sortKey:'status',exportValue:x=>x.status,render:x=><StatusBadge status={x.status}/>},
      {key:'created_at',title:'Date',sortKey:'created',exportValue:x=>x.created_at,render:x=>dateLabel(x.created_at)},
      {key:'actions',title:'Actions',hideable:false,render:item=><Button size="sm" variant="secondary" disabled={operationBusy} onClick={()=>{setSelected(item);setShipmentError('');setShipmentMessage('');setRefundCents('');setRefundError('');setRefundMessage('');setRefundKey(crypto.randomUUID());setCancelReason('');setCancelError('');setCancelMessage('')}} className="bw-admin-action" title={t('Détails')} aria-label={t('Détails')} ><AdminEye size={17} aria-hidden="true"/></Button>}
      ]}/></section>
        {selected&&<Modal open wide className="bw-order-modal" closeDisabled={operationBusy} title={isOrder?"Détail de la commande":"Détail du paiement"} onClose={()=>{if(!operationBusy)setSelected(null)}}><div className="bw-commerce-detail bw-order-detail">
          <div className="bw-order-detail-reference"><OrderReference call={call} row={detailRecord||selected} kind={isOrder?'order':'payment'}/></div>
          {isOrder&&<State data={detail.data} error={detail.error}/>}
          {detailRecord&&<><div className="commerce-detail__summary"><span><T>{"Statut actuel"}</T></span><StatusBadge status={detailRecord.status}/><strong>{money(detailRecord)}</strong><small>{t('Créée le')} {dateLabel(detailRecord.created_at)}</small></div>
<CommerceDetailSections key={selected.id} sections={[{id:"overview",content:<>          {isOrder&&Array.isArray(detailRecord.items)&&<section className="commerce-order-section"><div className="commerce-section-heading"><div><h3><T>{"Articles commandés"}</T></h3><p>{t('order.lines',{count:detailRecord.items.length})}</p></div><strong>{money(detailRecord)}</strong></div><div className="commerce-line-items">{detailRecord.items.map((line,index)=><article className="commerce-line-item" key={line.id||index}><div><strong><ProductReference call={call} id={line.id} name={line.name} sku={line.sku}/></strong><small>{line.sku||t('Produit')} · {t('Qté')} {line.quantity??'—'}</small></div><div><strong>{Number.isFinite(Number(line.cents))?money({cents:Number(line.cents)*Number(line.quantity||1),currency:detailRecord.currency}):'—'}</strong><small>{Number.isFinite(Number(line.cents))?money({cents:Number(line.cents),currency:detailRecord.currency})+' / '+t('unité'):''}</small></div></article>)}</div></section>}
          {isOrder&&detailRecord.shipping&&<section className="commerce-order-section"><h3><T>{"Adresse de livraison"}</T></h3><div className="commerce-shipping-card">{Object.entries(detailRecord.shipping).filter(([,value])=>value!==null&&value!==undefined&&value!=='').map(([key,value])=><span key={key}><small>{fieldLabel(key)}</small><strong>{String(value)}</strong></span>)}</div></section>}
          {isOrder&&Array.isArray(detailRecord.steps)&&<section className="commerce-order-section"><div className="commerce-section-heading"><div><h3><T>{"Réservations de stock"}</T></h3><p><T>{"État réel des étapes de réservation retournées par le service"}</T></p></div><strong>{detailRecord.steps.filter(step=>step.status==='confirmed').length}/{detailRecord.steps.length}</strong></div><div className="commerce-stock-steps">{detailRecord.steps.map(step=><div className="commerce-stock-step" key={step.product_id}><ProductReference call={call} id={step.product_id} name={detailRecord.items?.find(x=>x.id===step.product_id)?.name}/><span>{t('Quantité :')} {step.quantity}</span><StatusBadge status={step.status}/></div>)}</div></section>}
          <h3><T>{"Informations complémentaires"}</T></h3>
          <dl className="commerce-detail__fields">{['carrier','tracking_number','shipment_status','payment_choice','last_error'].filter(key=>detailRecord[key]!=null).map(key=><div key={key}><dt>{t(fieldLabel(key))}</dt><dd>{t(formatValue(detailRecord[key]))}</dd></div>)}</dl><TechnicalReference id={detailRecord.id||detailRecord.order_id}/>
          {isOrder&&detailRecord.status==='pending'&&<section className="commerce-cancel-panel"><h3><T>{"Annuler la commande"}</T></h3><p><T>{"Disponible uniquement avant le démarrage des réservations de stock. Les commandes déjà engagées nécessitent une compensation métier."}</T></p><form onSubmit={event=>{event.preventDefault();submitCancellation()}}><label><T>{"Motif obligatoire"}</T><textarea minLength="5" maxLength="255" rows="3" value={cancelReason} onChange={event=>setCancelReason(event.target.value)} placeholder={t("Ex. Demande du client avant préparation")}/></label><Button type="submit" variant="danger" disabled={cancelBusy||cancelReason.trim().length<5}><T>{"Annuler la commande"}</T></Button>{cancelMessage&&<p className="notice" role="status">{t(cancelMessage)}</p>}{cancelError&&<p className="error" role="alert">{t(cancelError)}</p>}</form></section>}
</>},{id:"payment",content:<>          {isOrder&&<section className="commerce-payment-panel"><h3><T>{"Paiement"}</T></h3><State data={paymentDetail.data} error={paymentDetail.error}/>{paymentDetail.data&&<>
            <div className="commerce-payment-metrics"><span><T>{"État"}</T> <StatusBadge status={paymentDetail.data.status}/></span><span><T>{"Capturé"}</T> <strong>{money({cents:paymentDetail.data.captured_cents,currency:paymentDetail.data.currency})}</strong></span><span><T>{"Remboursé"}</T> <strong>{money({cents:paymentDetail.data.refunded_cents,currency:paymentDetail.data.currency})}</strong></span></div>
            {['captured','partially_refunded'].includes(paymentDetail.data.status)&&Number(paymentDetail.data.captured_cents)>Number(paymentDetail.data.refunded_cents)&&<form className="commerce-refund-form" onSubmit={event=>{event.preventDefault();submitRefund()}}>
              <label><T>{"Montant à rembourser (centimes)"}</T><input type="number" min="1" max={Number(paymentDetail.data.captured_cents)-Number(paymentDetail.data.refunded_cents)} step="1" value={refundCents} onChange={event=>{setRefundCents(event.target.value);setRefundKey(crypto.randomUUID())}}/></label>
              <Button type="submit" disabled={refundBusy||!refundCents}><T>{"Rembourser"}</T></Button>
              {refundMessage&&<p className="notice" role="status">{t(refundMessage)}</p>}{refundError&&<p className="error" role="alert">{t(refundError)}</p>}
            </form>}
            <h4><T>{"Journal du paiement"}</T></h4>{paymentDetail.data.history?.length?<ol className="commerce-history">{paymentDetail.data.history.map(event=><li key={event.version}><StatusBadge status={event.status}/><span>{dateLabel(event.occurred_at)} · {event.cents>0?money({cents:event.cents,currency:paymentDetail.data.currency}):'—'} · {t('version')} {event.version}</span></li>)}</ol>:<p className="dashboard-footnote"><T>{"Aucun événement de paiement enregistré."}</T></p>}
          </>}</section>}
</>},{id:"shipping",content:<>          {isOrder&&detailRecord.status==='paid'&&<section className="commerce-shipment-panel"><div className="commerce-section-heading"><div><h3><T>{"Préparation & expédition"}</T></h3><p><T>{"Workflow logistique manuel avec historique horodaté."}</T></p></div><StatusBadge status={detailRecord.shipment_status||'à préparer'}/></div>
            <div className="commerce-shipment-fields"><label><T>{"Transporteur"}</T><input maxLength="80" value={shipmentCarrier} onChange={event=>setShipmentCarrier(event.target.value)} placeholder="DHL, DPD, UPS…"/></label><label><T>{"Numéro de suivi"}</T><input maxLength="120" value={shipmentTracking} onChange={event=>setShipmentTracking(event.target.value)} placeholder={t("Référence de suivi")}/></label></div>
            <div className="commerce-shipment-actions"><Button disabled={shipmentBusy||detailRecord.shipment_status==='delivered'} onClick={submitShipment}>{t(shipmentBusy?'Enregistrement…':!detailRecord.shipment_status?'Démarrer la préparation':detailRecord.shipment_status==='preparing'?'Confirmer l’expédition':'Confirmer la livraison')}</Button>{detailRecord.shipped_at&&<span>{t('Expédiée le')} {dateLabel(detailRecord.shipped_at)}</span>}{detailRecord.delivered_at&&<span>{t('Livrée le')} {dateLabel(detailRecord.delivered_at)}</span>}</div>
            {detailRecord.tracking_url&&<a className="commerce-tracking-link" href={detailRecord.tracking_url} target="_blank" rel="noopener noreferrer"><T>{"Ouvrir le suivi chez le transporteur ↗"}</T></a>}
            {shipmentMessage&&<p className="notice" role="status">{t(shipmentMessage)}</p>}{shipmentError&&<p className="error" role="alert">{t(shipmentError)}</p>}
            {detailRecord.shipment_history?.length?<ol className="commerce-history">{detailRecord.shipment_history.map((event,index)=><li key={event.id||index}><strong>{t(event.from_status||'Création')} → {t(event.to_status)}</strong><span>{dateLabel(event.created_at)} · {event.carrier||t('Transporteur non renseigné')}{event.tracking_number?' · '+event.tracking_number:''}</span></li>)}</ol>:<p className="dashboard-footnote"><T>{"Aucun événement logistique pour le moment."}</T></p>}
            {detailRecord.shipment_events?.length>0&&<><h4 className="commerce-subheading"><T>{"Flux d’événements"}</T></h4><ol className="commerce-history">{detailRecord.shipment_events.map(event=><li key={event.id}><strong>{event.event_type} · {event.processing_status}</strong><span>{dateLabel(event.occurred_at)} · {t('reçu')} {dateLabel(event.received_at)} · {t('source')} {event.source}</span>{event.processing_error&&<p className="error">{event.processing_error}</p>}</li>)}</ol></>}
          </section>}
</>},{id:"history",content:<>          {isOrder&&<><h3><T>{"Journal des statuts"}</T></h3>{detailRecord.status_history?.length?<ol className="commerce-history commerce-status-history">{detailRecord.status_history.map((event,index)=><li key={event.id||index}><strong>{t(event.from_status||'Création')} → {t(event.to_status)}</strong><span>{dateLabel(event.created_at)} · {t(event.actor_type==='admin'?'Administrateur':'Système')}</span>{event.reason&&<p>{event.reason}</p>}</li>)}</ol>:<p className="dashboard-footnote"><T>{"Aucun changement de statut enregistré."}</T></p>}</>}
          {isOrder&&<><h3><T>{"Historique des paiements"}</T></h3>{detailRecord.payment_history?.length?<ol className="commerce-history">{detailRecord.payment_history.map(event=><li key={event.event_id||event.aggregate_version}><strong>{t(event.status||event.type||'Événement')}</strong><span>{dateLabel(event.occurred_at)} · {t('version')} {event.aggregate_version??'—'}</span></li>)}</ol>:<p className="dashboard-footnote"><T>{"Aucun événement de paiement reçu pour cette commande."}</T></p>}</>}
</>}]}/>
          <p className="dashboard-footnote"><T>{"Les transitions disponibles sont contrôlées par les règles métier du service. Chaque changement administratif est tracé."}</T></p></>}
        </div></Modal>}
      <p className="commerce-api-note">{t('Les compteurs reflètent les éléments renvoyés par les API au chargement.')}</p>
  </section>;
}
function Dashboard(){const {t,locale}=useLocale();
  const products=useData(catalog+'/page?page=1&limit=20');
  const orders=useData('/api/orders/admin?limit=20');
  const payments=useData('/api/payments/admin?limit=20&offset=0');
  const users=useData(profiles+'?page=1');
  const modules=[['Produits','products','Cycle de vie du catalogue'],['Inventaire','inventory','Stocks et réservations'],['Utilisateurs','users','Profils et identités'],['Fournisseurs','suppliers','Annuaire fournisseurs'],['Catégories','categories','Arborescence du catalogue'],['Marques','brands','Gestion des marques'],['Attributs','attributes','Groupes, options et variantes'],['Avis clients','reviews','Modération des commentaires'],['Coupons','coupons','Codes promotionnels'],['Commandes','orders','Suivi des commandes'],['Paiements','payments','Autorisations simulées'],['admin.billing.title','billing','admin.billing.description'],['admin.returns.title','returns','admin.returns.description'],['Blog & CMS','blog','Pages éditoriales'],['Configuration','configuration','Identité, contact et thèmes']];
  const rows=Array.isArray(orders.data?.items)?orders.data.items:[];
  const paymentRows=Array.isArray(payments.data?.items)?payments.data.items:[];
  const productRows=Array.isArray(products.data?.items)?products.data.items:[];
  const userRows=Array.isArray(users.data?.items)?users.data.items:[];
  const statusCounts=rows.reduce((acc,item)=>{const key=String(item.status||'inconnu').toLowerCase();acc[key]=(acc[key]||0)+1;return acc;},{});
  const resources=[products,orders,payments,users];
  const errors=resources.filter(resource=>resource.error).length;
  const loading=resources.some(resource=>!resource.data&&!resource.error);
  const number=new Intl.NumberFormat(locale);
  const count=value=>value==null?'—':number.format(value);
  const refreshAll=()=>{products.refresh();orders.refresh();payments.refresh();users.refresh()};
  const dateLabel=value=>{if(!value)return 'Date indisponible';const date=new Date(value);return Number.isNaN(date.getTime())?String(value):date.toLocaleString(document.documentElement.lang||'en',{dateStyle:'medium',timeStyle:'short'});};
  return <>
    <PageHeader eyebrow="BRO WORLD / OPERATIONS" title="Command Center" description="Vue opérationnelle du catalogue, des commandes, des paiements et des identités." actions={<Button variant="secondary" disabled={loading} onClick={refreshAll}><RefreshCw size={16} className={loading?"bw-admin-spin":undefined} aria-hidden="true"/>{t("Actualiser")}</Button>}/>
    <div className="dashboard-context" data-state={errors?'error':loading?'loading':'ready'} role="status">{errors?<AlertCircle size={16} aria-hidden="true"/>:loading?<RefreshCw size={16} className="bw-admin-spin" aria-hidden="true"/>:<CheckCircle2 size={16} aria-hidden="true"/>}<span>{t(errors?'admin.dashboard.partial':loading?'Chargement…':'admin.dashboard.loaded')}</span><span className="dashboard-context__note"><T>{"Les compteurs reflètent les éléments renvoyés par les API au chargement."}</T></span></div>
    <div className="dashboard-kpis">
      <article className="dashboard-kpi"><div className="dashboard-kpi__top"><span><T>{"Catalogue"}</T></span><span className="dashboard-kpi__icon"><ModuleIcon path="/products" size={20}/></span></div><strong>{count(products.data?.total??(products.data?productRows.length:null))}</strong><p>{t(products.data?'Produits au total':'Chargement du catalogue')}</p><Link to="/products"><T>{"Gérer les produits →"}</T></Link></article>
      <article className="dashboard-kpi"><div className="dashboard-kpi__top"><span><T>{"Commandes"}</T></span><span className="dashboard-kpi__icon"><ModuleIcon path="/orders" size={20}/></span></div><strong>{count(orders.data?.total??null)}</strong><p>{t(orders.data?'Commandes au total':'Chargement des commandes')}</p><Link to="/orders"><T>{"Suivre les commandes →"}</T></Link></article>
      <article className="dashboard-kpi"><div className="dashboard-kpi__top"><span><T>{"Paiements"}</T></span><span className="dashboard-kpi__icon"><ModuleIcon path="/payments" size={20}/></span></div><strong>{count(payments.data?paymentRows.length:null)}</strong><p>{t(payments.data?'Opérations retournées par le service':'Chargement des paiements')}</p><Link to="/payments"><T>{"Voir les paiements →"}</T></Link></article>
      <article className="dashboard-kpi"><div className="dashboard-kpi__top"><span><T>{"Utilisateurs"}</T></span><span className="dashboard-kpi__icon"><ModuleIcon path="/users" size={20}/></span></div><strong>{count(users.data?.total??(users.data?userRows.length:null))}</strong><p>{t(users.data?'Profils au total':'Chargement des profils')}</p><Link to="/users"><T>{"Consulter les profils →"}</T></Link></article>
    </div>
    <div className="dashboard-panels">
      <section className="card dashboard-panel"><div className="dashboard-panel__heading"><div><p className="ui-page-header__eyebrow"><T>{"ACTIVITÉ COMMERCE"}</T></p><h2><T>{"Commandes récentes"}</T></h2></div><Link className="module-link" to="/orders"><T>{"Tout voir →"}</T></Link></div>
        <State data={orders.data} error={orders.error}/>{orders.data&&rows.length===0&&<p className="muted"><T>{"Aucune commande retournée pour le moment."}</T></p>}
        {rows.slice(0,6).map((item,index)=><div className="dashboard-activity" key={item.id||item.order_id||index}><div className="dashboard-activity__mark"><ModuleIcon path="/orders"/></div><div className="dashboard-activity__main"><strong><OrderReference call={call} row={item}/></strong><small>{dateLabel(item.created_at)}</small></div><div className="dashboard-activity__end"><StatusBadge status={item.status}/><strong>{money(item)}</strong></div></div>)}
      </section>
      <section className="card dashboard-panel"><div className="dashboard-panel__heading"><div><p className="ui-page-header__eyebrow"><T>{"SUIVI FINANCIER"}</T></p><h2><T>{"État des paiements"}</T></h2></div><Link className="module-link" to="/payments"><T>{"Détails →"}</T></Link></div>
        <State data={payments.data} error={payments.error}/>{payments.data&&paymentRows.length===0&&<p className="muted"><T>{"Aucun paiement retourné pour le moment."}</T></p>}
        {paymentRows.slice(0,5).map((item,index)=><div className="dashboard-activity" key={item.id||item.order_id||index}><div className="dashboard-activity__mark dashboard-activity__mark--payment"><ModuleIcon path="/payments"/></div><div className="dashboard-activity__main"><strong><OrderReference call={call} row={item} kind='payment'/></strong><small>{dateLabel(item.created_at)}</small></div><div className="dashboard-activity__end"><StatusBadge status={item.status}/><strong>{money(item)}</strong></div></div>)}
      </section>
    </div>
    <div className="dashboard-panels dashboard-panels--lower">
      <section className="card dashboard-panel"><div className="dashboard-panel__heading"><div><p className="ui-page-header__eyebrow"><T>{"QUALITÉ DE SERVICE"}</T></p><h2><T>{"Répartition des commandes"}</T></h2></div></div>
        <State data={orders.data} error={orders.error}/>{orders.data&&rows.length===0&&<p className="muted"><T>{"Les statuts apparaîtront ici dès les premières commandes."}</T></p>}
        {Object.entries(statusCounts).sort((a,b)=>b[1]-a[1]).map(([status,count])=><div className="dashboard-status-row" key={status}><div><StatusBadge status={status}/><strong>{number.format(count)} · {number.format(Math.round(count/Math.max(1,rows.length)*100))}%</strong></div><div className="dashboard-status-track"><span style={{width:(count/Math.max(1,rows.length)*100)+'%'}}/></div></div>)}
        <p className="dashboard-footnote"><T>{"Répartition calculée sur les commandes renvoyées par le service, sans extrapolation."}</T></p>
      </section>
      <section className="card dashboard-panel"><div className="dashboard-panel__heading"><div><p className="ui-page-header__eyebrow"><T>{"ACCÈS RAPIDE"}</T></p><h2><T>{"Modules de gestion"}</T></h2></div></div><div className="dashboard-module-grid">{modules.map(([name,url,desc])=><Link className="dashboard-module" to={'/'+url} key={url}><span className="dashboard-module__icon" aria-hidden="true"><ModuleIcon path={"/"+url}/></span><span><strong>{t(name)}</strong><small>{t(desc)}</small></span><span className="dashboard-module__arrow">→</span></Link>)}</div></section>
    </div>
  </>;
}
const appRoutes=defineRoutes([
  {path:"/",render:()=>(<Dashboard/>)},
  {path:"/workspace",render:()=>(<Workspace call={call}/>)},
  {path:"/products",render:()=>(<Products/>)},
  {path:"/products/:id",render:()=>(<Product/>)},
  {path:"/inventory",render:()=>(<Inventory/>)},
  {path:"/inventory/:id",render:()=>(<Stock/>)},
  {path:"/users",render:()=>(<Users/>)},
  {path:"/users/:id",render:()=>(<UserDetail/>)},
  {path:"/suppliers",render:()=>(<Suppliers/>)},
  {path:"/calendar",render:()=>(<CalendarAdmin call={call}/>)},
  {path:"/sales",render:()=>(<SalesManager call={call}/>)},
  {path:"/coupons",render:()=>(<CouponAdmin call={call}/>)},
  {path:"/orders",render:()=>(<CommerceList key="orders" type="orders"/>)},
  {path:"/notifications",render:()=>(<Notifications call={call}/>)},
  {path:"/reporting",render:()=>(<Reporting call={call}/>)},
  {path:"/payments",render:()=>(<Payments call={call}/>)},
  {path:"/billing",render:()=>(<BillingAdmin call={call}/>)},
  {path:"/returns",render:()=>(<ReturnsAdmin call={call}/>)},
  {path:"/categories",render:()=>(<Taxonomy key="categories" type="categories" call={call}/>)},
  {path:"/brands",render:()=>(<Taxonomy key="brands" type="brands" call={call}/>)},
  {path:"/attributes",render:()=>(<Attributes call={call}/>)},
  {path:"/reviews",render:()=>(<Reviews call={call}/>)},
  {path:"/homepage",render:()=>(<HomepageAdmin call={call}/>)},
  {path:"/configuration",render:()=>(<ConfigurationAdmin call={call}/>)},
  {path:"/blog",render:()=>(<BlogAdmin call={call}/>)},
  {path:"/cms-media",render:()=>(<MediaAdmin call={call}/>)},
  {path:"/integrations",render:()=>(<IntegrationCenter call={call}/>)},
  {path:"/enterprise/:service",render:()=>(<EnterpriseAdmin call={call}/>)},
  {path:"*",render:()=>(<p><T>{"Page introuvable."}</T></p>)}
]);
validateModules(businessModules,appRoutes);
function App(){return <BrowserRouter basename="/admin"><ScrollToTop/><AdminShell/></BrowserRouter>}
function AdminShell(){const {t}=useLocale();const [navOpen,setNavOpen]=useState(false);const [collapsed,setCollapsed]=useState(()=>{try{return localStorage.getItem("bw-admin-nav-collapsed")==="true"}catch{return false}});useEffect(()=>{try{localStorage.setItem("bw-admin-nav-collapsed",String(collapsed))}catch{}},[collapsed]);return <div className="admin-shell" data-nav-open={navOpen} data-nav-collapsed={collapsed}><header className="bw-admin-header"><button type="button" className="bw-admin-menu secondary" aria-label={t("admin.navigation")} aria-expanded={navOpen} aria-controls="bw-admin-navigation" onClick={()=>setNavOpen(value=>!value)}><Menu size={20} aria-hidden="true"/></button><button type="button" className="secondary bw-admin-collapse" aria-label={t(collapsed?"admin.nav.expand":"admin.nav.collapse")} title={t(collapsed?"admin.nav.expand":"admin.nav.collapse")} aria-expanded={!collapsed} aria-controls="bw-admin-navigation" onClick={()=>setCollapsed(v=>!v)}>{collapsed?<PanelLeftOpen size={20}/>:<PanelLeftClose size={20}/>}</button><Link className="brand" to="/"><span className="brand-mark">B</span><span>Bro World <small><T>{"CONTROL CENTER"}</T></small></span></Link><nav><CommandPalette/><LanguageSelect/><ThemeToggle/><a className="bw-admin-shop-link" href="/"><ExternalLink size={16} aria-hidden="true"/><T>{"Shop ↗"}</T></a><button type="button" className="secondary bw-admin-logout" aria-label={t("Déconnexion")} title={t("Déconnexion")} onClick={()=>{resourceClient.clear();return kc.logout({redirectUri:location.origin+'/'})}}><LogOut size={18} aria-hidden="true"/></button></nav></header><main><AdminNavigation collapsed={collapsed} onExpand={()=>setCollapsed(false)} onNavigate={()=>setNavOpen(false)}/><section className="admin-content" data-scroll-container><RouteErrorBoundary><Suspense fallback={<TableSkeleton/>}><Routes>{appRoutes.map(({path,render})=><Route key={path} path={path} element={render()}/>)}</Routes></Suspense></RouteErrorBoundary></section></main></div>}
const root=createRoot(document.getElementById('root'));
root.render(<main><T>{"Connexion à Keycloak..."}</T></main>);
kc.init({locale:savedLocale(),onLoad:'login-required',pkceMethod:'S256',checkLoginIframe:false}).then(ok=>{if(!ok)return kc.login({locale:savedLocale()});if(!kc.hasRealmRole('platform.admin')){root.render(<main><h1><T>{"Accès refusé"}</T></h1><p><T>{"Le rôle platform.admin est requis."}</T></p><button onClick={()=>{resourceClient.clear();return kc.logout({redirectUri:location.origin+'/'})}}><T>{"Déconnexion"}</T></button></main>);return}root.render(<QueryClientProvider client={resourceClient}><LocaleProvider><ToastProvider><PremiumAlertProvider><App/></PremiumAlertProvider></ToastProvider></LocaleProvider></QueryClientProvider>)}).catch(e=>root.render(<main><h1><T>{"Connexion impossible"}</T></h1><p>{String(e)}</p><a href="/admin/"><T>{"Réessayer"}</T></a></main>));
