import {ActionBar} from '../shared/components/ActionBar';
import {JsonEditor} from '../shared/components/JsonEditor';
import {useEffect, useState} from 'react';
import {BrandLogoList} from '../shared/brand-logos';
import {themeVariables} from '../shared/shop-config';
import {PageHeader} from '../shared/ui';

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
  const [record, setRecord] = useState(null);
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

  const changed = record && JSON.stringify(record.settings) !== JSON.stringify(settings);
  const hasDraft = record && record.version !== record.publishedVersion;
  const setField = (key, value) => setSettings(current => ({...current, [key]: value}));

  async function mutate(path, method, payload, message) {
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
        if (!changed || window.confirm('Abandonner les modifications non enregistrées ?')) load();
      }}>Recharger</button>
      {record && <span>Révision {record.version} · Publiée {record.publishedVersion}{hasDraft && ' · Brouillon disponible'}</span>}
    </div>
    {error && <p className="error" role="alert">{error}</p>}
    {notice && <p className="notice" role="status">{notice}</p>}
    {!settings ? (busy && <p role="status">Chargement…</p>) : <>
      <JsonEditor value={settings} onApply={setSettings} disabled={busy}/><form onSubmit={event => {
        event.preventDefault();
        mutate('/draft', 'PUT', {settings}, 'Brouillon enregistré.');
      }}>
        <fieldset className="configuration-fields" disabled={busy}>
          <div className="grid">
            {Object.entries(groups).map(([group, fields]) => <section key={group} className="card">
              <h2>{group}</h2>
              {Object.entries(fields).map(([key, label]) => <label key={key}>{label}
                {key === 'shopDescription' ?
                  <textarea maxLength={2000} value={settings[key]} onChange={event => setField(key, event.target.value)}/> :
                  <input required={key === 'shopTitle'} type={key === 'email' ? 'email' : 'text'}
                    maxLength={['logo', 'favicon'].includes(key) ? 2048 : 250}
                    value={settings[key]} onChange={event => setField(key, event.target.value)}/>}
              </label>)}
            </section>)}
            <section className="card">
              <h2>Thème</h2>
              <label>Palette<select value={settings.theme} onChange={event => setField('theme', event.target.value)}>
                {Object.keys(settings.themes).map(name => <option key={name}>{name}</option>)}
              </select></label>
              {Object.entries(settings.themes[settings.theme]).map(([key, color]) => <label key={key}>{key}
                <input type="color" value={color} onChange={event => setField('themes', {
                  ...settings.themes, [settings.theme]: {...settings.themes[settings.theme], [key]: event.target.value},
                })}/>
              </label>)}
            </section>
          </div>
          {Object.entries(logoGroups).map(([key, label]) => <section className="card" key={key}>
            <h2>{label}</h2>
            <p className="muted">Format du logo · https://cdn.simpleicons.org/identifiant/RRGGBB</p>
            {(settings[key] || []).map((item, index) => <div className="row" key={index}>
              {Object.entries({id: 'Identifiant', name: 'Nom', logoUrl: 'URL du logo'}).map(([field, text]) => <label key={field}>{text}
                <input required value={item[field]} onChange={event => setField(key,
                  settings[key].map((current, position) => position === index ? {...current, [field]: event.target.value} : current))}/>
              </label>)}
              <button type="button" className="secondary" onClick={() => setField(key, settings[key].filter((_, position) => position !== index))}>Retirer</button>
            </div>)}
            <button type="button" className="secondary" disabled={(settings[key] || []).length >= 20} onClick={() => setField(key, [
              ...(settings[key] || []), {id: '', name: '', logoUrl: ''},
            ])}>Ajouter un logo</button>
          </section>)}
          <ActionBar>
            <button disabled={!changed}>Enregistrer le brouillon</button>
            <button type="button" disabled={changed || !hasDraft} onClick={() => mutate('/publish', 'POST', {}, 'Configuration publiée.')}>Publier</button>
          </ActionBar>
        </fieldset>
      </form>
      <section className="card configuration-preview" style={themeVariables(settings)}>
        <h2>Aperçu de la boutique</h2>
        <div className="configuration-preview-header">
          {settings.logo.startsWith('https://') && <img src={settings.logo} width="44" height="34" alt="" referrerPolicy="no-referrer"/>}
          <strong>{settings.shopTitle}</strong>
        </div>
        <p>{settings.shopDescription}</p>
        <div className="row">
          <BrandLogoList items={settings.paymentMethods?.filter(item => item.logoUrl.startsWith('https://cdn.simpleicons.org/'))} label="Paiement"/>
          <BrandLogoList items={settings.shippingCarriers?.filter(item => item.logoUrl.startsWith('https://cdn.simpleicons.org/'))} label="Livraison"/>
        </div>
        <p>{[settings.street, settings.postalCode, settings.city, settings.country, settings.email, settings.phone].filter(Boolean).join(' · ')}</p>
      </section>
      <section className="card">
        <h2>Historique</h2>
        <ul>{history.map(row => <li key={row.version}>
          <strong>v{row.version} · {events[row.type]}</strong> <span>{row.recorded_at} UTC · {row.actor}</span>
          {row.source_version && <span> · depuis v{row.source_version}</span>}{' '}
          <button type="button" className="secondary" disabled={busy || changed || Number(row.version) === record.publishedVersion}
            onClick={() => {
              if (window.confirm('Publier cette ancienne configuration comme nouvelle révision ?')) {
                mutate('/history/' + row.version + '/restore', 'POST', {}, 'Révision restaurée et publiée.');
              }
            }}>Restaurer</button>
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
        }}>Révisions précédentes</button>}
      </section>
    </>}
  </>;
}
