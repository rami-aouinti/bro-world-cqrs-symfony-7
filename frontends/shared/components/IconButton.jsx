import React from 'react';
export function IconButton({icon:Icon,label,loading=false,disabled=false,onClick,variant='secondary',size='md',className='',...props}) {
 return <button {...props} type="button" className={['bw-icon-button','secondary',className].filter(Boolean).join(' ')} data-variant={variant} data-size={size} aria-label={label} title={label} aria-busy={loading||undefined} disabled={disabled||loading} onClick={onClick}><Icon size={size==='sm'?16:18} aria-hidden="true" className={loading?'bw-icon-spinning':undefined}/></button>;
}
