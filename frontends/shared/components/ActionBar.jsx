import React from 'react';
export function ActionBar({children,align='start',className=''}) {
 return <div className={['bw-action-bar','bw-action-bar--'+align,className].filter(Boolean).join(' ')}>{children}</div>
}
