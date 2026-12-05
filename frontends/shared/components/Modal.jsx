import {useLocale} from '../locale';
import React,{useEffect,useRef,useId} from 'react';
export function Modal({open,onClose,title,children,wide=false,className='',closeDisabled=false}){
 const {t}=useLocale();const ref=useRef(null),heading=useId(),callback=useRef(onClose);callback.current=onClose;
 useEffect(()=>{const el=ref.current;if(open&&!el.open)el.showModal();else if(!open&&el.open)el.close()},[open]);
 return <dialog ref={ref} className={"bw-modal"+(wide?" bw-modal--wide":"")+(className?" "+className:"")} aria-labelledby={heading} onCancel={event=>{event.preventDefault();if(!closeDisabled)callback.current()}}><div className="bw-modal-heading"><h2 id={heading}>{t(title)}</h2><button className="secondary" type="button" aria-label={t("Fermer")} disabled={closeDisabled} onClick={onClose}>✕</button></div>{children}</dialog>;
}
