import React from 'react';
export function RadioCardGroup({name,legend,value,options,onChange,disabled=false}) {
 return <fieldset className="bw-radio-group" disabled={disabled}><legend>{legend}</legend>{options.map(({value:option,title,description,icon:Icon})=><label key={option} className="bw-radio-card" data-selected={value===option}><input type="radio" name={name} value={option} checked={value===option} onChange={()=>onChange(option)}/>{Icon&&<Icon className="bw-radio-symbol" size={20} aria-hidden="true"/>}<span><strong>{title}</strong>{description&&<small>{description}</small>}</span></label>)}</fieldset>;
}
