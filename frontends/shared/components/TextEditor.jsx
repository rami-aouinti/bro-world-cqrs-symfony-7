import React,{useRef,useId} from 'react';
import {Button} from '../ui';
export function TextEditor({value,onChange,maxLength=20000,label='Contenu'}){
 const ref=useRef(null),id=useId();
 const insert=text=>{const el=ref.current,start=el.selectionStart,end=el.selectionEnd;const next=value.slice(0,start)+text+value.slice(end);if(next.length>maxLength)return;onChange(next);requestAnimationFrame(()=>{el.focus();el.setSelectionRange(start+text.length,start+text.length)})};
 return <div className="bw-text-editor"><label htmlFor={id}>{label}</label><div className="bw-editor-toolbar" role="group" aria-label="Insertion de texte"><Button variant="secondary" size="sm" onClick={()=>insert('\n\n')}>Paragraphe</Button><Button variant="secondary" size="sm" onClick={()=>insert('\n• ')}>Puce</Button><Button variant="secondary" size="sm" onClick={()=>insert('\n—\n')}>Séparateur</Button></div><textarea id={id} ref={ref} rows={12} maxLength={maxLength} value={value} onChange={e=>onChange(e.target.value)}/><div className="bw-editor-footer"><small>Texte brut · aperçu sécurisé</small><small>{value.length.toLocaleString('fr-FR')} / {maxLength.toLocaleString('fr-FR')}</small></div></div>;
}
