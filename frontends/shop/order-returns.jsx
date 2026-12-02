import React, {useRef, useState} from 'react';
import {PackageCheck, RefreshCw} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {useResource} from '../shared/use-resource';
import {IconButton} from '../shared/components/IconButton';
import {StatusBadge} from '../shared/ui';

const endpoint = '/api/returns/requests';

export function OrderReturns({call, order}) {
  const {t} = useLocale();
  const orderId = encodeURIComponent(order.id);
  const [offset, setOffset] = useState(0);
  const history = useResource(call, endpoint + '/order/' + orderId + '?offset=' + offset);
  const eligibility = useResource(call, '/api/orders/' + orderId + '/return-eligibility');
  const [open, setOpen] = useState(false);
  const [reason, setReason] = useState('');
  const [quantities, setQuantities] = useState({});
  const [busy, setBusy] = useState(false);
  const [feedback, setFeedback] = useState('');
  const [error, setError] = useState('');
  const pending = useRef(null);
  const submitting = useRef(false);

  const items = order.items ?? [];
  const selected = items.map(item => ({
    order_line_id: item.id,
    quantity: Number(quantities[item.id] ?? 0),
  }));
  const valid = selected.some(line => line.quantity > 0) && selected.every((line, index) =>
    Number.isInteger(line.quantity) && line.quantity >= 0 && line.quantity <= items[index].quantity
  ) && reason.trim() !== '';

  async function submit(event) {
    event.preventDefault();
    if (!valid || submitting.current) return;
    const body = {order_id: order.id, reason: reason.trim(), lines: selected.filter(line => line.quantity > 0)};
    const fingerprint = JSON.stringify(body);
    if (pending.current?.fingerprint !== fingerprint) {
      pending.current = {fingerprint, id: crypto.randomUUID()};
    }

    submitting.current = true;
    setBusy(true);
    setError('');
    setFeedback('');
    try {
      await call(endpoint + '/' + pending.current.id, {method: 'PUT', body});
      pending.current = null;
      setOpen(false);
      setReason('');
      setQuantities({});
      setOffset(0);
      history.refresh();
      setFeedback('shop.returns.submitted');
    } catch (failure) {
      setError(failure.status === 409 ? 'shop.returns.conflict' : 'shop.returns.submitError');
    } finally {
      submitting.current = false;
      setBusy(false);
    }
  }

  return <section className="card bw-order-returns" aria-labelledby="order-returns-title">
    <div className="bw-order-subheading">
      <h2 id="order-returns-title"><PackageCheck size={18} aria-hidden="true"/> {t('shop.returns.title')}</h2>
      <IconButton icon={RefreshCw} label={t('Actualiser')} onClick={() => {history.refresh(); eligibility.refresh();}}/>
    </div>
    {history.error ? <p className="error" role="alert">{t('shop.returns.loadError')}</p>
      : !history.data ? <p role="status">{t('Chargement...')}</p>
      : history.data.items.length === 0 ? <p className="muted">{t('shop.returns.empty')}</p>
      : <ul className="bw-return-history">{history.data.items.map(row => <li key={row.id}>
        <StatusBadge status={row.status} label={row.refund_confirmed_at ? 'admin.returns.refunded' : 'admin.returns.status.' + row.status}/>
        <strong>{row.reason}</strong>
        {row.decision_reason && <span className="muted">{row.decision_reason}</span>}
      </li>)}</ul>}
    {(offset > 0 || history.data?.next_offset != null) && <div className="row">
      <button type="button" className="secondary" disabled={!history.data || offset === 0} onClick={() => setOffset(Math.max(0, offset - 25))}>{t('shop.returns.previous')}</button>
      <button type="button" className="secondary" disabled={history.data?.next_offset == null} onClick={() => setOffset(history.data.next_offset)}>{t('shop.returns.next')}</button>
    </div>}
    {feedback && <p role="status">{t(feedback)}</p>}
    {eligibility.error && <p className="error" role="alert">{t('shop.returns.eligibilityError')}</p>}
    {eligibility.data && !eligibility.data.eligible && <p className="muted">{t('shop.returns.awaitDelivery')}</p>}
    {eligibility.data?.eligible && !open && <button type="button" className="secondary" onClick={() => setOpen(true)}>{t('shop.returns.request')}</button>}
    {open && <form className="checkout-form" onSubmit={submit}>
      <fieldset disabled={busy}>
        <legend>{t('shop.returns.chooseItems')}</legend>
        {items.map(item => <label key={item.id}>
          {item.name}
          <input type="number" min="0" max={item.quantity} step="1" value={quantities[item.id] ?? 0}
            onChange={event => setQuantities({...quantities, [item.id]: event.target.value})}/>
        </label>)}
        <label>{t('shop.returns.reason')}<textarea required maxLength={1024} value={reason} onChange={event => setReason(event.target.value)}/></label>
      </fieldset>
      {error && <p className="error" role="alert">{t(error)}</p>}
      <div className="row">
        <button type="submit" className="btn" disabled={busy || !valid || !eligibility.data?.eligible}>{t('shop.returns.submit')}</button>
        <button type="button" className="secondary" disabled={busy} onClick={() => {setOpen(false); setError('');}}>{t('Annuler')}</button>
      </div>
    </form>}
  </section>;
}
