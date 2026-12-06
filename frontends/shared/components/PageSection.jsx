import React,{useId} from 'react';
import {Card} from '../ui';
import {useLocale} from '../locale';

export function PageSection({title,description,actions,children,className='',...props}) {
 const {t}=useLocale(),id=useId();
 return <Card {...props} aria-labelledby={title?id:undefined} className={['bw-page-section',className].filter(Boolean).join(' ')}>
  {(title||actions||description)&&<div className="bw-page-section__heading"><div>{title&&<h2 id={id}>{t(title)}</h2>}{description&&<p>{t(description)}</p>}</div>{actions&&<div className="ui-page-header__actions">{actions}</div>}</div>}
  {children}
 </Card>;
}

export function FormGrid({children}){return <div className="bw-form-grid">{children}</div>}

export function FormField({label,description,error,required=false,children}) {
 const {t}=useLocale(),id=useId();
 const input=React.Children.only(children),inputId=input.props.id||id;
 const describedBy=[input.props['aria-describedby'],description?id+'-description':null,error?id+'-error':null].filter(Boolean).join(' ')||undefined;
 return <div className="bw-form-field">
  <label htmlFor={inputId}>{t(label)}{required&&<span aria-hidden="true"> *</span>}</label>
  {React.cloneElement(input,{id:inputId,required:required||input.props.required,'aria-invalid':error?true:input.props['aria-invalid'],'aria-describedby':describedBy})}
  {description&&<small id={id+'-description'}>{t(description)}</small>}
  {error&&<p id={id+'-error'} className="bw-form-field__error" role="alert">{t(error)}</p>}
 </div>;
}
