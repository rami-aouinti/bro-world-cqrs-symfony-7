import {AccountSectionHeading,AccountEmpty} from './account-ui.jsx';
import {filterInvoices} from './account-model.js';
import {StoreSkeleton,ProductGridSkeleton} from './skeletons';
import {useEffect, useState} from 'react';
import {RefreshCw,ReceiptText,Download,Mail,ArrowUpRight,Clock3,CheckCircle2,FileText,Eye} from 'lucide-react';
import './account-experience.css';
import {IconButton} from '../shared/components/IconButton';
import './order-payment.css';
import {Link} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {call} from './commerce';
import {Modal} from '../shared/components/Modal';
import {useVisibleRefresh} from '../shared/hooks/useVisibleRefresh';

const endpoint = '/api/billing/invoices';

function invoiceAmount(snapshot, locale) {
  const format = new Intl.NumberFormat(locale, {style: 'currency', currency: snapshot.currency});
  return format.format(snapshot.gross_minor / (10 ** format.resolvedOptions().maximumFractionDigits));
}

export function AccountInvoices({embedded=false}) {
  const {t, locale} = useLocale();
  const [preview,setPreview]=useState(null);
  const [query,setQuery]=useState(''),[status,setStatus]=useState('all');

  const [before, setBefore] = useState(null);
  const [revision, setRevision] = useState(0);
  const [page, setPage] = useState(null);
  const visibleInvoices=filterInvoices(page?.items,query,status);
  const [error, setError] = useState(false);
  const [downloading, setDownloading] = useState(null);
  const [downloadError, setDownloadError] = useState('');
  const [emailing, setEmailing] = useState(null);
  const [emailResults, setEmailResults] = useState({});
  const dates = new Intl.DateTimeFormat(locale, {dateStyle: 'medium', timeZone: 'UTC'});

  useEffect(() => {
    const controller = new AbortController();
    const path = before ? endpoint + '?' + new URLSearchParams({before}) : endpoint;
    call(path, {signal: controller.signal})
      .then(data => { if (!controller.signal.aborted) setPage(data); })
      .catch(() => { if (!controller.signal.aborted) setError(true); });
    return () => controller.abort();
  }, [before, revision]);

  const watching=Boolean(page?.items.some(invoice=>!invoice.documentReady)&&!error&&!preview&&downloading===null&&emailing===null);
  useVisibleRefresh(watching,async signal=>{
    const path=before?endpoint+'?'+new URLSearchParams({before}):endpoint;
    const data=await call(path,{signal});
    if(!signal.aborted)setPage(data);
  },20000);

  function load(cursor) {
    setPage(null);
    setError(false);
    setDownloadError('');
    setBefore(cursor);
    setRevision(value => value + 1);
  }

  async function download(invoice) {
    setDownloading(invoice.id);
    setDownloadError('');
    try {
      const pdf = await call(endpoint + '/' + encodeURIComponent(invoice.id) + '/pdf', {responseType: 'pdf'});
      const url = URL.createObjectURL(pdf);
      const link = document.createElement('a');
      link.href = url;
      link.download = invoice.number + '.pdf';
      document.body.append(link);
      link.click();
      link.remove();
      window.setTimeout(() => URL.revokeObjectURL(url), 30000);
    } catch (error) {
      setDownloadError(error.status === 503 ? 'invoice.unavailable' : 'invoice.downloadError');
    } finally {
      setDownloading(null);
    }
  }

  async function emailInvoice(invoice) {
    setEmailing(invoice.id);
    let status = 'invoice.emailQueued';
    try {
      await call(endpoint + '/' + encodeURIComponent(invoice.id) + '/email', {method: 'POST'});
    } catch (error) {
      status = error.status === 422 ? 'invoice.emailVerified' : 'invoice.emailFailed';
    } finally {
      setEmailResults(results => ({...results, [invoice.id]: status}));
      setEmailing(null);
    }
  }

  return <section className={(embedded?"account-panel":"card")+" bw-invoice-experience"} aria-labelledby="account-invoices-title">
    <AccountSectionHeading id="account-invoices-title" title="account.invoices" description="invoice.subtitle" icon={ReceiptText} actions={<IconButton icon={RefreshCw} label={t('invoice.refresh')} loading={!page&&!error} disabled={downloading!==null||emailing!==null} onClick={()=>load(before)}/>}/>
    {watching&&<p className="bw-auto-refresh-note"><RefreshCw size={14} aria-hidden="true"/>{t('Status refreshes automatically while this page is visible.')}</p>}
    {!page && !error && <StoreSkeleton kind="rows"/>}
    {error && <p className="error" role="alert">{t('invoice.loadError')}</p>}
    {downloadError && <p className="error" role="alert">{t(downloadError)}</p>}
    {page?.items.length === 0 && <div className="bw-account-empty"><FileText size={36}/><h3>{t('invoice.empty')}</h3><Link to="/orders" className="btn secondary">{t('invoice.viewOrders')} <ArrowUpRight size={16}/></Link></div>}
    {page?.items.length>0&&<div className="bw-invoice-filters"><label>{t('Recherche')}<input type="search" maxLength={100} value={query} onChange={e=>setQuery(e.target.value)}/></label><label>{t('Statut')}<select value={status} onChange={e=>setStatus(e.target.value)}><option value="all">{t('Tous')}</option><option value="ready">{t('invoice.ready')}</option><option value="pending">{t('invoice.pending')}</option></select></label><small>{visibleInvoices.length} / {page.items.length} · {t('Page')}</small></div>}
    {page?.items.length>0&&!visibleInvoices.length&&<AccountEmpty icon={FileText} title="Aucun résultat"/>}
    {visibleInvoices.length > 0 && <ul className="account-entries invoice-entries">
      {visibleInvoices.map(invoice => <li key={invoice.id} className="bw-invoice-card">
        <div className="bw-invoice-identity"><span className="bw-invoice-icon"><FileText size={24}/><small>PDF</small></span><div><strong><bdi>{invoice.number}</bdi></strong><time dateTime={invoice.issuedAt}>{dates.format(new Date(invoice.issuedAt))}</time><Link to={'/orders/' + encodeURIComponent(invoice.orderId)}>{t('invoice.viewOrder')} <ArrowUpRight size={14}/></Link></div></div>
        <div className="bw-invoice-value"><strong>{invoiceAmount(invoice.snapshot,locale)}</strong><span className="bw-invoice-state" data-ready={invoice.documentReady}>{invoice.documentReady?<CheckCircle2 size={15}/>:<Clock3 size={15}/>} {t(invoice.documentReady?'invoice.ready':'invoice.pending')}</span></div>
        {invoice.documentReady&&<div className="bw-invoice-actions">
          <button type="button" className="secondary" onClick={()=>setPreview(invoice)}><Eye size={17} aria-hidden="true"/>{t('Preview invoice')}</button>
          <button type="button" disabled={downloading!==null} aria-label={t('invoice.downloadNamed',{number:invoice.number})} onClick={()=>download(invoice)}><Download size={17}/>{t(downloading===invoice.id?'invoice.downloading':'invoice.download')}</button>
          <button type="button" className="secondary" disabled={emailing!==null||emailResults[invoice.id]==='invoice.emailQueued'} aria-label={t('invoice.emailNamed',{number:invoice.number})} onClick={()=>emailInvoice(invoice)}><Mail size={17}/>{t(emailing===invoice.id?'invoice.emailSending':'invoice.emailAction')}</button>
          {emailResults[invoice.id]&&<small role="status">{t(emailResults[invoice.id])}</small>}
        </div>}
      </li>)}
    </ul>}
    {(before || page?.next_before) && <div className="row">
      {before && <button type="button" className="secondary" disabled={downloading !== null} onClick={() => load(null)}>{t('invoice.firstPage')}</button>}
      {page?.next_before && <button type="button" className="secondary" disabled={downloading !== null} onClick={() => load(page.next_before)}>{t('invoice.older')}</button>}
    </div>}
    {preview&&<InvoicePreview invoice={preview} onClose={()=>setPreview(null)}/>}
  </section>;
}

