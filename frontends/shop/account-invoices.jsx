import {StoreSkeleton,ProductGridSkeleton} from './skeletons';
import {useEffect, useState} from 'react';
import {RefreshCw} from 'lucide-react';
import {IconButton} from '../shared/components/IconButton';
import './order-payment.css';
import {Link} from 'react-router-dom';
import {useLocale} from '../shared/locale';
import {call} from './commerce';

const endpoint = '/api/billing/invoices';

function invoiceAmount(snapshot, locale) {
  const format = new Intl.NumberFormat(locale, {style: 'currency', currency: snapshot.currency});
  return format.format(snapshot.gross_minor / (10 ** format.resolvedOptions().maximumFractionDigits));
}

export function AccountInvoices({embedded=false}) {
  const {t, locale} = useLocale();
  const [before, setBefore] = useState(null);
  const [revision, setRevision] = useState(0);
  const [page, setPage] = useState(null);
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

  return <section className={embedded?"account-panel":"card"} aria-labelledby="account-invoices-title">
    <div className="bw-invoice-toolbar">
      <h2 id="account-invoices-title">{t('account.invoices')}</h2>
      <IconButton icon={RefreshCw} label={t('invoice.refresh')} loading={!page && !error} disabled={downloading !== null || emailing !== null} onClick={() => load(before)}/>
    </div>
    {!page && !error && <StoreSkeleton kind="rows"/>}
    {error && <p className="error" role="alert">{t('invoice.loadError')}</p>}
    {downloadError && <p className="error" role="alert">{t(downloadError)}</p>}
    {page?.items.length === 0 && <p>{t('invoice.empty')}</p>}
    {page?.items.length > 0 && <ul className="account-entries invoice-entries">
      {page.items.map(invoice => <li key={invoice.id}>
        <div>
          <strong><bdi>{invoice.number}</bdi></strong>
          <div className="muted"><time dateTime={invoice.issuedAt}>{dates.format(new Date(invoice.issuedAt))}</time>
            {' · '}{invoiceAmount(invoice.snapshot, locale)}</div>
          <Link to={'/orders/' + encodeURIComponent(invoice.orderId)}>{t('invoice.viewOrder')}</Link>
        </div>
        {invoice.documentReady
          ? <div className="row"><button type="button" className="secondary" disabled={downloading !== null}
              aria-label={t('invoice.downloadNamed', {number: invoice.number})} onClick={() => download(invoice)}>
              {t(downloading === invoice.id ? 'invoice.downloading' : 'invoice.download')}
            </button>
            <button type="button" className="secondary"
              disabled={emailing !== null || emailResults[invoice.id] === 'invoice.emailQueued'}
              aria-label={t('invoice.emailNamed', {number: invoice.number})} onClick={() => emailInvoice(invoice)}>
              {t(emailing === invoice.id ? 'invoice.emailSending' : 'invoice.emailAction')}
            </button>
            {emailResults[invoice.id] && <span role="status">{t(emailResults[invoice.id])}</span>}
          </div>
          : <span className="muted">{t('invoice.pending')}</span>}
      </li>)}
    </ul>}
    {(before || page?.next_before) && <div className="row">
      {before && <button type="button" className="secondary" disabled={downloading !== null} onClick={() => load(null)}>{t('invoice.firstPage')}</button>}
      {page?.next_before && <button type="button" className="secondary" disabled={downloading !== null} onClick={() => load(page.next_before)}>{t('invoice.older')}</button>}
    </div>}
  </section>;
}
