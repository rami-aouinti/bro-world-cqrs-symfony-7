import {Modal} from '../shared/components/Modal';
import {Button} from '../shared/ui';
import {Plus} from 'lucide-react';
import {Pagination} from '../shared/components/Pagination';
import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import {ActionBar} from '../shared/components/ActionBar';
import {RichEditor} from '../shared/components/RichEditor';
import {RichContent} from '../shared/components/RichContent';
import {useEffect, useState} from 'react';
import {EmptyState, LoadingState, PageHeader} from '../shared/ui';
import './blog.css';

const pagesPath = '/api/blog/admin/pages';
const categories = {company: 'Company', service: 'Service & Hilfe', legal: 'Rechtliches'};
const empty = {title: '', slug: '', category: 'company', description: '', position: 0};
const eventLabels = {draft_saved: 'Brouillon enregistré', published: 'Publication', unpublished: 'Retrait du shop', archived: 'Archivage', draft_restored: 'Brouillon restauré'};
const slugify = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-/, '').slice(0, 120).replace(/-$/, '');
const pagePath = id => pagesPath + '/' + encodeURIComponent(id);

function Editor({record, form, setForm, onSave, onClose, busy, changed}) {
 const {t}=useLocale();
  const update = (key, value) => setForm(current => ({...current, [key]: value}));
  const slugLocked = record?.slug_locked;
  return <div className="blog-workspace">
    <section className="card">
      <h2>{t(record ? 'Modifier la page' : 'Nouvelle page')}</h2>
      <form onSubmit={onSave}>
        <fieldset disabled={busy || !!record?.archived}>
          <label><T>{"Titre"}</T><input required maxLength={180} value={form.title} onChange={event => {
            const title = event.target.value;
            setForm(current => ({...current, title, slug: !record && current.slug === slugify(current.title) ? slugify(title) : current.slug}));
          }}/></label>
          <label>Slug<input required readOnly={slugLocked} pattern="[a-z0-9]+(?:-[a-z0-9]+)*" maxLength={120} value={form.slug} onChange={event => update('slug', event.target.value)}/></label>
          {slugLocked && <p className="muted"><T>{"L’adresse publique est conservée après la première publication."}</T></p>}
          <div className="blog-fields">
            <label><T>{"Catégorie"}</T><select value={form.category} onChange={event => update('category', event.target.value)}>
              {Object.entries(categories).map(([id, name]) => <option key={id} value={id}>{t(name)}</option>)}
            </select></label>
            <label><T>{"Position"}</T><input required type="number" min={0} max={10000} value={form.position} onChange={event => update('position', event.target.valueAsNumber)}/></label>
          </div>
          <RichEditor disabled={busy||!!record?.archived} value={form.description} onChange={value=>update('description',value)}/>
        </fieldset>
        <ActionBar>
          <button type="submit" disabled={!changed||busy||!!record?.archived}><T>{"Enregistrer le brouillon"}</T></button>
          <button type="button" className="secondary" disabled={busy} onClick={onClose}><T>{"Fermer l’éditeur"}</T></button>
        </ActionBar>
      </form>
    </section>
    <section className="card blog-preview" aria-label={t("Aperçu de la page")}>
      <h2><T>{"Aperçu"}</T></h2>
      <p className="muted">{t(categories[form.category])} · /pages/{form.slug}</p>
      <h3>{form.title || t('Titre de la page')}</h3>
      <RichContent className="blog-preview-content" value={form.description || 'Le contenu de la page apparaît ici.'}/>
    </section>
  </div>;
}

