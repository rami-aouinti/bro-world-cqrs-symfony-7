import {useStorefrontTheme} from './themes/context.jsx';
import {LuxuryAccount} from './themes/luxury/Account.jsx';
import {MarketplaceAccount} from './themes/marketplace/Account.jsx';
import {NextAccount} from './themes/next/Account.jsx';
import {AccountNavigation,AccountSectionHeading,AccountEmpty} from './account-ui.jsx';
import {activeAccountTab,accountReturnPath} from './account-model.js';
import {StoreSkeleton,ProductGridSkeleton} from './skeletons';
import {UserRound,MapPin,CreditCard,ReceiptText,Heart,Gift,Package,Camera,Upload,Trash2,Pencil,Plus} from 'lucide-react';
import {T,useLocale} from '../shared/locale';
import {useEffect, useState,useRef} from 'react';
import './account-experience.css';
import {Link, useSearchParams, useLocation, useParams} from 'react-router-dom';
import {Authenticated, call, useAccountEntries, OrderList, OrderView} from './commerce';
import {AccountInvoices} from './account-invoices';
import {SelectionPage} from './selection-pages';

import {Modal} from '../shared/components/Modal';
import {FormStatus} from '../shared/forms/FormStatus';
import {isFormDirty} from '../shared/forms/dirty-model.js';
import {useUnsavedChanges} from '../shared/forms/useUnsavedChanges';
import {LoyaltyPoints} from './loyalty';

const endpoint = '/api/users/me';
const addressFields = [
  ['label', 'Libellé', 80],
  ['name', 'Prénom et nom', 200],
  ['address', 'Rue et numéro', 200],
  ['city', 'Ville', 200],
  ['postalCode', 'Code postal', 200],
  ['country', 'Pays', 200],
];
const emptyAddress = Object.fromEntries(addressFields.map(([key]) => [key, '']));
const emptyCard = {label: '', scenario: 'approve'};

