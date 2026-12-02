import React from 'react';
import {ChevronLeft,ChevronRight} from 'lucide-react';
import {useLocale} from '../locale';
import {pageCount,pageNumbers} from '../pagination';
export function Pagination({page=1,totalPages,total,pageSize,hasNext=false,onChange,maxVisible=5,disabled=false}){
 const {t,locale}=useLocale();
 const known=totalPages!=null||total!=null&&pageSize!=null;
 const count=known?Math.max(0,Math.floor(Number(totalPages??pageCount(total,pageSize))||0)):page+(hasNext?1:0);
 if(count<=1)return null;
 const current=Math.min(count,Math.max(1,page));
 const change=n=>{if(!disabled&&n>=1&&n<=count&&n!==current)onChange(n)};
 const format=new Intl.NumberFormat(locale);
 return <nav className="bw-pagination" aria-label={t('Pagination')}>
  <button type="button" aria-label={t('Page précédente')} disabled={disabled||current<=1} onClick={()=>change(current-1)}><ChevronLeft aria-hidden="true"/></button>
  {pageNumbers(current,count,maxVisible).map(n=><button type="button" key={n} aria-label={t('Page')+' '+format.format(n)} aria-current={n===current?'page':undefined} disabled={disabled} onClick={()=>change(n)}>{format.format(n)}</button>)}
  <button type="button" aria-label={t('Page suivante')} disabled={disabled||current>=count} onClick={()=>change(current+1)}><ChevronRight aria-hidden="true"/></button>
 </nav>
}
