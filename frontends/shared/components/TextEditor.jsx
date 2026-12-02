import {useLocale} from '../locale';
import React,{useRef,useId} from 'react';
import {Button} from '../ui';
export function TextEditor({value,onChange,maxLength=20000,label='Contenu'}){const {t,locale}=useLocale();
 const ref=useRef(null),id=useId();
 const insert=text=>{const el=ref.current,start=el.selectionStart,end=el.selectionEnd;const next=value.slice(0,start)+text+value.slice(end);if(next.length>maxLength)return;onChange(next);requestAnimationFrame(()=>{el.focus();el.setSelectionRange(start+text.length,start+text.length)})};
 return <div className="bw-text-editor"><label htmlFor={id}>{t(label)}</label><div className="bw-editor-toolbar" role="group" aria-label={t("Insertion de texte")}><Button variant="secondary" size="sm" onClick={()=>insert('\n\n')}>{t('Paragraphe')}</Button><Button variant="secondary" size="sm" onClick={()=>insert('\n• ')}>{t('Puce')}</Button><Button variant="secondary" size="sm" onClick={()=>insert('\n—\n')}>{t('Séparateur')}</Button></div><textarea id={id} ref={ref} rows={12} maxLength={maxLength} value={value} onChange={e=>onChange(e.target.value)}/><div className="bw-editor-footer"><small>{t('Texte brut · aperçu sécurisé')}</small><small>{value.length.toLocaleString(locale)} / {maxLength.toLocaleString(locale)}</small></div></div>;
}
