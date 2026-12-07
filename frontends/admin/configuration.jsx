import {ThemeCustomizer} from './theme-customizer.jsx';
import {ThemeGallery} from './theme-gallery.jsx';
import {normalizePalette} from '../shared/theme-model.js';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import {ActionBar} from '../shared/components/ActionBar';
import {JsonEditor} from '../shared/components/JsonEditor';
import {useEffect, useState, useId} from 'react';
import {BrandLogoList} from '../shared/brand-logos';
import {themeVariables} from '../shared/shop-config';
import {PageHeader} from '../shared/ui';
import {isFormDirty} from '../shared/forms/dirty-model.js';
import {useUnsavedChanges} from '../shared/forms/useUnsavedChanges';
import {FormStatus} from '../shared/forms/FormStatus';

const endpoint = '/api/configuration/admin/shop';
const groups = {
  Identité: {shopTitle: 'Nom de la boutique', shopDescription: 'Description', logo: 'URL du logo', favicon: 'URL du favicon', signature: 'Signature'},
  Contact: {phone: 'Téléphone', email: 'E-mail', whatsappNumber: 'WhatsApp', street: 'Rue', postalCode: 'Code postal', city: 'Ville', country: 'Pays', openingHours: 'Horaires', facebookUrl: 'Facebook', instagramUrl: 'Instagram'},
};
const logoGroups = {paymentMethods: 'Logos de paiement', shippingCarriers: 'Logos de livraison'};
const events = {
  configuration_imported: 'Configuration importée',
  configuration_draft_saved: 'Brouillon enregistré',
  configuration_published: 'Configuration publiée',
  configuration_restored: 'Version restaurée',
};

