import React from 'react';
import {Drawer} from './Drawer';
import {useLocale} from '../locale';
import {entityInitials} from './entity-model.js';
import './EntityDetailDrawer.css';
export function EntityAvatar({name,size='md'}){
 return <span className="bw-entity-avatar" data-size={size} aria-hidden="true">{entityInitials(name)}</span>;
}
export function EntityDetailDrawer({open,onClose,title,name,subtitle,fields=[],actions,children}){
 const {t}=useLocale();
 return <Drawer open={open} onClose={onClose} title={title} footer={actions}>
  <div className="bw-entity-heading"><EntityAvatar name={name} size="lg"/><div><h3>{name||'—'}</h3>{subtitle&&<p>{subtitle}</p>}</div></div>
  {fields.length>0&&<dl className="bw-entity-fields">{fields.map(({key,label,value})=><div key={key||label}><dt>{t(label)}</dt><dd>{value??'—'}</dd></div>)}</dl>}
  {children}
 </Drawer>;
}
