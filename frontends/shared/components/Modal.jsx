import {useLocale} from '../locale';
import React,{useId} from 'react';
import {X} from 'lucide-react';
import {DialogSurface} from './DialogSurface';
import './Overlay.css';
export function Modal({open,onClose,title,children,wide=false,className='',closeDisabled=false,dismissOnBackdrop=false}){
 const {t}=useLocale(),heading=useId();
 return <DialogSurface open={open} onClose={onClose} closeDisabled={closeDisabled} dismissOnBackdrop={dismissOnBackdrop} className={"bw-modal"+(wide?" bw-modal--wide":"")+(className?" "+className:"")} aria-labelledby={heading}>
 <div className="bw-modal-heading"><h2 id={heading}>{t(title)}</h2><button className="secondary bw-overlay-close" type="button" aria-label={t("Fermer")} disabled={closeDisabled} onClick={onClose}><X size={20} aria-hidden="true"/></button></div>{children}</DialogSurface>;
}
