import React,{useId} from 'react';
import {X} from 'lucide-react';
import {useLocale} from '../locale';
import {DialogSurface} from './DialogSurface';
import './Overlay.css';
export function Drawer({open,onClose,title,children,footer,side='end',closeDisabled=false}){
 const {t}=useLocale(),id=useId();
 return <DialogSurface open={open} onClose={onClose} closeDisabled={closeDisabled} dismissOnBackdrop className="bw-overlay-drawer" data-side={side==='start'?'start':'end'} aria-labelledby={id}>
 <div className="bw-overlay-drawer-layout">
 <div className="bw-overlay-drawer-heading"><h2 id={id}>{t(title)}</h2><button type="button" className="secondary bw-overlay-close" aria-label={t('Fermer')} disabled={closeDisabled} onClick={onClose}><X size={20} aria-hidden="true"/></button></div>
 <div className="bw-overlay-drawer-content">{children}</div>
 {footer&&<div className="bw-overlay-drawer-footer">{footer}</div>}
 </div></DialogSurface>;
}