function ProfileDetails() {
 const {t}=useLocale();
  const [details, setDetails] = useState(null);
  const [displayName, setDisplayName] = useState('');
  const [busy, setBusy] = useState(false);
  const [reading, setReading] = useState(false);
  const [error, setError] = useState('');
  const [saved, setSaved] = useState(false);
  const avatarInput=useRef(null),baseline=useRef(null);
  const dirty=Boolean(baseline.current&&isFormDirty(baseline.current,{displayName,details}));
  useUnsavedChanges(dirty);

  useEffect(() => {
    let active = true;
    const profile = call(endpoint).catch(error => {
      if (error.status === 404) return null;
      throw error;
    });
    Promise.all([profile, call(endpoint + '/details')])
      .then(([profile, details]) => {
        if (active) {
          baseline.current={displayName:profile?.display_name||'',details};
          setDisplayName(profile?.display_name || '');
          setDetails(details);
        }
      })
      .catch(error => { if (active) setError(error.message); });
    return () => { active = false; };
  }, []);

  function changeAvatar(event) {
    const file = event.target.files[0];
    if (!file) return;
    if (file.size > 512000 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
      setError('Choisissez une photo JPEG, PNG ou WebP de 500 Kio maximum.');
      event.target.value = '';
      return;
    }
    const reader = new FileReader();
    setReading(true);
    setSaved(false);
    setError('');
    reader.onload = () => setDetails(current => ({...current, avatar: reader.result}));
    reader.onerror = () => setError('Impossible de lire la photo.');
    reader.onloadend = () => setReading(false);
    reader.readAsDataURL(file);
    event.target.value = '';
  }

  async function save(event) {
    event.preventDefault();
    setBusy(true);
    setSaved(false);
    setError('');
    try {
      await call(endpoint, {method: 'PUT', body: {display_name: displayName}});
      const updated=await call(endpoint + '/details', {method: 'PUT', body: details});
      baseline.current={displayName,details:updated};setDetails(updated);
      setSaved(true);
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  return <section className="account-panel">
    {error && <p className="error" role="alert">{t(error)}</p>}
    {!details ? (!error && <StoreSkeleton kind="fields"/>) : <form onSubmit={save}>
      <fieldset disabled={busy || reading} className="account-form-fields">
        <div className="account-avatar-controls">
        <div className="bw-avatar-frame">{details.avatar?<img className="account-avatar" src={details.avatar} width="104" height="104" alt={t("Photo de profil")}/>:<span className="bw-avatar-placeholder">{displayName.trim()?displayName.trim().split(/\s+/).slice(0,2).map(s=>s[0]).join('').toUpperCase():<UserRound size={42}/>}</span>}<button type="button" className="bw-avatar-camera" aria-label={t('profile.changePhoto')} onClick={()=>avatarInput.current?.click()}><Camera size={19}/></button></div>
        <div className="bw-avatar-copy"><h3>{t('Photo de profil')}</h3><p>{t('profile.photoHint')}</p><div className="bw-avatar-actions"><input ref={avatarInput} className="bw-avatar-input" type="file" accept="image/jpeg,image/png,image/webp" aria-label={t('Photo de profil')} onChange={changeAvatar}/><button type="button" className="secondary" onClick={()=>avatarInput.current?.click()}><Upload size={16}/>{t(reading?'Traitement...':'profile.changePhoto')}</button>{details.avatar&&<button type="button" className="secondary bw-avatar-remove" onClick={()=>{setSaved(false);setDetails(current=>({...current,avatar:null}))}}><Trash2 size={16}/>{t('Retirer la photo')}</button>}</div></div>
        </div>
        <label><T>{"Nom affiché"}</T><input required maxLength={160} value={displayName} onChange={e => {setSaved(false);setDisplayName(e.target.value)}}/></label>
        <label><T>{"E-mail"}</T><input type="email" autoComplete="email" readOnly value={details.email || ''}/></label>
        <label><T>{"Téléphone"}</T><input type="tel" autoComplete="tel" maxLength={40} value={details.phone} onChange={e => {setSaved(false);setDetails({...details, phone: e.target.value})}}/></label>
        <div className="account-form-actions"><FormStatus dirty={dirty} busy={busy}/><button disabled={!dirty}><T>{"Enregistrer mes informations"}</T></button></div>
      </fieldset>
    </form>}
    {saved && <p role="status"><T>{"Informations enregistrées."}</T></p>}
  </section>;
}

function AccountEntries({kind}) {
 const {t}=useLocale();
  const addresses = kind === 'addresses';
  const empty = addresses ? emptyAddress : emptyCard;
  const {items, setItems, error: loadError, loading} = useAccountEntries(kind);
  const [form, setForm] = useState(empty);
  const [id, setId] = useState(null);
  const [editing,setEditing]=useState(false),[deleteTarget,setDeleteTarget]=useState(null);
  const initial=useRef(empty);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const reset = () => { setId(null); setForm(empty); setEditing(false); };
  const dirty=editing&&isFormDirty(initial.current,form);
  const guard=useUnsavedChanges(dirty);
  const close=()=>{if(!busy)guard(reset)};
  const edit=(entryId,item)=>{initial.current=item;setForm(item);setId(entryId);setError('');setEditing(true)};

  async function save(event) {
    event.preventDefault();
    setBusy(true);
    setError('');
    const entryId = id || crypto.randomUUID();
    setId(entryId);
    try {
      const entry = await call(endpoint + '/' + kind + '/' + entryId, {method: 'PUT', body: form});
      setItems(current => current.some(item => item.id === entryId)
        ? current.map(item => item.id === entryId ? entry : item)
        : [...current, entry]);
      reset();
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function remove(entryId) {
    setBusy(true);
    setError('');
    try {
      await call(endpoint + '/' + kind + '/' + entryId, {method: 'DELETE'});
      setItems(current => current.filter(item => item.id !== entryId));
      if (id === entryId) reset();
      setDeleteTarget(null);
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  return <section className="account-panel">
    {!addresses && <p><T>{"Choisissez un scénario de test pour chaque carte. Aucun numéro de carte n’est demandé."}</T></p>}
    {loading && <StoreSkeleton kind={addresses?'addresses':'rows'}/>}
    {(error || loadError) && <p className="error" role="alert">{t(error || loadError)}</p>}
    <AccountSectionHeading title={addresses?'Mes adresses':'Mes cartes de démonstration'} icon={addresses?MapPin:CreditCard} actions={<button type="button" disabled={busy||loading||!!loadError} onClick={()=>edit(null,empty)}><Plus size={17} aria-hidden="true"/>{t(addresses?'Ajouter une adresse':'Ajouter une carte de test')}</button>}/>
    {!loading&&!loadError&&!items.length&&<AccountEmpty icon={addresses?MapPin:CreditCard} title="No saved entries"/>}
    <ul className={'account-entries bw-entry-grid'+(addresses?' bw-address-grid':'')}>{items.map(({id, ...item}) => <li key={id} className={'bw-entry-card'+(addresses?' bw-address-card':'')}>
      {addresses?<><div className="bw-address-top"><span className="bw-address-icon"><MapPin size={22} aria-hidden="true"/></span><strong>{item.label}</strong></div><address className="bw-address-body"><strong>{item.name}</strong><span>{item.address}</span><span>{[item.postalCode,item.city].filter(Boolean).join(' ')}</span><span>{item.country}</span></address></>:<><strong>{item.label}</strong><p>{t(item.scenario === 'approve' ? 'Paiement accepté' : 'Paiement refusé')}</p></>}
      <div className={addresses?'bw-address-actions':'row'}>
        <button type="button" className="secondary" aria-label={t('Modifier')+' — '+item.label} title={t('Modifier')} disabled={busy} onClick={()=>edit(id,item)}><Pencil size={17} aria-hidden="true"/>{!addresses&&<T>{"Modifier"}</T>}</button>
        <button type="button" className="danger" aria-label={t('Supprimer')+' — '+item.label} title={t('Supprimer')} disabled={busy} onClick={()=>{setError('');setDeleteTarget(id)}}><Trash2 size={17} aria-hidden="true"/>{!addresses&&<T>{"Supprimer"}</T>}</button>
      </div>
    </li>)}</ul>
    {editing&&<Modal open onClose={close} closeDisabled={busy} title={id?'Modifier l’entrée':addresses?'Ajouter une adresse':'Ajouter une carte de test'} wide><form onSubmit={save}>
      {error&&<p role="alert" className="error">{t(error)}</p>}
      <fieldset disabled={busy || loading || !!loadError} className={addresses ? "account-form-fields" : undefined}>
        <legend>{t(id ? 'Modifier l’entrée' : addresses ? 'Ajouter une adresse' : 'Ajouter une carte de test')}</legend>
        {(addresses ? addressFields : [['label', 'Libellé de la carte', 80]]).map(([key, label, max]) =>
          <label key={key}>{t(label)}<input required maxLength={max} value={form[key]} onChange={e => setForm({...form, [key]: e.target.value})}/></label>)}
        {!addresses && <label><T>{"Scénario"}</T><select value={form.scenario} onChange={e => setForm({...form, scenario: e.target.value})}>
          <option value="approve"><T>{"Paiement accepté"}</T></option><option value="decline"><T>{"Paiement refusé"}</T></option>
        </select></label>}
        <div className="row account-form-actions"><FormStatus dirty={dirty} busy={busy}/><button><T>{"Enregistrer"}</T></button><button type="button" className="secondary" onClick={close}><T>{"Annuler"}</T></button></div>
      </fieldset>
    </form></Modal>}
    {deleteTarget&&<Modal open title="Supprimer" onClose={()=>setDeleteTarget(null)} closeDisabled={busy}><p>{t('Delete this saved entry?')}</p>{error&&<p role="alert">{t(error)}</p>}<div className="row"><button type="button" className="secondary" disabled={busy} onClick={()=>setDeleteTarget(null)}>{t('Annuler')}</button><button type="button" className="danger" disabled={busy} onClick={()=>remove(deleteTarget)}>{t('Supprimer')}</button></div></Modal>}
  </section>;
}

const tabs=[
 ['information','account.profile',UserRound],
 ['addresses','Mes adresses',MapPin],
 ['invoices','account.invoices',ReceiptText],
 ['wishlist','favorites',Heart],
 ['cards','Mes cartes de démonstration',CreditCard],
 ['loyalty','loyalty.title',Gift],
 ['orders','Mes commandes',Package],
];
export function AccountPage() {
 const {t}=useLocale(),theme=useStorefrontTheme();
 const [params]=useSearchParams();
 const requested=params.get('tab');
 const {pathname}=useLocation(),{id}=useParams();
 const active=pathname==='/orders'||pathname.startsWith('/orders/')?'orders':activeAccountTab(requested);
 const returnTo=params.get('return');
 const validReturn=accountReturnPath(returnTo);
 const accountContent=<div className="account-tab-content" key={active==='orders'?(id||'orders'):active}>
   {active==='information'&&<ProfileDetails/>}
   {active==='addresses'&&<AccountEntries kind="addresses"/>}
   {active==='invoices'&&<AccountInvoices embedded/>}
   {active==='wishlist'&&<SelectionPage kind="favorites" embedded/>}
   {active==='cards'&&<AccountEntries kind="cards"/>}
   {active==='loyalty'&&<LoyaltyPoints/>}
   {active==='orders'&&(id?<OrderView/>:<OrderList/>)}
  </div>;
 const returnLink=validReturn&&<div className="account-return-link"><Link to={returnTo}><T>{"← Reprendre ma commande"}</T></Link></div>;
 const ThemedAccount=theme==='next'?NextAccount:theme==='marketplace'?MarketplaceAccount:LuxuryAccount;
 if(theme==='luxury'||theme==='marketplace'||theme==='next')return <Authenticated skeleton="profile"><ThemedAccount tabs={tabs} active={active} params={params} returnLink={returnLink}>{accountContent}</ThemedAccount></Authenticated>;
 return <Authenticated skeleton="profile"><section className="customer-account customer-page account-tab-layout" aria-label={t('Mon profil')}>
  <AccountNavigation tabs={tabs} active={active} params={params}/>
  {returnLink}
  {accountContent}
 </section></Authenticated>;
}
