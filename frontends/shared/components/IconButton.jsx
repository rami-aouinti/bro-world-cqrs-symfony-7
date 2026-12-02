import React from 'react';
export function IconButton({icon:Icon,label,loading=false,disabled=false,onClick}) {
 return <button type="button" className="bw-icon-button secondary" aria-label={label} title={label} aria-busy={loading||undefined} disabled={disabled||loading} onClick={onClick}><Icon size={18} aria-hidden="true" className={loading?'bw-icon-spinning':undefined}/></button>;
}