function InvoicePreview({invoice,onClose}){
 const {t}=useLocale();
 const [url,setUrl]=useState(null),[error,setError]=useState(false),[revision,setRevision]=useState(0);
 useEffect(()=>{
  const controller=new AbortController();let objectUrl=null;
  setUrl(null);setError(false);
  call(endpoint+'/'+encodeURIComponent(invoice.id)+'/pdf',{responseType:'pdf',signal:controller.signal}).then(pdf=>{
   if(controller.signal.aborted)return;
   objectUrl=URL.createObjectURL(pdf);setUrl(objectUrl);
  }).catch(()=>{if(!controller.signal.aborted)setError(true)});
  return()=>{controller.abort();if(objectUrl)URL.revokeObjectURL(objectUrl)};
 },[invoice.id,revision]);
 return <Modal open onClose={onClose} title="Preview invoice" wide className="bw-invoice-preview">
 <div className="bw-invoice-preview-bar"><strong><bdi>{invoice.number}</bdi></strong>{url&&<a className="btn secondary" href={url} download={invoice.number+'.pdf'}><Download size={17} aria-hidden="true"/>{t('invoice.download')}</a>}</div>
 {error?<div role="alert"><p>{t('invoice.downloadError')}</p><button type="button" onClick={()=>setRevision(v=>v+1)}>{t('Réessayer')}</button></div>:url?<><iframe title={t('Preview invoice')} src={url} className="bw-invoice-pdf"/><p className="muted">{t('If the PDF is not displayed, use the download button.')}</p></>:<StoreSkeleton kind="rows"/>}
 </Modal>;
}
