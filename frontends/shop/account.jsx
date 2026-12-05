import {StoreSkeleton,ProductGridSkeleton} from './skeletons';
import {UserRound,MapPin,CreditCard,ReceiptText,Heart,Gift,Camera,Upload,Trash2} from 'lucide-react';
import {T,useLocale} from '../shared/locale';
import {useEffect, useState,useRef} from 'react';
import './account-experience.css';
import {Link, useSearchParams} from 'react-router-dom';
import {Authenticated, call, useAccountEntries} from './commerce';
import {AccountInvoices} from './account-invoices';
import {SelectionPage} from './selection-pages';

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
  const avatarInput=useRef(null);

  useEffect(() => {
    let active = true;
    const profile = call(endpoint).catch(error => {
      if (error.status === 404) return null;
      throw error;
    });
    Promise.all([profile, call(endpoint + '/details')])
      .then(([profile, details]) => {
        if (active) {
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
      setDetails(await call(endpoint + '/details', {method: 'PUT', body: details}));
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
        <label><T>{"Nom affiché"}</T><input required maxLength={160} value={displayName} onChange={e => setDisplayName(e.target.value)}/></label>
        <label><T>{"E-mail"}</T><input type="email" autoComplete="email" readOnly value={details.email || ''}/></label>
        <label><T>{"Téléphone"}</T><input type="tel" autoComplete="tel" maxLength={40} value={details.phone} onChange={e => setDetails({...details, phone: e.target.value})}/></label>
        <div className="account-form-actions"><button><T>{"Enregistrer mes informations"}</T></button></div>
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
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const reset = () => { setId(null); setForm(empty); };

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
    <ul className="account-entries">{items.map(({id, ...item}) => <li key={id}>
      <strong>{item.label}</strong>
      <p>{addresses ? [item.name, item.address, item.postalCode + ' ' + item.city, item.country].join(' · ')
        : t(item.scenario === 'approve' ? 'Paiement accepté' : 'Paiement refusé')}</p>
      <div className="row">
        <button type="button" className="secondary" disabled={busy} onClick={() => {setForm(item); setId(id);}}><T>{"Modifier"}</T></button>
        <button type="button" className="danger" disabled={busy} onClick={() => remove(id)}><T>{"Supprimer"}</T></button>
      </div>
    </li>)}</ul>
    <form onSubmit={save}>
      <fieldset disabled={busy || loading || !!loadError} className={addresses ? "account-form-fields" : undefined}>
        <legend>{t(id ? 'Modifier l’entrée' : addresses ? 'Ajouter une adresse' : 'Ajouter une carte de test')}</legend>
        {(addresses ? addressFields : [['label', 'Libellé de la carte', 80]]).map(([key, label, max]) =>
          <label key={key}>{t(label)}<input required maxLength={max} value={form[key]} onChange={e => setForm({...form, [key]: e.target.value})}/></label>)}
        {!addresses && <label><T>{"Scénario"}</T><select value={form.scenario} onChange={e => setForm({...form, scenario: e.target.value})}>
          <option value="approve"><T>{"Paiement accepté"}</T></option><option value="decline"><T>{"Paiement refusé"}</T></option>
        </select></label>}
        <div className="row account-form-actions"><button><T>{"Enregistrer"}</T></button>{id && <button type="button" className="secondary" onClick={reset}><T>{"Annuler"}</T></button>}</div>
      </fieldset>
    </form>
  </section>;
}

const tabs=[
 ['information','account.profile',UserRound],
 ['addresses','Mes adresses',MapPin],
 ['invoices','account.invoices',ReceiptText],
 ['wishlist','favorites',Heart],
 ['cards','Mes cartes de démonstration',CreditCard],
 ['loyalty','loyalty.title',Gift],
];
export function AccountPage() {
 const {t}=useLocale();
 const [params]=useSearchParams();
 const requested=params.get('tab');
 const active=tabs.some(([id])=>id===requested)?requested:'information';
 const returnTo=params.get('return');
 const validReturn=returnTo==='/checkout'||/^\/orders\/[a-f0-9-]{36}$/.test(returnTo||'');
 return <Authenticated skeleton="profile"><section className="customer-account customer-page account-tab-layout" aria-label={t('Mon profil')}>
  <nav className="account-navigation account-tabs" aria-label={t('account.navigation')}>
   {tabs.map(([id,label,Icon])=>{const next=new URLSearchParams(params);next.set('tab',id);return <Link key={id} to={{search:'?'+next.toString()}} aria-current={active===id?'page':undefined}><Icon size={18} aria-hidden="true"/><span>{t(label)}</span></Link>})}
  </nav>
  {validReturn&&<div className="account-return-link"><Link to={returnTo}><T>{"← Reprendre ma commande"}</T></Link></div>}
  <div className="account-tab-content" key={active}>
   {active==='information'&&<ProfileDetails/>}
   {active==='addresses'&&<AccountEntries kind="addresses"/>}
   {active==='invoices'&&<AccountInvoices embedded/>}
   {active==='wishlist'&&<SelectionPage kind="favorites" embedded/>}
   {active==='cards'&&<AccountEntries kind="cards"/>}
   {active==='loyalty'&&<LoyaltyPoints/>}
  </div>
 </section></Authenticated>;
}
