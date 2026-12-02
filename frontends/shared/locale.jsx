import React,{createContext,useContext,useEffect,useState} from 'react';
const dictionaries={fr:['Langue','Rechercher','Favoris','Comparer','Historique','Mon compte','Catalogue','Chargement…'],de:['Sprache','Suchen','Merkliste','Vergleichen','Verlauf','Mein Konto','Katalog','Wird geladen…'],en:['Language','Search','Favorites','Compare','History','My account','Catalog','Loading…'],ar:['اللغة','بحث','المفضلة','مقارنة','السجل','حسابي','الكتالوج','جار التحميل…']};
const keys=['language','search','favorites','compare','history','account','catalog','loading'];
const Context=createContext({locale:'fr',setLocale:()=>{},t:key=>dictionaries.fr[keys.indexOf(key)]||key});
export function LocaleProvider({children}){
 const [locale,setLocale]=useState(()=>{try{const x=localStorage.getItem('bw-ui-locale');return Object.hasOwn(dictionaries,x)?x:'fr'}catch{return 'fr'}});
 useEffect(()=>{document.documentElement.lang=locale;document.documentElement.dir=locale==='ar'?'rtl':'ltr';try{localStorage.setItem('bw-ui-locale',locale)}catch{}},[locale]);
 return <Context.Provider value={{locale,setLocale,t:key=>dictionaries[locale][keys.indexOf(key)]||key}}>{children}</Context.Provider>
}
export const useLocale=()=>useContext(Context);
export function LanguageSelect(){const {locale,setLocale,t}=useLocale();return <select className="bw-language-select" aria-label={t('language')} value={locale} onChange={e=>setLocale(e.target.value)}><option value="fr">FR</option><option value="de">DE</option><option value="en">EN</option><option value="ar">AR</option></select>}