export function ConfigurationAdmin({call}) {
 const {t}=useLocale();
  const [record, setRecord] = useState(null);
  const [tab,setTab]=useState('identity');
  const tabId=useId();
  const tabs=[['identity','Identité'],['contact','Contact'],['theme','Thème'],['logos','Logos de paiement'],['json','JSON'],['preview','Aperçu de la boutique'],['history','Historique']];
  const [settings, setSettings] = useState(null);
  const [history, setHistory] = useState([]);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  function show(next) {
    setRecord(next);
    setSettings(next.settings);
  }

  async function load() {
    setBusy(true);
    setError('');
    setNotice('');
    try {
      show(await call(endpoint));
      setHistory((await call(endpoint + '/history')).items);
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  useEffect(() => { load(); }, []);

  const changed = Boolean(record && isFormDirty(record.settings,settings));
  const guard=useUnsavedChanges(changed);
  const hasDraft = record && record.version !== record.publishedVersion;
  const setField = (key, value) => setSettings(current => ({...current, [key]: value}));

  async function mutate(path, method, payload, message) {
    if(busy||!record)return;
    setBusy(true);
    setError('');
    setNotice('');
    try {
      show(await call(endpoint + path, {method, body: {version: record.version, ...payload}}));
      setNotice(message);
      setHistory((await call(endpoint + '/history')).items);
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  return <>
    <PageHeader title="Configuration de la boutique" description="Préparez vos modifications, prévisualisez-les et publiez-les."/>
    <div className="row">
      <button type="button" className="secondary" disabled={busy} onClick={() => {
        guard(load);
      }}><T>{"Recharger"}</T></button>
      {record&&<FormStatus dirty={changed} busy={busy}/>}
      {record && <span>{t('Révision')} {record.version} · {t('Publiée')} {record.publishedVersion}{hasDraft && ' · '+t('Brouillon disponible')}</span>}
    </div>
    {error && <p className="error" role="alert">{t(error)}</p>}
    {notice && <p className="notice" role="status">{t(notice)}</p>}
    {!settings ? (busy && <p role="status"><T>{"Chargement…"}</T></p>) : <>
      <div className="bw-product-tabs configuration-tabs" role="tablist" aria-label={t('Configuration de la boutique')}>{tabs.map(([id,label],i)=><button key={id} type="button" role="tab" id={tabId+'-'+id} aria-controls={tabId+'-panel-'+id} aria-selected={tab===id} tabIndex={tab===id?0:-1} onClick={()=>setTab(id)} onKeyDown={e=>{let next;if(e.key==='Home')next=0;else if(e.key==='End')next=tabs.length-1;else if(e.key==='ArrowRight'||e.key==='ArrowLeft'){const rtl=document.documentElement.dir==='rtl';next=(i+((e.key==='ArrowRight')!==rtl?1:-1)+tabs.length)%tabs.length}else return;e.preventDefault();setTab(tabs[next][0]);document.getElementById(tabId+'-'+tabs[next][0])?.focus()}}>{t(label)}</button>)}</div>
      <section role="tabpanel" id={tabId+'-panel-json'} aria-labelledby={tabId+'-json'} hidden={tab!=='json'}><JsonEditor value={settings} onApply={setSettings} disabled={busy}/></section><form onInvalid={event=>{const panel=event.target.closest('[role=tabpanel]');if(panel?.hidden){event.preventDefault();const id=panel.id.slice((tabId+'-panel-').length);setTab(id);requestAnimationFrame(()=>event.target.reportValidity())}}} onSubmit={event => {
        event.preventDefault();
        mutate('/draft', 'PUT', {settings}, 'Brouillon enregistré.');
      }}>
        <fieldset className="configuration-fields" disabled={busy}>
          <div className="grid">
            {Object.entries(groups).map(([group, fields]) => {const id=group==='Identité'?'identity':'contact';return <section key={group} className="card" role="tabpanel" id={tabId+'-panel-'+id} aria-labelledby={tabId+'-'+id} hidden={tab!==id}>
              <h2>{t(group)}</h2>
              {Object.entries(fields).map(([key, label]) => <label key={key}>{t(label)}
                {key === 'shopDescription' ?
                  <textarea maxLength={2000} value={settings[key]} onChange={event => setField(key, event.target.value)}/> :
                  <input required={key === 'shopTitle'} type={key === 'email' ? 'email' : 'text'}
                    maxLength={['logo', 'favicon'].includes(key) ? 2048 : 250}
                    value={settings[key]} onChange={event => setField(key, event.target.value)}/>}
              </label>)}
            </section>})}
            <section className="card" role="tabpanel" id={tabId+'-panel-theme'} aria-labelledby={tabId+'-theme'} hidden={tab!=='theme'}>
              <h2><T>{"Thème"}</T></h2>{tab==='theme'&&<ThemeGallery tokens={settings.storefrontTokens} value={settings.storefrontTheme} onChange={value=>setField('storefrontTheme',value)}/>}{tab==='theme'&&<ThemeCustomizer theme={settings.storefrontTheme} value={settings.storefrontTokens} onChange={value=>setField('storefrontTokens',value)}/>}<div className="bw-theme-presets">{Object.keys(settings.themes||{}).map(name=>{const palette=normalizePalette({...settings,theme:name});return <button type="button" className="secondary bw-theme-preset" key={name} aria-pressed={settings.theme===name} onClick={()=>setField('theme',name)}><span className="bw-theme-swatches" aria-hidden="true">{Object.entries(palette).map(([key,color])=><i key={key} style={{backgroundColor:color}}/>)}</span><strong>{name}</strong></button>})}</div><div className="bw-theme-live-preview" style={themeVariables(settings)}><div className="bw-theme-preview-header">{settings.shopTitle}</div><div className="bw-theme-preview-body"><strong>{t('Aperçu de la boutique')}</strong><span className="bw-theme-preview-action">{t('Catalogue')}</span></div></div>
              <label><T>{"Palette"}</T><select value={settings.theme} onChange={event => setField('theme', event.target.value)}>
                {Object.keys(settings.themes||{}).map(name => <option key={name}>{name}</option>)}
              </select></label>
              {Object.entries(normalizePalette(settings)).map(([key, color]) => <label key={key}>{key}
                <input type="color" value={color} onChange={event => setField('themes', {
                  ...settings.themes, [settings.theme]: {...settings.themes[settings.theme], [key]: event.target.value},
                })}/>
              </label>)}
            </section>
          </div>
          <div role="tabpanel" id={tabId+'-panel-logos'} aria-labelledby={tabId+'-logos'} hidden={tab!=='logos'}>{Object.entries(logoGroups).map(([key, label]) => <section className="card" key={key}>
            <h2>{t(label)}</h2>
            <p className="muted">{t('Format du logo')} · https://cdn.simpleicons.org/identifiant/RRGGBB</p>
            {(settings[key] || []).map((item, index) => <div className="row" key={index}>
              {Object.entries({id: 'Identifiant', name: 'Nom', logoUrl: 'URL du logo'}).map(([field, text]) => <label key={field}>{t(text)}
                <input required value={item[field]} onChange={event => setField(key,
                  settings[key].map((current, position) => position === index ? {...current, [field]: event.target.value} : current))}/>
              </label>)}
              <button type="button" className="secondary" onClick={() => setField(key, settings[key].filter((_, position) => position !== index))}><T>{"Retirer"}</T></button>
            </div>)}
            <button type="button" className="secondary" disabled={(settings[key] || []).length >= 20} onClick={() => setField(key, [
              ...(settings[key] || []), {id: '', name: '', logoUrl: ''},
            ])}><T>{"Ajouter un logo"}</T></button>
          </section>)}</div>
          <ActionBar>
            <button disabled={!changed}><T>{"Enregistrer le brouillon"}</T></button>
            <button type="button" disabled={changed || !hasDraft} onClick={() => mutate('/publish', 'POST', {}, 'Configuration publiée.')}><T>{"Publier"}</T></button>
          </ActionBar>
        </fieldset>
      </form>
      <section className="card configuration-preview" role="tabpanel" id={tabId+'-panel-preview'} aria-labelledby={tabId+'-preview'} hidden={tab!=='preview'} style={themeVariables(settings)}>
        <h2><T>{"Aperçu de la boutique"}</T></h2>
        <div className="configuration-preview-header">
          {settings.logo.startsWith('https://') && <img src={settings.logo} width="44" height="34" alt="" referrerPolicy="no-referrer"/>}
          <strong>{settings.shopTitle}</strong>
        </div>
        <p>{settings.shopDescription}</p>
        <div className="row">
          <BrandLogoList items={settings.paymentMethods?.filter(item => item.logoUrl.startsWith('https://cdn.simpleicons.org/'))} label={t("Paiement")}/>
          <BrandLogoList items={settings.shippingCarriers?.filter(item => item.logoUrl.startsWith('https://cdn.simpleicons.org/'))} label={t("Livraison")}/>
        </div>
        <p>{[settings.street, settings.postalCode, settings.city, settings.country, settings.email, settings.phone].filter(Boolean).join(' · ')}</p>
      </section>
      <section className="card" role="tabpanel" id={tabId+'-panel-history'} aria-labelledby={tabId+'-history'} hidden={tab!=='history'}>
        <h2><T>{"Historique"}</T></h2>
        <ul>{history.map(row => <li key={row.version}>
          <strong>v{row.version} · {t(events[row.type])}</strong> <span>{row.recorded_at} UTC · {row.actor}</span>
          {row.source_version && <span> · {t('depuis')} v{row.source_version}</span>}{' '}
          <button type="button" className="secondary" disabled={busy || changed || Number(row.version) === record.publishedVersion}
            onClick={() => {
              if (window.confirm(t("Publier cette ancienne configuration comme nouvelle révision ?"))) {
                mutate('/history/' + row.version + '/restore', 'POST', {}, 'Révision restaurée et publiée.');
              }
            }}><T>{"Restaurer"}</T></button>
        </li>)}</ul>
        {history.length >= 30 && <button type="button" className="secondary" disabled={busy} onClick={async () => {
          setBusy(true);
          try {
            const {items} = await call(endpoint + '/history?before=' + history.at(-1).version);
            if (items.length) setHistory([...history, ...items]);
            else setNotice('Toutes les révisions sont affichées.');
          } catch (error) {
            setError(error.message);
          } finally {
            setBusy(false);
          }
        }}><T>{"Révisions précédentes"}</T></button>}
      </section>
    </>}
  </>;
}