export function BlogAdmin({call}) {
 const {t}=useLocale();
  const [results, setResults] = useState(null);
  const [record, setRecord] = useState(null);
  const [form, setForm] = useState(null);
  const [history, setHistory] = useState(null);
  const [historyError, setHistoryError] = useState('');
  const [moreHistory, setMoreHistory] = useState(false);
  const [criteria, setCriteria] = useState('');
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState('');
  const [page, setPage] = useState(1);
  const [revision, setRevision] = useState(0);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const changed = !!form && (!record || Object.keys(empty).some(key => form[key] !== record[key]));

  useEffect(() => {
    let active = true;
    setResults(null);
    const params = new URLSearchParams({page, q: search, status});
    call(pagesPath + '?' + params)
      .then(data => { if (active) setResults(data); })
      .catch(error => { if (active) { setResults({items: [], total: 0, limit: 50}); setError(error.message); } });
    return () => { active = false; };
  }, [call, page, search, status, revision]);

  useEffect(() => {
    setHistory(null);
    setHistoryError('');
    if (!record) return;
    let active = true;
    call(pagePath(record.id) + '/history')
      .then(({items}) => { if (active) { setHistory(items); setMoreHistory(items.length === 30); } })
      .catch(error => { if (active) setHistoryError(error.message); });
    return () => { active = false; };
  }, [call, record?.id, record?.version]);

  function open(next, confirmDiscard = true) {
    if (confirmDiscard && changed && !window.confirm(t("Abandonner les modifications non enregistrées ?"))) return;
    setRecord(next);
    setForm(next ? Object.fromEntries(Object.keys(empty).map(key => [key, next[key]])) : {...empty});
  }

  function closeEditor() {
    if (busy) return;
    if (!changed || window.confirm(t('Abandonner les modifications non enregistrées ?'))) { setRecord(null); setForm(null); setError(''); }
  }

  async function mutate(path, method, body, message, archive = false) {
    if (busy) return;
    setBusy(true);
    setError('');
    setNotice('');
    try {
      const updated = await call(path, {method, body});
      if (archive) { setRecord(null); setForm(null); }
      else open(updated, false);
      setNotice(message);
      setRevision(value => value + 1);
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function loadOlder() {
    setBusy(true);
    setHistoryError('');
    try {
      const {items} = await call(pagePath(record.id) + '/history?before=' + history.at(-1).version);
      setHistory(current => [...current, ...items]);
      setMoreHistory(items.length === 30);
    } catch (error) {
      setHistoryError(error.message);
    } finally {
      setBusy(false);
    }
  }

  const action = (name, message) => mutate(pagePath(record.id) + '/' + name, 'PUT', {version: record.version}, message);
  return <>
    <PageHeader title="Blog & CMS" description="Préparez vos pages, contrôlez leur aperçu et publiez-les dans le shop." actions={<Button disabled={busy} onClick={()=>{setError('');open(null)}}><Plus size={16}/>{t('Nouvelle page')}</Button>}/>
    {!form && error && <p className="error" role="alert">{t(error)}</p>}
    {notice && <p className="notice" role="status">{t(notice)}</p>}
    <Modal open={!!form} onClose={closeEditor} wide title={record?'Modifier la page':'Nouvelle page'}>{form && <>
      {error && <p className="error" role="alert">{t(error)}</p>}
      {notice && <p className="notice" role="status">{t(notice)}</p>}
      <Editor record={record} form={form} setForm={setForm} busy={busy} changed={changed}
        onClose={closeEditor}
        onSave={event => {
          event.preventDefault();
          mutate(record ? pagePath(record.id) + '/draft' : pagesPath, record ? 'PUT' : 'POST',
            {...form, ...(record && {version: record.version})}, 'Brouillon enregistré.');
        }}/>
      {record && <section className="card">
        <h2><T>{"Publication et historique"}</T></h2>
        <p>{t('Révision')} {record.version} · {t(record.archived ? 'Archivée' : record.published ? 'En ligne' : 'Hors ligne')}</p>
        <div className="row">
          <button disabled={busy || changed || record.archived || !record.has_draft || !form.description.trim()}
            onClick={() => action('publish', 'Page publiée.')}><T>{"Publier"}</T></button>
          {record.published > 0 && <>
            <a className="btn secondary" href={'/pages/' + record.published_slug} target="_blank" rel="noreferrer"><T>{"Voir la page publiée"}</T></a>
            <button className="secondary" disabled={busy || changed} onClick={() => {
              if (window.confirm(t("Retirer cette page du shop ?"))) action('unpublish', 'Page retirée du shop.');
            }}><T>{"Dépublier"}</T></button>
          </>}
          {!record.archived && <button className="danger" disabled={busy || changed} onClick={() => {
            if (window.confirm(t("Archiver cette page et la retirer du shop ?"))) {
              mutate(pagePath(record.id) + '?version=' + record.version, 'DELETE', undefined, 'Page archivée.', true);
            }
          }}><T>{"Archiver"}</T></button>}
        </div>
        {historyError && <p className="error" role="alert">{t(historyError)}</p>}
        {history === null && !historyError && <LoadingState/>}
        {history && <ul>{history.map(row => <li key={row.version}>
          <strong>v{row.version} · {t(eventLabels[row.type])}</strong> <span>{row.recorded_at} UTC · {row.actor}</span>{' '}
          {row.restored_from && <span> · {t('depuis')} v{row.restored_from}</span>}{' '}
          <button className="secondary" disabled={busy || changed || (!record.archived && Number(row.version) === record.version)}
            onClick={() => mutate(pagePath(record.id) + '/history/' + row.version + '/restore', 'POST',
              {version: record.version}, 'Ancienne révision restaurée comme brouillon.')}><T>{"Restaurer en brouillon"}</T></button>
        </li>)}</ul>}
        {moreHistory && history?.length > 0 && <button className="secondary" disabled={busy} onClick={loadOlder}><T>{"Voir les révisions précédentes"}</T></button>}
      </section>}
    </>}</Modal>
    <section className="card">
      <h2><T>{"Pages"}</T></h2>
      <form className="row" onSubmit={event => {event.preventDefault(); setError(''); setPage(1); setSearch(criteria.trim()); setRevision(value => value + 1);}}>
        <label><T>{"Titre ou slug"}</T><input type="search" maxLength={120} value={criteria} onChange={event => setCriteria(event.target.value)}/></label>
        <label><T>{"Statut"}</T><select value={status} onChange={event => {setError(''); setPage(1); setStatus(event.target.value);}}>
          <option value=""><T>{"Tous"}</T></option><option value="published"><T>{"En ligne"}</T></option><option value="draft"><T>{"Brouillons hors ligne"}</T></option><option value="archived"><T>{"Archivées"}</T></option>
        </select></label>
        <button><T>{"Rechercher"}</T></button>
      </form>
      {!results ? <LoadingState/> : results.items.length === 0 ? <EmptyState title="Aucune page"/> : <div className="tablewrap">
        <table><thead><tr><th><T>{"Titre"}</T></th><th><T>{"Catégorie"}</T></th><th><T>{"Statut"}</T></th><th><T>{"Action"}</T></th></tr></thead>
          <tbody>{results.items.map(item => <tr key={item.id}>
            <td><strong>{item.title}</strong><br/><small>/pages/{item.slug}</small></td>
            <td>{t(categories[item.category])}</td>
            <td>{t(item.archived ? 'Archivée' : item.published ? (item.has_draft ? 'En ligne · brouillon modifié' : 'En ligne') : 'Brouillon')}</td>
            <td><button className="secondary" disabled={busy} onClick={() => {
              if (!record || record.id !== item.id || record.version !== item.version) open(item);
            }}><T>{"Ouvrir"}</T></button></td>
          </tr>)}</tbody>
        </table>
      </div>}
      {results&&<Pagination page={page} total={results.total} pageSize={results.limit} onChange={setPage}/>}
    </section>
  </>;
}
