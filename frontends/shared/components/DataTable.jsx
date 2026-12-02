import {useLocale} from '../locale';
import {T} from '../locale';
import React from 'react';
import {EmptyState,Button} from '../ui';
export function DataTable({columns,rows,rowKey,caption='Résultats'}){const {t}=useLocale();
 return <div className="tablewrap"><table><caption className="bw-sr-only">{t(caption)}</caption><thead><tr>{columns.map(c=><th key={c.key} scope="col">{t(c.title)}</th>)}</tr></thead><tbody>{rows.map(row=><tr key={rowKey(row)}>{columns.map(c=><td key={c.key}>{c.render?c.render(row):row[c.key]}</td>)}</tr>)}</tbody></table>{rows.length===0&&<EmptyState title="Aucun résultat"/>}</div>;
}
export {Pagination} from './Pagination';
