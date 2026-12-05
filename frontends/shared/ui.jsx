import {useLocale} from './locale';
import React from 'react';
import {normalizeStatus,statusTone} from './status-model.js';

const statusLabels = {
  draft: 'Brouillon',
  in_review: 'En revue',
  approved: 'Approuvé',
  published: 'Publié',
  suspended: 'Suspendu',
  archived: 'Archivé',
  active: 'Actif',
  inactive: 'Inactif',
  paid: 'Payé',
  pending: 'En attente',
  failed: 'Échoué',
  cancelled: 'Annulé',
};

export function Button({variant='primary',size='md',loading=false,className='',disabled=false,children,type='button',...props}) {
  return <button type={type} className={['ui-button',`ui-button--${variant}`,`ui-button--${size}`,className].filter(Boolean).join(' ')} disabled={disabled||loading} aria-busy={loading||undefined} {...props}>
    {loading&&<span className="ui-button__spinner" aria-hidden="true"/>}{children}
  </button>;
}

export function Card({as:Element='section',className='',children,...props}) {
  return <Element className={['ui-card',className].filter(Boolean).join(' ')} {...props}>{children}</Element>;
}

export function PageHeader({eyebrow,title,description,actions}) {
 const {t}=useLocale();
  return <div className="ui-page-header">
    <div>{eyebrow&&<p className="ui-page-header__eyebrow">{t(eyebrow)}</p>}<h1>{t(title)}</h1>{description&&<p className="ui-page-header__description">{t(description)}</p>}</div>
    {actions&&<div className="ui-page-header__actions">{actions}</div>}
  </div>;
}

export function StatusBadge({status,label}) {
 const {t}=useLocale();
  const value=normalizeStatus(status);
  return <span className={`ui-status ui-status--${value}`} data-tone={statusTone(value)}><span className="ui-status__dot" aria-hidden="true"/>{t(label||statusLabels[value]||status||'Unknown')}</span>;
}

export function LoadingState({label='Chargement…'}) {
 const {t}=useLocale();
  return <div className="ui-loading" role="status"><span className="ui-loading__spinner" aria-hidden="true"/><span>{t(label)}</span></div>;
}

export function EmptyState({title='Aucun résultat',description,action}) {
 const {t}=useLocale();
  return <div className="ui-empty-state"><span className="ui-empty-state__icon" aria-hidden="true">⌕</span><h2>{t(title)}</h2>{description&&<p>{t(description)}</p>}{action&&<div>{action}</div>}</div>;
}
