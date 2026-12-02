import {T} from '../locale';
import React from 'react';
import {EmptyState,Button} from '../ui';
export function DataTable({columns,rows,rowKey,caption='Résultats'}){
 return <div className="tablewrap"><table><caption className="bw-sr-only">{caption}</caption><thead><tr>{columns.map(c=><th key={c.key} scope="col">{c.title}</th>)}</tr></thead><tbody>{rows.map(row=><tr key={rowKey(row)}>{columns.map(c=><td key={c.key}>{c.render?c.render(row):row[c.key]}</td>)}</tr>)}</tbody></table>{rows.length===0&&<EmptyState title="Aucun résultat"/>}</div>;
}
export function Pagination({page,onChange,hasNext}){
 return <nav className="ui-pager" aria-label="Pagination"><Button variant="secondary" disabled={page<=1} onClick={()=>onChange(page-1)}><T>{"Précédent"}</T></Button><span aria-live="polite">Page {page}</span><Button variant="secondary" disabled={!hasNext} onClick={()=>onChange(page+1)}><T>{"Suivant"}</T></Button></nav>;
}
