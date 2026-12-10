import {useStorefrontTheme} from './themes/context.jsx';
import {LuxuryCart} from './themes/luxury/Cart.jsx';
import {MarketplaceCart} from './themes/marketplace/Cart.jsx';
import {NextCart} from './themes/next/Cart.jsx';
import {LuxuryCheckout} from './themes/luxury/Checkout.jsx';
import {MarketplaceCheckout} from './themes/marketplace/Checkout.jsx';
import {NextCheckout} from './themes/next/Checkout.jsx';
import {useStockAvailability} from './stock-availability.js';
import {cartConsumption,stockRequirements,sellableQuantity} from './stock-model.js';
import {CheckoutStepper,SavedAddressSelector,QuantityControl} from './checkout-ui.jsx';
import {createAuthenticatedCall,keycloakConfig} from '../shared/platform/auth-client.js';
import {usePremiumAlert} from '../shared/components/PremiumAlert';
import {GiftCardPayment} from './gift-card-payment';
import {StoreSkeleton,ProductGridSkeleton} from './skeletons';
import {CartRecoveryConsent} from './cart-recovery-consent';
import {CartCampaigns} from './cart-campaigns';
import {OrderReturns} from './order-returns';
import {ShoppingBag,Trash2,Package,ArrowRight,Minus,Plus,CheckCircle2,XCircle,MapPin,CreditCard,ShieldCheck,FlaskConical,FileText,RefreshCw} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {savedLocale} from '../shared/i18n/index';
import {T} from '../shared/locale';
import React,{createContext,useContext,useState,useEffect,useRef} from 'react';
import {Link,useNavigate,useParams,useLocation} from 'react-router-dom';
import {Drawer} from '../shared/components/Drawer';
import {motion,useReducedMotion,useAnimationControls} from 'motion/react';
import {OrderProgress} from './OrderProgress';
import {useVisibleRefresh} from '../shared/hooks/useVisibleRefresh';
import './smart-storefront.css';
import Keycloak from 'keycloak-js';
import {api,money} from '../shared/api';
import {BrandLogoList,useBrandAssets} from '../shared/brand-logos';
import {IconButton} from '../shared/components/IconButton';
import {RadioCardGroup} from '../shared/components/RadioCardGroup';
import './order-payment.css';
const CartContext=createContext(null);
const CART='bro-world-cart-v1';
const readCart=(key=CART)=>{try{const v=JSON.parse(localStorage.getItem(key)||'[]');return Array.isArray(v)?v.filter(x=>x&&typeof x.id==='string'&&Number.isInteger(x.quantity)&&x.quantity>0&&x.quantity<=99&&['EUR','USD','GBP'].includes(x.currency)).slice(0,10):[]}catch{return []}};
const accountCartKey=account=>CART+':account:'+encodeURIComponent(account);
const cartSignature=items=>JSON.stringify(items.map(({id,quantity})=>({id,quantity})).sort((a,b)=>a.id.localeCompare(b.id)));
const readDirty=account=>{try{return localStorage.getItem(accountCartKey(account)+':dirty')==='1'}catch{return false}};
const saveAccountCart=(account,items,dirty)=>{try{localStorage.setItem(accountCartKey(account),JSON.stringify(items));localStorage.setItem(accountCartKey(account)+':dirty',dirty?'1':'0')}catch{}};
export function CommerceProvider({children}){
 const ask=usePremiumAlert();
 const [cart,setCart]=useState(readCart);
 const auth=useShopAuth();
 const [sync,setSync]=useState({phase:'loading',account:null}),[revision,setRevision]=useState(0);
 const syncState=useRef(null),latestCart=useRef(cart);latestCart.current=cart;
 const reloadRequested=useRef(false);
 const retry=async()=>{if(auth.account&&readDirty(auth.account)&&!await ask({title:'alert.unsaved.title',message:'Reload the server cart and discard unsynchronized local changes?',confirmLabel:'alert.discard'}))return;reloadRequested.current=true;setRevision(v=>v+1)};
 useEffect(()=>{if(auth.ready&&auth.account&&sync.account===auth.account&&['ready','error','conflict'].includes(sync.phase)){
  const state=syncState.current;
  saveAccountCart(auth.account,cart,sync.phase!=='ready'||!state||state.baseline!==cartSignature(cart));
 }},[cart,auth.ready,auth.account,sync.phase,sync.account]);
 useEffect(()=>{if(auth.ready&&!auth.account&&sync.phase==='guest')try{localStorage.setItem(CART,JSON.stringify(cart))}catch{}},[cart,auth.ready,auth.account,sync.phase]);
 useEffect(()=>{
  syncState.current=null;
  if(!auth.ready)return;
  if(!auth.account){setCart(readCart());setSync({phase:'guest',account:null});return}
  let alive=true;const c=new AbortController(),account=auth.account;
  const cached=readCart(accountCartKey(account)),dirty=readDirty(account),force=reloadRequested.current;reloadRequested.current=false;
  setSync({phase:'loading',account});setCart(cached);
  (async()=>{
   try{
    const row=await callForAccount(account,'/api/cart/me',{signal:c.signal});
    if(dirty&&!force){
     if(!alive)return;
     // Keep the unsynchronized account cart; never overwrite a remote version automatically.
     setSync({phase:'conflict',account,message:'Unsynchronized local cart'});
     return;
    }
    const products=await Promise.all(row.items.map(async item=>{
     const product=await api('/api/catalog/public/products/'+encodeURIComponent(item.id),{signal:c.signal});
     if(!product||product.id!==item.id||!['EUR','USD','GBP'].includes(product.currency)||!Number.isFinite(Number(product.cents)))throw new Error('Cart product unavailable');
     return {id:item.id,quantity:item.quantity,name:product.name,cents:Number(product.cents),currency:product.currency,thumbnail:product.thumbnail,bundle:product.bundle};
    }));
    if(!alive)return;
    const baseline=JSON.stringify(row.items.map(({id,quantity})=>({id,quantity})).sort((a,b)=>a.id.localeCompare(b.id)));
    syncState.current={account,version:row.version,baseline,pending:Promise.resolve(),blocked:false};
    saveAccountCart(account,products,false);setCart(products);setSync({phase:'ready',account});
   }catch(e){if(alive)setSync({phase:'error',account,message:e.message})}
  })();
  return()=>{alive=false;c.abort();syncState.current=null};
 },[auth.ready,auth.account,revision]);
 useEffect(()=>{
  const state=syncState.current;if(!state||state.blocked||state.account!==auth.account||sync.phase!=='ready')return;
  const items=cart.map(({id,quantity})=>({id,quantity})).sort((a,b)=>a.id.localeCompare(b.id)),key=JSON.stringify(items);
  const timer=setTimeout(()=>{state.pending=state.pending.then(async()=>{
   if(syncState.current!==state||state.blocked||state.baseline===key)return;
   try{const row=await callForAccount(state.account,'/api/cart/me',{method:'PUT',body:{items,version:state.version}});if(syncState.current===state){state.version=row.version;state.baseline=key;if(cartSignature(latestCart.current)===key)saveAccountCart(state.account,latestCart.current,false)}}
   catch(e){if(syncState.current===state){state.blocked=true;setSync({phase:e.status===409?'conflict':'error',account:state.account,message:e.message})}}
  })},350);
  return()=>clearTimeout(timer);
 },[cart,auth.account,sync.phase]);
 const editable=auth.ready&&sync.account===auth.account&&['guest','ready','error','conflict'].includes(sync.phase);
 // Hydrate legacy cart metadata without changing quantities or the server cart version.
 const missingBundleIds=editable?cart.filter(x=>!Object.hasOwn(x,'bundle')).map(x=>x.id).sort().join(','):'';
 useEffect(()=>{
  if(!missingBundleIds)return;
  const controller=new AbortController();let alive=true;
  api('/api/catalog/public/products/batch?ids='+encodeURIComponent(missingBundleIds),{signal:controller.signal}).then(response=>{
   if(!alive)return;
   const byId=new Map((response.items||[]).filter(p=>Object.hasOwn(p,'bundle')).map(p=>[p.id,p]));
   setCart(old=>old.map(x=>!Object.hasOwn(x,'bundle')&&byId.has(x.id)?{...x,bundle:byId.get(x.id).bundle}:x));
  }).catch(()=>{});
  return()=>{alive=false;controller.abort()};
 },[missingBundleIds,auth.account]);
 const add=(p,count=1)=>{if(!editable)return;setCart(old=>{
  if(!Number.isInteger(count)||count<1||count>99||old.some(x=>x.currency!==p.currency))return old;
  const exists=old.find(x=>x.id===p.id);
  if(exists)return exists.quantity+count>99?old:old.map(x=>x.id===p.id?{...x,quantity:x.quantity+count,bundle:p.bundle}:x);
  if(old.length>=10)return old;
  return [...old,{id:p.id,name:p.name,cents:Number(p.cents),currency:p.currency,thumbnail:p.thumbnail,bundle:p.bundle,quantity:count}];
 });};
 const addLook=products=>{if(!editable)return;setCart(old=>{const unique=[...new Map(products.map(p=>[p.id,p])).values()];if(!unique.length||unique.some(p=>!p.id||p.bundle||p.variants?.items?.length||!p.currency||!Number.isFinite(Number(p.cents))||Number(p.cents)<0))return old;const currency=old[0]?.currency||unique[0].currency;if(unique.some(p=>p.currency!==currency)||old.some(p=>p.currency!==currency)||old.length+unique.filter(p=>!old.some(x=>x.id===p.id)).length>10||unique.some(p=>old.some(x=>x.id===p.id&&x.quantity>=99)))return old;const next=old.map(x=>unique.some(p=>p.id===x.id)?{...x,quantity:x.quantity+1}:x);return [...next,...unique.filter(p=>!old.some(x=>x.id===p.id)).map(p=>({id:p.id,name:p.name,cents:Number(p.cents),currency:p.currency,thumbnail:p.thumbnail,bundle:p.bundle,quantity:1}))]})};
 const quantity=(id,q)=>editable&&setCart(old=>old.map(x=>x.id===id?{...x,quantity:Math.max(1,Math.min(99,q||1))}:x));
 const remove=id=>editable&&setCart(old=>old.filter(x=>x.id!==id));
 const clearPurchased=items=>setCart(old=>old.map(x=>({...x,quantity:x.quantity-(items.find(y=>y.id===x.id)?.quantity||0)})).filter(x=>x.quantity>0));
 return <CartContext.Provider value={{cart:sync.account===auth.account?cart:[],add,addLook,quantity,remove,clearPurchased,editable,sync,retry}}>{children}</CartContext.Provider>;
}
export function CartLink(){
 const {t}=useLocale(),{cart}=useContext(CartContext);
 const [open,setOpen]=useState(false),location=useLocation();
 const count=cart.reduce((n,x)=>n+x.quantity,0);
 const reduced=useReducedMotion(),countControls=useAnimationControls(),previousCount=useRef(count);
 useEffect(()=>{
  const increased=count>previousCount.current;previousCount.current=count;
  if(reduced||!increased){countControls.set({scale:1});return}
  void countControls.start({scale:[1,1.18,1],transition:{duration:.24,ease:'easeOut'}});
  return()=>countControls.stop();
 },[count,reduced,countControls]);
 useEffect(()=>setOpen(false),[location.key]);
 return <><button type="button" className="store-icon cart-icon" aria-haspopup="dialog" aria-expanded={open} aria-label={t('Panier')+' ('+t('cart.items',{count})+')'} onClick={()=>setOpen(true)}><ShoppingBag size={24} aria-hidden="true"/>{count>0&&<motion.span className="cart-count" initial={false} animate={countControls}>{count}</motion.span>}</button>{open&&<SmartCartDrawer onClose={()=>setOpen(false)}/>}</>;
}
function CartStockQuantity({item,cart,onChange,compact=false}){
 const {t}=useLocale();
 const stock=useStockAvailability(item,cart);
 // Always allow reductions, even if a product has become unavailable.
 const max=stock.error||stock.pending||stock.available===null?item.quantity:Math.max(1,stock.available);
 return <><QuantityControl compact={compact} name={item.name} value={item.quantity} max={max} onChange={onChange}/>{stock.available!==null&&stock.available<item.quantity&&<small role="alert">{t('Insufficient stock')}</small>}</>;
}
function SmartCartDrawer({onClose}){
 const {t}=useLocale(),{cart,quantity,remove,editable,sync,retry}=useContext(CartContext);
 const auth=useShopAuth();
 const quote=useCartQuote(cart,'',editable&&auth.ready&&auth.authenticated);
 const count=cart.reduce((n,x)=>n+x.quantity,0);
 const estimate=quote.data||total(cart);
 const footer=editable&&cart.length>0?<div className="bw-mini-cart-footer">
 <div className="bw-mini-cart-total"><span>{t('Total')}</span><strong>{money(estimate)}</strong></div>
 {quote.pending&&<small role="status">{t('Checking current prices…')}</small>}
 {quote.error&&<small role="alert">{t(quote.error==='Insufficient stock'?'Insufficient stock':'Pricing preview unavailable or coupon invalid.')}</small>}
 <small>{t('Estimated total; promotions and availability are checked again when ordering.')}</small>
 {quote.pending||quote.error?<button type="button" disabled className="btn">{t('Passer à la caisse →')}</button>:<Link to="/checkout" className="btn" onClick={onClose}>{t('Passer à la caisse →')}<ArrowRight size={17} aria-hidden="true"/></Link>}
 <Link to="/cart" className="btn secondary" onClick={onClose}>{t('Voir mon panier →')}</Link>
 </div>:null;
 return <Drawer open onClose={onClose} title="Mon panier" footer={footer}>
 {!editable?<p role="status">{t('Loading cart…')}</p>:<>
 <p className="bw-mini-cart-count" role="status">{t('cart.items',{count})}</p>
 {['error','conflict'].includes(sync.phase)&&<div className="notice" role="status">{t('Cart saved locally. Server synchronization unavailable.')}<button type="button" className="secondary" onClick={retry}>{t('Reload server cart')}</button></div>}
 {!cart.length?<div className="bw-mini-cart-empty"><ShoppingBag size={40} aria-hidden="true"/><h2>{t('Votre panier est vide.')}</h2><Link className="btn" to="/catalog" onClick={onClose}>{t('Découvrir le catalogue')}</Link></div>:<div className="bw-mini-cart-items">{cart.map(item=><article className="bw-mini-cart-item" key={item.id}>
 <Link to={'/products/'+item.id} onClick={onClose} aria-label={item.name}><CartThumbnail key={item.thumbnail} item={item}/></Link>
 <div className="bw-mini-cart-info"><Link to={'/products/'+item.id} onClick={onClose}><strong>{item.name}</strong></Link><small>{money(item)} / {t('unité')}</small>
 <div className="bw-mini-cart-controls"><CartStockQuantity compact item={item} cart={cart} onChange={value=>quantity(item.id,value)}/><button type="button" className="secondary bw-mini-cart-remove" aria-label={t('Supprimer')+' — '+item.name} onClick={()=>remove(item.id)}><Trash2 size={16} aria-hidden="true"/></button></div></div>
 <strong className="bw-mini-cart-price">{money({...item,cents:Number(item.cents)*item.quantity})}</strong>
 </article>)}</div>}
 </>}
 </Drawer>;
}
export function AddLookToCart({products,ready=true}){
 const {t}=useLocale(),{cart,addLook,editable}=useContext(CartContext);
 const unique=[...new Map(products.map(p=>[p.id,p])).values()];
 const currency=cart[0]?.currency||unique[0]?.currency;
 const blocked=!ready||!editable||!unique.length||unique.some(p=>!p.id||p.bundle||p.variants?.items?.length||!p.currency||p.currency!==currency||!Number.isFinite(Number(p.cents))||Number(p.cents)<0)||cart.some(p=>p.currency!==currency)||cart.length+unique.filter(p=>!cart.some(x=>x.id===p.id)).length>10||unique.some(p=>cart.some(x=>x.id===p.id&&x.quantity>=99));
 return <div className="row"><button type="button" disabled={blocked} onClick={()=>addLook(unique)}><ShoppingBag size={18} aria-hidden="true"/> {t('Ajouter au panier')} ({unique.length})</button>{cart.length>0&&<Link className="btn secondary" to="/cart">{t('Panier')}</Link>}{ready&&blocked&&<small role="status">{t('Choisir une variante')} / {t('Panier')}</small>}</div>
}
export function CardCartButton({product,expired=false,onConfigure}){
 const {t}=useLocale(),{cart,add,editable}=useContext(CartContext);
 const [busy,setBusy]=useState(false),[error,setError]=useState('');
 const exists=cart.find(x=>x.id===product.id);
 const incompatible=cart.some(x=>x.currency!==product.currency),full=(!exists&&cart.length>=10)||(exists?.quantity||0)>=99;
 const stock=useStockAvailability(product,cart);
 const known=Object.hasOwn(product,'bundle');
 const stockBlocked=known&&(stock.pending||stock.error||stock.available===null||stock.available<=(exists?.quantity||0));
 const label=t(stock.pending?'Checking current prices…':stock.error?'Page indisponible.':known&&stock.available!==null&&stock.available<=(exists?.quantity||0)?'Insufficient stock':'Ajouter au panier');
 async function submit(){
  if(busy||expired||!editable||incompatible||full||stockBlocked)return;
  setBusy(true);setError('');
  try{
   const detail=await api('/api/catalog/public/products/'+encodeURIComponent(product.id));
   if(detail.bundle||detail.variants?.items?.length){onConfigure();return}
   if(detail.id!==product.id||!['EUR','USD','GBP'].includes(detail.currency)||!Number.isFinite(Number(detail.cents))||Number(detail.cents)<0)throw new Error('Invalid product');
   if(cart.some(x=>x.currency!==detail.currency)){setError(t('Une seule devise par commande.'));return}
   const availability=await api('/api/inventory/public/availability?ids='+encodeURIComponent(detail.id));
   const available=availability.items?.find(x=>x.id===detail.id)?.available;
   if(!Number.isInteger(available)||available<0)throw new Error('Invalid availability');
   const capacity=sellableQuantity(stockRequirements(detail),{[detail.id]:available},cartConsumption(cart,detail.id));
   if(capacity===null||capacity<=(exists?.quantity||0)){setError(t('Insufficient stock'));return}
   add(detail,1);
  }catch{setError(t('Page indisponible.'))}finally{setBusy(false)}
 }
 return <div className="bw-card-cart-wrap"><button type="button" className="bw-card-cart" aria-label={label+' — '+product.name} title={incompatible?t('Une seule devise par commande.'):full?t('Limite du panier atteinte.'):label} disabled={busy||expired||!editable||incompatible||full||stockBlocked} aria-busy={busy} onClick={submit}>{label}</button><span className="bw-card-cart-status" role="status">{error||(exists?t('Panier')+' · '+exists.quantity:'')}</span></div>
}
export function AddToCart({product,sticky=false}){
 const {t}=useLocale(),{cart,add,editable,sync}=useContext(CartContext);
 const [requested,setRequested]=useState(1),[offscreen,setOffscreen]=useState(false);
 const controls=useRef(null),reduced=useReducedMotion();
 useEffect(()=>{if(!sticky||!controls.current||typeof IntersectionObserver==='undefined')return;const observer=new IntersectionObserver(([entry])=>setOffscreen(!entry.isIntersecting&&entry.boundingClientRect.bottom<entry.rootBounds?.top+1),{threshold:0});observer.observe(controls.current);return()=>observer.disconnect()},[sticky,product.id]);
 const exists=cart.find(x=>x.id===product.id);
 const incompatible=cart.some(x=>x.currency!==product.currency);
 const stock=useStockAvailability(product,cart);
 const remaining=Math.max(0,Math.min(99,stock.available??0)-(exists?.quantity||0));
 const full=(!exists&&cart.length>=10)||remaining<=0;
 const disabled=!editable||incompatible||full||stock.pending||stock.error;
 const count=Math.max(1,Math.min(remaining,requested));
 const change=value=>{if(Number.isFinite(value))setRequested(Math.max(1,Math.min(remaining,Math.trunc(value))))};
 const submit=()=>{if(!disabled){add(product,count);setRequested(1)}};
 return <div className="product-cart-box">
  <div className="product-cart-controls" ref={controls}>
   <div className="product-cart-quantity">
    <span className="product-cart-label">{t('Quantité')}</span>
    <div className="customer-quantity">
     <button type="button" className="secondary" disabled={disabled||count<=1} aria-label={t('Quantité')+' −'} onClick={()=>change(count-1)}><Minus size={16} aria-hidden="true"/></button>
     <input type="number" aria-label={t('Quantité')+' — '+product.name} min="1" max={Math.max(1,remaining)} step="1" disabled={disabled} value={count} onChange={e=>change(Number(e.target.value))}/>
     <button type="button" className="secondary" disabled={disabled||count>=remaining} aria-label={t('Quantité')+' +'} onClick={()=>change(count+1)}><Plus size={16} aria-hidden="true"/></button>
    </div>
   </div>
   <motion.button type="button" className="product-cart-add" disabled={disabled} onClick={submit} whileTap={reduced||disabled?undefined:{scale:.97}}><ShoppingBag size={19} aria-hidden="true"/>{t(stock.pending?'Checking current prices…':stock.error?'Page indisponible.':stock.available===0?'Insufficient stock':exists?'Ajouter encore':'Ajouter au panier')}</motion.button>
   {cart.length>0&&<Link className="btn secondary product-cart-link" to="/cart"><ShoppingBag size={17} aria-hidden="true"/><T>{"Voir mon panier →"}</T></Link>}
  </div>
  <div className="product-cart-meta" aria-live="polite">
   {['error','conflict'].includes(sync.phase)&&<small role="status">{t("Cart saved locally. Server synchronization unavailable.")}</small>}
   {stock.error?<small role="alert">{t('Page indisponible.')}</small>:stock.available===0?<small role="status">{t('Insufficient stock')}</small>:incompatible?<small>{t('Une seule devise par commande.')}</small>:full?<small>{t('Limite du panier atteinte.')}</small>:<span>{t('Total')} <strong>{money({...product,cents:Number(product.cents)*count})}</strong></span>}
   {exists&&<small>{t('Panier')} · {t('cart.items',{count:exists.quantity})}</small>}
  </div>
  {sticky&&offscreen&&!disabled&&<motion.div className="bw-sticky-purchase" initial={reduced?false:{opacity:0,y:12}} animate={{opacity:1,y:0}} transition={{duration:reduced?0:.18}}><div className="bw-sticky-purchase-info"><strong>{money({...product,cents:Number(product.cents)*count})}</strong><small>{t('Quantité')} · {count}</small></div><motion.button type="button" className="product-cart-add" whileTap={reduced?undefined:{scale:.97}} onClick={submit}><ShoppingBag size={18} aria-hidden="true"/>{t('Ajouter au panier')}</motion.button></motion.div>}
 </div>
}
function total(cart){return {cents:cart.reduce((n,x)=>n+Number(x.cents)*x.quantity,0),currency:cart[0]?.currency||'EUR'}}
function useCartQuote(items,coupon='',enabled=true,giftCode=''){
 const key=JSON.stringify({items:items.map(({id,quantity})=>({id,quantity})),coupon:coupon.trim().toUpperCase(),...(giftCode?{gift_card_code:giftCode}:{})});
 const [state,setState]=useState(null),[revision,setRevision]=useState(0);
 useEffect(()=>{if(!enabled||!items.length)return;let alive=true;const controller=new AbortController();const timer=setTimeout(()=>{call('/api/orders/quote',{method:'POST',body:JSON.parse(key),signal:controller.signal}).then(data=>{if(alive)setState({key,revision,data})}).catch(error=>{if(alive)setState({key,revision,error:error.message})})},350);return()=>{alive=false;clearTimeout(timer);controller.abort()}},[key,enabled,revision]);
 const current=enabled&&state?.key===key&&state?.revision===revision?state:null;
 return {data:current?.data,error:current?.error,pending:enabled&&items.length>0&&!current,retry:()=>setRevision(v=>v+1)};
}
function QuotedSummary({items,quote}){const {t}=useLocale();return <><Summary items={quote.data?.items||items} {...(quote.data||total(items))}/>{quote.pending&&<p role="status">{t('Checking current prices…')}</p>}{quote.error&&<p role="alert">{t(quote.error==='Insufficient stock'?'Insufficient stock':'Pricing preview unavailable or coupon invalid.')} <button type="button" className="secondary" onClick={quote.retry}>{t('Réessayer')}</button></p>}{quote.data&&<p className="muted">{t('Estimated total; promotions and availability are checked again when ordering.')}</p>}</>}
function Summary({items,currency,cents,pricing,price_breakdown}){const {t}=useLocale();return <section className="card bw-commerce-summary"><h2><T>{"Récapitulatif"}</T></h2>{price_breakdown?.product_discount_cents>0&&<div className="commerce-line"><span>{t("Regular subtotal")}</span><strong>{money({cents:price_breakdown.base_subtotal_cents,currency})}</strong></div>}{items.map(x=><div className="commerce-line" key={x.id}><span>{x.name} × {x.quantity}</span><strong>{money({cents:Number(x.cents)*x.quantity,currency})}</strong></div>)}{price_breakdown?.product_discount_cents>0&&<p className="muted">{t("Product savings")} · {money({cents:price_breakdown.product_discount_cents,currency})}</p>}{pricing&&<div className="commerce-line"><span>{pricing.campaign_name||t('Coupon')+' '+pricing.coupon}</span><strong>− {money({cents:pricing.discount_cents,currency})}</strong></div>}<div className="commerce-total"><strong><T>{"Total"}</T></strong><strong>{money({cents,currency})}</strong></div>{price_breakdown?.total_discount_cents>0&&<p className="bw-sale-saving">{t("You save")} {money({cents:price_breakdown.total_discount_cents,currency})}</p>}<p className="muted"><T>{"Démonstration : aucun frais de livraison ni taxe supplémentaire calculés."}</T></p></section>}
function CartThumbnail({item}){
 const [failed,setFailed]=useState(false);
 const url=item.thumbnail;let safe=false;
 if(typeof url==='string'){if(/^\/api\/catalog\/public\/media\/[0-9a-f-]{36}$/i.test(url))safe=true;else try{const u=new URL(url);safe=u.protocol==='https:'&&u.hostname==='cdn.dummyjson.com'}catch{}}
 return <div className="customer-cart-photo">{safe&&!failed?<img src={url} alt="" loading="lazy" decoding="async" referrerPolicy="no-referrer" onError={()=>setFailed(true)}/>:<Package aria-hidden="true"/>}</div>
}
export function Cart(){
 const {t}=useLocale(),theme=useStorefrontTheme();const {cart,quantity,remove,editable,sync,retry}=useContext(CartContext);const auth=useShopAuth();const quote=useCartQuote(cart,'',auth.ready&&auth.authenticated);
 if(!editable)return <section className="customer-page customer-cart" aria-label={t("Mon panier")} aria-busy="true"><div className="bw-cart-heading"><div><h1>{t("Mon panier")}</h1></div></div><StoreSkeleton kind="cart"/></section>;
 const ThemedCart=theme==='next'?NextCart:theme==='marketplace'?MarketplaceCart:LuxuryCart;
 if(theme==='luxury'||theme==='marketplace'||theme==='next')return <ThemedCart count={cart.reduce((n,x)=>n+x.quantity,0)} items={cart.map(x=>({id:x.id,path:'/products/'+x.id,name:x.name,thumbnail:<CartThumbnail key={x.thumbnail} item={x}/>,unitPrice:money(x),quantity:<CartStockQuantity item={x} cart={cart} onChange={value=>quantity(x.id,value)}/>,remove:()=>remove(x.id),total:money({...x,cents:Number(x.cents)*x.quantity})}))} consent={auth.account&&<CartRecoveryConsent key={auth.account} account={auth.account} call={callForAccount}/>} syncNotice={["error","conflict"].includes(sync.phase)&&<div className="card" role="status"><p>{t("Cart saved locally. Server synchronization unavailable.")}</p><small>{sync.message}</small><button type="button" className="secondary" onClick={retry}>{t("Reload server cart")}</button></div>} summary={<QuotedSummary items={cart} quote={quote}/>} campaigns={<CartCampaigns/>} checkout={quote.pending||quote.error?<button type="button" disabled className="btn checkout-btn"><T>{"Passer à la caisse →"}</T></button>:<Link className="btn checkout-btn" to="/checkout"><T>{"Passer à la caisse →"}</T></Link>}/>;

 return <section className="customer-page customer-cart" aria-label={t("Mon panier")}><div className="bw-cart-heading"><div><h1>{t("Mon panier")}</h1><p>{t("cart.items",{count:cart.reduce((n,x)=>n+x.quantity,0)})}</p></div><Link to="/catalog">{t("Découvrir le catalogue")}<ArrowRight size={16} aria-hidden="true"/></Link></div>
 {auth.account&&<CartRecoveryConsent key={auth.account} account={auth.account} call={callForAccount}/> }
 {["error","conflict"].includes(sync.phase)&&<div className="card" role="status"><p>{t("Cart saved locally. Server synchronization unavailable.")}</p><small>{sync.message}</small><button type="button" className="secondary" onClick={retry}>{t("Reload server cart")}</button></div>}
 {!cart.length?<div className="card customer-empty"><ShoppingBag aria-hidden="true"/><h2><T>{"Votre panier est vide."}</T></h2><Link className="btn" to="/catalog"><T>{"Découvrir le catalogue"}</T></Link></div>:<div className="commerce-layout customer-cart-layout"><section className="customer-cart-list" aria-label={t("Panier")}>{cart.map(x=><article className="card customer-cart-item" key={x.id}><Link to={'/products/'+x.id} aria-label={x.name}><CartThumbnail key={x.thumbnail} item={x}/></Link><div className="customer-cart-info"><Link to={'/products/'+x.id}><h2>{x.name}</h2></Link><p className="muted">{money(x)} / {t('unité')}</p><div className="customer-cart-actions"><CartStockQuantity item={x} cart={cart} onChange={value=>quantity(x.id,value)}/><button type="button" className="secondary customer-remove" onClick={()=>remove(x.id)}><Trash2 size={16}/><T>{"Supprimer"}</T></button></div></div><strong className="customer-cart-price">{money({...x,cents:Number(x.cents)*x.quantity})}</strong></article>)}</section><aside className="customer-cart-summary"><QuotedSummary items={cart} quote={quote}/><CartCampaigns/>{quote.pending||quote.error?<button type="button" disabled className="btn checkout-btn"><T>{"Passer à la caisse →"}</T></button>:<Link className="btn checkout-btn" to="/checkout"><T>{"Passer à la caisse →"}</T></Link>}<p className="muted"><T>{"Prix définitifs vérifiés par le serveur avant paiement."}</T></p></aside></div>}
 </section>
}
let kc,init;
const authListeners=new Set();
function currentAccount(){
 return kc?.authenticated ? JSON.stringify([kc.tokenParsed?.iss,kc.subject]) : null;
}
function notifyAuth(){for(const listener of authListeners)listener(currentAccount())}
function initializeAuth(){
 if(!init){
  kc=new Keycloak(keycloakConfig(import.meta.env.VITE_KEYCLOAK_URL));
  kc.onAuthSuccess=notifyAuth;kc.onAuthLogout=notifyAuth;kc.onAuthRefreshError=notifyAuth;
  init=kc.init({onLoad:'check-sso',pkceMethod:'S256',checkLoginIframe:false,silentCheckSsoRedirectUri:location.origin+'/silent-check-sso.html',silentCheckSsoFallback:false}).then(value=>{notifyAuth();return value}).catch(e=>{init=null;notifyAuth();throw e});
 }
 return init;
}
// Start the interactive OIDC flow without navigating the top-level Shop.
export async function createShopAuthFormUrl(mode, locale) {
 if(mode!=='login'&&mode!=='register')throw new Error('Unsupported auth mode');
 await initializeAuth();
 const options={redirectUri:window.location.origin+'/auth-callback.html',locale};
 return mode==='register'?kc.createRegisterUrl(options):kc.createLoginUrl(options);
}
export function useShopAuth(){
 const [account,setAccount]=useState(currentAccount);
 const [ready,setReady]=useState(false),[error,setError]=useState('');
 useEffect(()=>{let active=true;authListeners.add(setAccount);initializeAuth().then(()=>{if(active)setReady(true)}).catch(()=>{if(active){setReady(true);setError('Connexion indisponible')}});return()=>{active=false;authListeners.delete(setAccount)}},[]);
 const action=async(kind)=>{try{setError('');await initializeAuth();const redirectUri=location.origin+location.pathname+location.search;if(kind==='logout')await kc.logout({redirectUri:location.origin+'/'});else if(kind==='register')await kc.register({redirectUri,locale:savedLocale()});else await kc.login({redirectUri,locale:savedLocale()});return true}catch{setError('Connexion indisponible. Réessayez.');return false}};
 return {authenticated:account!==null,account,ready,error,action};
}
async function session(){await initializeAuth();if(!kc.authenticated){await kc.login({redirectUri:location.origin+location.pathname+location.search,locale:savedLocale()});throw new Error('Connexion requise')}await kc.updateToken(30);return kc;}
export const call=createAuthenticatedCall({request:api,getSession:session});
export async function callForAccount(account,path,opts={}){
 if(!account||currentAccount()!==account)throw new Error('Session changed');
 await kc.updateToken(30);
 if(currentAccount()!==account||opts.signal?.aborted)throw new Error('Session changed');
 return api(path,{...opts,token:kc.token});
}
export function useAccountEntries(kind) {
  const [items, setItems] = useState([]);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);
  useEffect(() => {
    let active = true;
    call('/api/users/me/' + kind)
      .then(data => { if (active) setItems(data.items); })
      .catch(error => { if (active) setError(error.message); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [kind]);
  return {items, setItems, error, loading};
}

export function Authenticated({children,skeleton='profile'}){const [state,setState]=useState('loading');useEffect(()=>{let alive=true;session().then(()=>alive&&setState('ready')).catch(()=>alive&&setState('error'));return()=>{alive=false}},[]);if(state==='loading')return <StoreSkeleton kind={skeleton}/>;if(state==='error')return <p className="error"><T>{"Connexion indisponible."}</T> <a href={location.pathname}><T>{"Réessayer"}</T></a></p>;return children}
const DRAFT='bro-world-checkout-draft-v1';
function loadDraft(){try{return JSON.parse(sessionStorage.getItem(DRAFT)||'null')}catch{return null}}
const shippingFields=[['name','Nom complet'],['address','Adresse'],['city','Ville'],['postalCode','Code postal'],['country','Pays']];
function CheckoutForm(){const {t}=useLocale(),theme=useStorefrontTheme();const reduced=useReducedMotion();const headingRef=useRef(null);const addresses=useAccountEntries('addresses');const {cart}=useContext(CartContext),navigate=useNavigate();const [shipping,setShipping]=useState({name:'',address:'',city:'',postalCode:'',country:''});const [billingConsent,setBillingConsent]=useState(false),[billingCountry,setBillingCountry]=useState('');const [busy,setBusy]=useState(false),[error,setError]=useState('');const [draft,setDraft]=useState(loadDraft);const [coupon,setCoupon]=useState('');const [giftCode,setGiftCode]=useState('');const [step,setStep]=useState(loadDraft()?2:1);const [fieldErrors,setFieldErrors]=useState({});const lock=useRef(false);const previousStep=useRef(step);useEffect(()=>{if(previousStep.current!==step){previousStep.current=step;headingRef.current?.focus();headingRef.current?.scrollIntoView({block:'start',behavior:reduced?'auto':'smooth'})}},[step,reduced]);const currentShipping=draft?.body?.shipping||shipping;const currentCoupon=draft?.body?.coupon??coupon;const quote=useCartQuote(draft?.body?.items||cart,currentCoupon,true,giftCode);const validate=()=>{const errors={};for(const [key,label] of shippingFields){const value=String(shipping[key]||'').trim();if(!value)errors[key]={key:'validation.required',field:label};else if(value.length>200)errors[key]={key:'validation.long',field:label};else if(key==='postalCode'&&value.length<3)errors[key]='Saisissez un code postal valide.';else if(key==='country'&&value.length<2)errors[key]='Saisissez un pays valide.';}setFieldErrors(errors);return Object.keys(errors).length===0};const continueToReview=e=>{e.preventDefault();setError('');if(quote.pending||quote.error||!quote.data){setError(quote.error||'Review current prices before ordering');return}if(validate()&&(!billingConsent||/^[A-Z]{2}$/.test(billingCountry)))setStep(2);else if(billingConsent&&!/^[A-Z]{2}$/.test(billingCountry))setError('billing.countryInvalid')};const editDraft=async()=>{if(lock.current)return;if(!draft){setStep(1);return}lock.current=true;setBusy(true);setError('');try{let existing;try{existing=await call('/api/orders/'+encodeURIComponent(draft.id))}catch(e){if(e.status!==404)throw e}if(existing?.id){sessionStorage.removeItem(DRAFT);navigate('/orders/'+existing.id);return}const saved=draft.body;setShipping(Object.fromEntries(shippingFields.map(([key])=>[key,saved.shipping?.[key]||''])));setCoupon(saved.coupon||'');setBillingConsent(Boolean(saved.billing));setBillingCountry(saved.billing?.country||'');setFieldErrors({});sessionStorage.removeItem(DRAFT);setDraft(null);setGiftCode('');setStep(1)}catch(e){setError(e.message)}finally{setBusy(false);lock.current=false}};const create=async e=>{e.preventDefault();if(lock.current)return;lock.current=true;setBusy(true);setError('');try{if(draft){try{const existing=await call('/api/orders/'+encodeURIComponent(draft.id));if(existing?.id){sessionStorage.removeItem(DRAFT);navigate('/orders/'+existing.id);return}}catch(e){if(e.status!==404)throw e}}if((draft?.giftRequired||giftCode)&&(!giftCode||quote.pending||!quote.data?.gift_card?.settlement_available))throw new Error('Gift card settlement unavailable');if(quote.pending||quote.error||!quote.data)throw new Error('Review current prices before ordering');const expectedPrice={cents:quote.data.cents,currency:quote.data.currency};const d=draft||{giftRequired:!!giftCode,id:crypto.randomUUID(),body:{items:cart.map(({id,quantity})=>({id,quantity})),shipping:Object.fromEntries(Object.entries(shipping).map(([k,v])=>[k,v.trim()])),coupon:coupon.trim().toUpperCase(),...(billingConsent?{billing:{name:shipping.name.trim(),address:shipping.address.trim(),city:shipping.city.trim(),postal_code:shipping.postalCode.trim(),country:billingCountry}}:{})}};sessionStorage.setItem(DRAFT,JSON.stringify(d));setDraft(d);const order=await call('/api/orders/'+d.id,{method:'PUT',body:{...d.body,expected_price:expectedPrice,...(giftCode?{gift_card_code:giftCode}:{})}});sessionStorage.removeItem(DRAFT);navigate('/orders/'+order.id)}catch(e){setError(e.message);quote.retry()}finally{setBusy(false);lock.current=false}};if(!cart.length&&!draft)return <div className="checkout-empty card"><span className="checkout-empty-icon">◇</span><h2><T>{"Votre panier attend sa sélection."}</T></h2><p className="muted"><T>{"Ajoutez des produits avant de commencer votre commande."}</T></p><Link className="btn" to="/catalog"><T>{"Explorer le catalogue"}</T></Link></div>;const checkoutForm=<motion.div key={step} initial={reduced?false:{opacity:0,y:6}} animate={{opacity:1,y:0}} transition={{duration:reduced?0:.18}}>{step===1?<><div className="checkout-section-heading"><span><T>{"ÉTAPE 01"}</T></span><h2 ref={headingRef} tabIndex={-1}><T>{"Adresse de livraison"}</T></h2><p><T>{"Indiquez où nous devons préparer votre commande."}</T></p></div><form className="checkout-form" onSubmit={continueToReview} noValidate>{addresses.error&&<p role="status"><T>{"Adresses enregistrées indisponibles. Vous pouvez saisir une adresse."}</T></p>}<SavedAddressSelector items={addresses.items} disabled={busy} onSelect={selected=>{setShipping(Object.fromEntries(shippingFields.map(([key])=>[key,String(selected[key]??'')])));setFieldErrors({})}}/>{shippingFields.map(([key,label],i)=><label className={fieldErrors[key]?'has-error':''} key={key}>{t(label)}<input autoComplete={({'name':'name','address':'street-address','city':'address-level2','postalCode':'postal-code','country':'country-name'})[key]} required maxLength={200} value={shipping[key]} aria-invalid={!!fieldErrors[key]} aria-describedby={fieldErrors[key]?'checkout-error-'+key:undefined} onChange={e=>{setShipping(s=>({...s,[key]:e.target.value}));setFieldErrors(old=>({...old,[key]:''}))}} placeholder={t(['Prénom et nom','Numéro et nom de rue','Votre ville','Code postal','Pays'][i])}/>{fieldErrors[key]&&<small id={'checkout-error-'+key} className="checkout-field-error" role="alert">{typeof fieldErrors[key]==='string'?t(fieldErrors[key]):t(fieldErrors[key].key,{field:t(fieldErrors[key].field)})}</small>}</label>)}<fieldset><legend>{t("billing.address")}</legend><label className="row"><input type="checkbox" checked={billingConsent} onChange={e=>setBillingConsent(e.target.checked)}/>{t("billing.same")}</label>{billingConsent&&<label>{t("billing.countryCode")}<input maxLength={2} required value={billingCountry} onChange={e=>setBillingCountry(e.target.value.toUpperCase())}/></label>}</fieldset>{error&&<p role="alert" className="error">{t(error)}</p>}<label className="checkout-coupon"><T>{"Code promotionnel"}</T> <span><T>{"Facultatif"}</T></span><input maxLength={32} value={coupon} onChange={e=>setCoupon(e.target.value.toUpperCase())} placeholder={t("Ex. BIENVENUE")}/></label><button className="checkout-primary" type="submit" disabled={busy||quote.pending||!!quote.error||!quote.data}><T>{"Continuer vers la vérification"}</T> <span>→</span></button></form></>:<><div className="checkout-section-heading"><span><T>{"ÉTAPE 02"}</T></span><h2 ref={headingRef} tabIndex={-1}><T>{"Vérifiez votre commande"}</T></h2><p><T>{"Vérifiez les informations avant de confirmer la création de votre commande."}</T></p></div><div className="checkout-review-block"><div className="checkout-review-title"><h3><T>{"Adresse de livraison"}</T></h3>{<button type="button" className="checkout-edit" disabled={busy} onClick={editDraft}><T>{"Modifier"}</T></button>}</div><address>{currentShipping.name}<br/>{currentShipping.address}<br/>{currentShipping.postalCode} {currentShipping.city}<br/>{currentShipping.country}</address></div>{(draft?.body?.billing||(!draft&&billingConsent))&&<div className="checkout-review-block"><div className="checkout-review-title"><h3>{t("billing.address")}</h3><button type="button" className="checkout-edit" disabled={busy} onClick={editDraft}>{t("Modifier")}</button></div><p>{t("billing.same")} · {draft?.body?.billing?.country||billingCountry}</p></div>}<div className="checkout-review-block"><div className="checkout-review-title"><h3><T>{"Code promotionnel"}</T></h3>{<button type="button" className="checkout-edit" disabled={busy} onClick={editDraft}><T>{"Modifier"}</T></button>}</div><p>{currentCoupon||t('Aucun code promotionnel')}</p></div>{draft&&<p className="checkout-resume-note" role="status"><T>{"Une commande a déjà été préparée. Reprenez la validation de cette même commande pour éviter toute duplication."}</T></p>}<GiftCardPayment quote={quote.data?.gift_card} disabled={busy} applied={!!giftCode} pending={quote.pending} error={quote.error} onApply={setGiftCode} onRemove={()=>setGiftCode('')}/>{draft?.giftRequired&&!giftCode&&<p role="status">{t('Re-enter your gift card code to resume this order.')}</p>}<form onSubmit={create}><div className="checkout-confirm-note"><span>✓</span><p><T>{"En confirmant, le serveur vérifiera à nouveau les prix, les stocks et les règles de commande."}</T></p></div>{error&&<p className="error" role="alert">{t(error)}</p>}<div className="checkout-review-actions">{<button type="button" className="secondary" disabled={busy} onClick={editDraft}><T>{"← Modifier mes informations"}</T></button>}<button className="checkout-primary" disabled={busy||(!draft&&(quote.pending||!!quote.error||!quote.data||(!!giftCode&&!quote.data?.gift_card?.settlement_available)))}>{t(busy?'Préparation en cours…':draft?'Reprendre la commande':'Confirmer et préparer la commande')} <span>→</span></button></div></form></>}</motion.div>;const checkoutItems=draft?.body?.items||cart;const checkoutCount=checkoutItems.reduce((n,x)=>n+x.quantity,0);const previewItems=Array.isArray(quote.data?.items)?quote.data.items:(draft?[]:cart);const checkoutSummary=quote.data?<QuotedSummary items={checkoutItems} quote={quote}/>:quote.error?<p role="alert">{t(quote.error==='Insufficient stock'?'Insufficient stock':'Pricing preview unavailable or coupon invalid.')} <button type="button" className="secondary" onClick={quote.retry}>{t('Réessayer')}</button></p>:<p role="status">{t('Checking current prices…')}</p>;const ThemedCheckout=theme==='next'?NextCheckout:theme==='marketplace'?MarketplaceCheckout:LuxuryCheckout;if(theme==='luxury'||theme==='marketplace'||theme==='next')return <ThemedCheckout step={step} count={checkoutCount} items={previewItems.map(x=>{const local=cart.find(item=>item.id===x.id);return {id:x.id,name:x.name||local?.name||x.id,quantity:x.quantity,thumbnail:<CartThumbnail key={local?.thumbnail} item={{thumbnail:local?.thumbnail}}/>}})} form={checkoutForm} summary={checkoutSummary} disclaimer={<p className="checkout-disclaimer"><T>{"Mode démonstration : aucun paiement réel ni frais supplémentaires ne sont appliqués à cette étape."}</T></p>}/>;return <section className="checkout-experience"><nav className="product-breadcrumb checkout-breadcrumb" aria-label={t("Fil d’Ariane")}><Link to="/cart"><T>{"Panier"}</T></Link><span>/</span><span aria-current="page"><T>{"Finaliser votre commande"}</T></span></nav><CheckoutStepper step={step}/><div className="checkout-layout"><section className="checkout-main card">{checkoutForm}</section><aside className="checkout-sidebar"><div className="checkout-summary-card"><div className="checkout-summary-heading"><span><T>{"VOTRE SÉLECTION"}</T></span><strong>{t('cart.items',{count:checkoutCount})}</strong></div>{checkoutSummary}<div className="checkout-security"><span>◇</span><p><strong><T>{"Validation sécurisée"}</T></strong><small><T>{"Les prix et disponibilités sont revérifiés côté serveur."}</T></small></p></div></div><div className="checkout-help"><strong><T>{"Besoin d'aide ?"}</T></strong><p><T>{"Vos informations servent uniquement à préparer cette commande de démonstration."}</T></p></div></aside></div><p className="checkout-disclaimer"><T>{"Mode démonstration : aucun paiement réel ni frais supplémentaires ne sont appliqués à cette étape."}</T></p></section>}
export function Checkout(){return <Authenticated skeleton="checkout"><CheckoutForm/></Authenticated>}
const statusLabels={pending:'En attente',reserved:'Stock réservé',authorized:'Paiement autorisé',compensating:'Annulation en cours',paid:'Confirmée',cancelled:'Annulée',declined:'Refusé'};
function OrderView(){const {t}=useLocale();const reduced=useReducedMotion();const cards=useAccountEntries('cards');const brandAssets=useBrandAssets();const [cardId,setCardId]=useState('');const {id}=useParams(),{clearPurchased}=useContext(CartContext);const [order,setOrder]=useState(null),[error,setError]=useState(''),[busy,setBusy]=useState(false),[choice,setChoice]=useState('approve'),[locked,setLocked]=useState(false);const key='bro-world-payment-'+id;const lock=useRef(false);
 const refreshSequence=useRef(0);
 const refresh=async(signal,quiet=false)=>{const sequence=++refreshSequence.current;try{const next=await call('/api/orders/'+encodeURIComponent(id),{signal});if(signal?.aborted||sequence!==refreshSequence.current||lock.current)return;setOrder(next);if(next.payment_choice){setChoice(next.payment_choice);setLocked(true)}if(!quiet)setError('')}catch(e){if(!quiet&&!signal?.aborted&&sequence===refreshSequence.current)setError(e.message)}};
 const watching=Boolean(order?.id===id&&!busy&&locked&&['pending','reserved','authorized','compensating'].includes(order.status));
 useVisibleRefresh(watching,signal=>refresh(signal,true),15000);
 useEffect(()=>{setOrder(null);setError('');setCardId('');const saved=sessionStorage.getItem(key);setChoice(saved||'approve');setLocked(!!saved);const controller=new AbortController();refresh(controller.signal);return()=>{controller.abort();refreshSequence.current++}},[id]);
 const selectedCard=cards.items.find(card=>card.id===cardId);
 const mixed=Boolean(order?.gift_card&&Number(order.gift_card.payable_cents)>0);
 const realPay=async(action)=>{if(lock.current||!mixed)return;lock.current=true;refreshSequence.current++;setBusy(true);setError('');try{const result=await call('/api/orders/'+encodeURIComponent(id)+'/payment/'+action,{method:'POST'});setOrder(result);if(result.external_payment?.url){const url=new URL(result.external_payment.url);const origins={stripe:'https://checkout.stripe.com',paypal:'https://www.paypal.com'};if(!Object.hasOwn(origins,result.external_payment.provider)||url.origin!==origins[result.external_payment.provider]||url.username||url.password)throw new Error('Invalid checkout URL');window.location.assign(url.href);return}if(result.status==='paid'){clearPurchased(result.items);sessionStorage.removeItem(key)}else if(result.external_payment?.status==='review')setError('Payment under review')}catch(e){setError(e.message)}finally{setBusy(false);lock.current=false}};
 const pay=async()=>{if(mixed)return realPay('start');if(lock.current)return;refreshSequence.current++;const paymentChoice=order?.gift_card?'approve':locked?choice:(selectedCard?.scenario||choice);setChoice(paymentChoice);lock.current=true;setBusy(true);setError('');try{sessionStorage.setItem(key,paymentChoice);setLocked(true);const result=await call('/api/orders/'+id+'/checkout',{method:'POST',body:{choice:paymentChoice}});setOrder(result);if(result.status==='paid'){clearPurchased(result.items);sessionStorage.removeItem(key)}else if(result.status==='cancelled')sessionStorage.removeItem(key)}catch(e){setError(e.message)}finally{setBusy(false);lock.current=false}};
 if(!order)return <>{error?<p className="error">{t(error)}</p>:<StoreSkeleton kind="order"/>}<button onClick={()=>refresh()}><T>{"Actualiser"}</T></button></>;
 const finished=['paid','cancelled'].includes(order.status), paid=order.status==='paid';
 const heading=t(paid?'order.confirmedTitle':finished?'Commande annulée':'Paiement');
 return <section className="customer-page customer-payment bw-order-page" aria-label={heading}>
  <nav className="product-breadcrumb" aria-label={t("Fil d’Ariane")}><Link to="/orders">{t("Mes commandes")}</Link><span>/</span><span aria-current="page">{heading}</span></nav>
  <div className="bw-v3-order-edition"><span className="bw-v3-page-kicker">BRO WORLD / {t("Mes commandes")}</span><small>{order.id}</small></div>
  <div className="bw-order-layout">
   <section className="card bw-order-main">
    {finished?<div className="bw-order-result" data-result={paid?'success':'cancelled'}>
      <motion.span className="bw-order-result-icon" initial={reduced?false:{scale:.8,opacity:0}} animate={{scale:1,opacity:1}} transition={{duration:reduced?0:.25}}>{paid?<CheckCircle2 aria-hidden="true"/>:<XCircle aria-hidden="true"/>}</motion.span>
      <div><h1>{heading}</h1><p>{t(paid?(order.gift_card?'Gift card payment confirmed.':'Le paiement simulé a été accepté et le stock confirmé.'):(order.gift_card?'Gift card reservation released.':'La commande a été annulée. Aucun paiement réel effectué.'))}</p></div>
      <div className="bw-order-actions"><Link className="btn" to="/catalog">{t("Retour au catalogue")}<ArrowRight size={16} aria-hidden="true"/></Link>{paid&&<Link className="btn secondary" to="/profile?tab=invoices"><FileText size={17} aria-hidden="true"/>{t("account.invoices")}</Link>}</div>
     </div>:<>
      <div className="bw-order-heading"><div><h1>{heading}</h1><p className="muted">{t(statusLabels[order.status]||order.status)}</p></div><IconButton icon={RefreshCw} label={t('Actualiser')} disabled={busy} onClick={refresh}/></div>
      {order.gift_card?<div className="bw-payment-demo-notice"><ShieldCheck size={21}/><p>{t(mixed?'Pay the remaining amount securely.':'Order fully covered by gift card.')}</p></div>:<><div className="bw-payment-demo-notice"><ShieldCheck size={21} aria-hidden="true"/><p>{t("Mode démonstration — aucun débit, aucune donnée bancaire.")}</p></div>
      <div className="bw-order-methods"><div className="bw-order-subheading"><h2>{t("Moyens de paiement")}</h2><Link className="bw-order-text-link" to="/payment-sandbox"><FlaskConical size={15} aria-hidden="true"/>{t("payment.lab.title")}</Link></div><BrandLogoList items={brandAssets.paymentMethods} label={t("Moyens de paiement")}/></div>
      {!locked&&<><RadioCardGroup name="demo-payment" legend={t('checkout.demoMethod')} value={cardId?'':choice} disabled={busy} onChange={value=>{setCardId('');setChoice(value)}} options={[{value:'approve',title:t('checkout.demoApprove'),description:t('payment.approveHelp'),icon:CheckCircle2},{value:'decline',title:t('checkout.demoDecline'),description:t('payment.declineHelp'),icon:XCircle}]}/><p className="bw-payment-hint">{t('checkout.demoOptional')}</p>
      <div className="bw-order-saved-card"><div className="bw-order-subheading"><h2><CreditCard size={18} aria-hidden="true"/>{t("Carte de démonstration")}</h2><Link className="bw-order-text-link" to={'/profile?return='+encodeURIComponent('/orders/'+id)}>{t("Gérer mes cartes de démonstration")}</Link></div>
      {cards.loading?<p role="status">{t("Chargement des cartes…")}</p>:cards.error?<p className="error" role="alert">{t(cards.error)}</p>:<select aria-label={t("Carte de démonstration")} value={cardId} disabled={busy} onChange={e=>setCardId(e.target.value)}><option value="">{t("Choisir une carte")}</option>{cards.items.map(card=><option key={card.id} value={card.id}>{card.label}</option>)}</select>}</div></>}</>}
     </>}
    <OrderProgress status={order.status} reason={order.last_error}/>
    {watching&&<p className="bw-auto-refresh-note"><RefreshCw size={14} aria-hidden="true"/>{t('Status refreshes automatically while this page is visible.')}</p>}
    {order.last_error&&<p className="notice" role="status">{t(order.last_error)}{order.status==='cancelled'&&order.last_error==='Insufficient stock'&&<> · <Link to="/cart">{t('Panier')}</Link></>}</p>}
    {error&&<p className="error" role="alert">{t(error)} — {t('order.resume')}</p>}
    <div className="bw-order-address"><MapPin size={21} aria-hidden="true"/><div><h2>{t("Livraison")}</h2><address><strong>{order.shipping.name}</strong><span>{order.shipping.address}</span><span>{order.shipping.postalCode} {order.shipping.city}</span><span>{order.shipping.country}</span></address></div></div>
    {!finished&&<div className="bw-order-pay-actions">{mixed&&order.status!=='pending'&&<button type="button" className="btn secondary" disabled={busy} onClick={()=>realPay('refresh')}>{t('Check payment')}</button>}<button className="btn" disabled={busy} onClick={pay}>{busy?t('Traitement en cours...'):mixed?t(order.status==='pending'?'Continue to secure payment':'Resume payment'):locked?t('Reprendre le traitement'):order.gift_card?t('Confirm gift card payment'):t('payment.pay',{amount:money(order)})}<ArrowRight size={18} aria-hidden="true"/></button></div>}
   </section>
   <aside className="card bw-order-summary"><h2>{t("Récapitulatif")}</h2>
    <div className="bw-order-items">{order.items.map(item=><div className="bw-order-item" key={item.id}><span className="bw-order-product-icon"><Package size={20} aria-hidden="true"/></span><div><strong>{item.name}</strong><small>{t('order.quantity',{count:item.quantity})}</small></div><strong>{money({cents:Number(item.cents)*item.quantity,currency:order.currency})}</strong></div>)}</div>
    <dl className="bw-order-totals">{order.price_breakdown?.total_discount_cents>0&&<div><dt>{t("You save")}</dt><dd className="bw-sale-saving">{money({cents:order.price_breakdown.total_discount_cents,currency:order.currency})}</dd></div>}<div><dt>{t('order.subtotal')}</dt><dd>{money({cents:order.items.reduce((sum,item)=>sum+Number(item.cents)*item.quantity,0),currency:order.currency})}</dd></div>{order.pricing&&<div><dt>{order.pricing.campaign_name||t('Coupon')+' '+order.pricing.coupon}</dt><dd>− {money({cents:order.pricing.discount_cents,currency:order.currency})}</dd></div>}<div className="bw-order-grand-total"><dt>{t('Total')}</dt><dd>{money(order)}</dd></div>{order.gift_card&&<><div><dt>{t('Gift card amount')}</dt><dd>− {money({cents:order.gift_card.applied_cents,currency:order.currency})}</dd></div><div><dt>{t('Remaining payment')}</dt><dd>{money({cents:order.gift_card.payable_cents,currency:order.currency})}</dd></div></>}</dl>
    <div className="bw-order-summary-note"><ShieldCheck size={17} aria-hidden="true"/><span>{t("Démonstration : aucun frais de livraison ni taxe supplémentaire calculés.")}</span></div>
   </aside>
  </div>
  {paid&&<OrderReturns key={order.id} call={call} order={order}/>}
 </section>;
}
export function OrderPage(){return <Authenticated skeleton="order"><OrderView/></Authenticated>}
function OrderList(){
 const {t,locale}=useLocale();const [data,setData]=useState(null),[error,setError]=useState('');
 useEffect(()=>{let active=true;call('/api/orders').then(x=>active&&setData(x)).catch(e=>active&&setError(e.message));return()=>{active=false}},[]);
 const formatDate=value=>{const date=new Date(value);return value&&!Number.isNaN(date.getTime())?new Intl.DateTimeFormat(locale,{dateStyle:'medium',timeStyle:'short'}).format(date):value};
 return <section className="customer-page customer-orders" aria-label={t("Mes commandes")}><header className="bw-v3-brand-heading bw-v3-orders-heading"><span className="bw-v3-page-kicker">BRO WORLD / {t("Mes commandes")}</span><h1>{t("Mes commandes")}</h1></header>{error?<p className="error" role="alert">{t(error)}</p>:!data?<StoreSkeleton kind="orders"/>:data.items.length===0?<div className="card customer-empty"><Package aria-hidden="true"/><h2><T>{"Aucune commande."}</T></h2><Link className="btn" to="/catalog"><T>{"Découvrir le catalogue"}</T></Link></div>:<div className="customer-order-grid">{data.items.map(o=><Link className="card customer-order-card" key={o.id} to={'/orders/'+o.id}><div className="customer-order-top"><span className="customer-order-icon"><Package aria-hidden="true"/></span><span className="customer-order-status" data-status={o.status}>{t(statusLabels[o.status]||o.status)}</span></div><time dateTime={o.created_at}>{formatDate(o.created_at)}</time><h2>{money(o)}</h2><small className="customer-order-id">{o.id}</small><div className="customer-order-link"><T>{"Voir la commande →"}</T><ArrowRight aria-hidden="true" size={18}/></div></Link>)}</div>}</section>
}
export function Orders(){return <Authenticated skeleton="orders"><OrderList/></Authenticated>}
