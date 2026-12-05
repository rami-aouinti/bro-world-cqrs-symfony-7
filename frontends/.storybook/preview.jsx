import React,{useEffect} from 'react';
import '../shared/style.css';
import {LocaleProvider} from '../shared/locale';
function PreviewTheme({theme,children}){
 useEffect(()=>{const root=document.documentElement;const previous=root.getAttribute('data-theme');root.setAttribute('data-theme',theme);return()=>{if(previous===null)root.removeAttribute('data-theme');else root.setAttribute('data-theme',previous)}},[theme]);
 return <LocaleProvider>{children}</LocaleProvider>;
}
export default {decorators:[(Story,context)=><PreviewTheme theme={context.globals.theme||'light'}><Story/></PreviewTheme>],globalTypes:{theme:{description:'Theme',toolbar:{icon:'circlehollow',items:['light','dark']}}}};
