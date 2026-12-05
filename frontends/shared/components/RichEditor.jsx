import {sectionOptions} from '../cms-section.js';
import {T} from '../locale';
import {useLocale} from '../locale';
import React,{useEffect,useRef,useState} from 'react';
import {useEditor,EditorContent,useEditorState} from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {Node,mergeAttributes} from '@tiptap/core';
import {Bold,Italic,Strikethrough,Heading2,Heading3,List,ListOrdered,Quote,Undo2,Redo2,Minus,Code} from 'lucide-react';
import {decodeRich,encodeRich,legacyHtml} from '../rich-content';
import {sanitizeRich} from './RichContent';
const EditorialImage=Node.create({name:'editorialImage',group:'block',atom:true,draggable:true,addAttributes(){return {src:{default:null},alt:{default:''}}},parseHTML(){return [{tag:'img[src]'}]},renderHTML({HTMLAttributes}){return ['img',mergeAttributes(HTMLAttributes,{loading:'lazy',decoding:'async'})]}});
const EditorialProducts=Node.create({name:'editorialProducts',group:'block',atom:true,draggable:true,addAttributes(){return {ids:{default:'',parseHTML:el=>el.getAttribute('data-bw-products'),renderHTML:a=>({'data-bw-products':a.ids})},layout:{default:'grid',parseHTML:el=>el.getAttribute('data-bw-layout')==='carousel'?'carousel':'grid',renderHTML:a=>({'data-bw-layout':a.layout})}}},parseHTML(){return [{tag:'div[data-bw-products]'}]},renderHTML({node,HTMLAttributes}){return ['div',HTMLAttributes,'Product selection ('+String(node.attrs.ids).split(',').filter(Boolean).length+')']}});
const EditorialLook=Node.create({name:'editorialLook',group:'block',atom:true,draggable:true,addAttributes(){return {look:{default:'',parseHTML:el=>el.getAttribute('data-bw-look'),renderHTML:a=>({'data-bw-look':a.look})}}},parseHTML(){return [{tag:'div[data-bw-look]'}]},renderHTML({HTMLAttributes}){return ['div',HTMLAttributes,'Shop the Look']}});
const EditorialColumn=Node.create({name:'editorialColumn',content:'block+',isolating:true,parseHTML(){return [{tag:'div[data-bw-column="1"]'}]},renderHTML(){return ['div',{'data-bw-column':'1'},0]}});
const EditorialSection=Node.create({name:'editorialSection',group:'block',content:'editorialColumn{2,3}',isolating:true,defining:true,draggable:true,addAttributes(){return {layout:{default:'equal-2',parseHTML:el=>el.getAttribute('data-bw-section'),renderHTML:a=>({'data-bw-section':a.layout})},...Object.fromEntries(Object.entries(sectionOptions).map(([key,values])=>[key,{default:values[0],parseHTML:el=>{const v=el.getAttribute('data-bw-'+key);return values.includes(v)?v:values[0]},renderHTML:a=>({['data-bw-'+key]:values.includes(a[key])?a[key]:values[0]})}]))}},parseHTML(){return [{tag:'div[data-bw-section]'}]},renderHTML({HTMLAttributes}){return ['div',HTMLAttributes,0]}});
const extensions=[StarterKit.configure({heading:{levels:[2,3]},link:{openOnClick:false,autolink:false,linkOnPaste:false},underline:false}),EditorialImage,EditorialProducts,EditorialLook,EditorialColumn,EditorialSection];
export function RichEditor({value,onChange,disabled=false,maxLength=20000}){
 const {t}=useLocale();
 const initial=()=>sanitizeRich(decodeRich(value)??legacyHtml(value));
 const last=useRef(value),change=useRef(onChange),[error,setError]=useState('');
 change.current=onChange;
 const editor=useEditor({extensions,content:initial(),editable:!disabled,immediatelyRender:false,editorProps:{attributes:{'aria-label':'Contenu riche',role:'textbox','aria-multiline':'true'}},onUpdate:({editor})=>{const next=encodeRich(sanitizeRich(editor.getHTML()));if(next.length>maxLength){setError('Limite de 20 000 caractères HTML atteinte.');editor.commands.setContent(sanitizeRich(decodeRich(last.current)??legacyHtml(last.current)),{emitUpdate:false});return}setError('');last.current=next;change.current(next)}});
 useEffect(()=>{if(editor&&value!==last.current){last.current=value;editor.commands.setContent(initial(),{emitUpdate:false});setError('')}},[editor,value]);
 useEffect(()=>{editor?.setEditable(!disabled)},[editor,disabled]);
 useEffect(()=>{editor?.view.dom.setAttribute('aria-label',t('Contenu riche'))},[editor,t]);
 const active=useEditorState({editor,selector:({editor:e})=>e?['bold','italic','strike','bulletList','orderedList','blockquote','codeBlock'].filter(n=>e.isActive(n)).concat(e.isActive('heading',{level:2})?['h2']:[],e.isActive('heading',{level:3})?['h3']:[]):[]});
 if(!editor)return <p role="status"><T>{"Chargement de l’éditeur…"}</T></p>;
 const tools=[['bold','Gras',Bold,c=>c.toggleBold()],['italic','Italique',Italic,c=>c.toggleItalic()],['strike','Barré',Strikethrough,c=>c.toggleStrike()],['h2','Titre 2',Heading2,c=>c.toggleHeading({level:2})],['h3','Titre 3',Heading3,c=>c.toggleHeading({level:3})],['bulletList','Liste',List,c=>c.toggleBulletList()],['orderedList','Liste numérotée',ListOrdered,c=>c.toggleOrderedList()],['blockquote','Citation',Quote,c=>c.toggleBlockquote()],['codeBlock','Bloc de code',Code,c=>c.toggleCodeBlock()],['hr','Séparateur',Minus,c=>c.setHorizontalRule()],['undo','Annuler',Undo2,c=>c.undo()],['redo','Rétablir',Redo2,c=>c.redo()]];
 return <div className="bw-rich-editor"><div className="bw-rich-toolbar" role="group" aria-label={t("Mise en forme")}>{tools.map(([key,label,Icon,command])=><button type="button" className="secondary" key={key} title={t(label)} aria-label={t(label)} aria-pressed={active?.includes(key)||false} disabled={disabled} onClick={()=>command(editor.chain().focus()).run()}><Icon size={18}/></button>)}</div><EditorContent editor={editor}/><div className="bw-editor-footer"><small><T>{"Tiptap · contenu HTML filtré"}</T></small><small>{value.length} / {maxLength}</small></div>{error&&<p role="alert" className="error">{t(error)}</p>}</div>
}
