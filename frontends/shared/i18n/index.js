import i18next from 'i18next';
import {initReactI18next} from 'react-i18next';
import en from './en.json';
export const locales=['en','fr','de','ar'];
export function savedLocale(){try{const v=localStorage.getItem('bw-ui-locale');return locales.includes(v)?v:'en'}catch{return 'en'}}
const loaders={fr:()=>import('./fr.json'),de:()=>import('./de.json'),ar:()=>import('./ar.json')};
export const i18n=i18next.createInstance();
const ready=i18n.use(initReactI18next).init({lng:'en',fallbackLng:'en',supportedLngs:locales,resources:{en:{translation:en}},keySeparator:false,nsSeparator:false,interpolation:{escapeValue:false},react:{useSuspense:false}});
let sequence=0;
export async function changeLocale(locale){if(!locales.includes(locale))return;const id=++sequence;await ready;if(!i18n.hasResourceBundle(locale,'translation')&&loaders[locale]){const data=await loaders[locale]();i18n.addResourceBundle(locale,'translation',data.default,true,true)}if(id!==sequence)return;await i18n.changeLanguage(locale);if(id!==sequence)return;document.documentElement.lang=locale;document.documentElement.dir=locale==='ar'?'rtl':'ltr';try{localStorage.setItem('bw-ui-locale',locale)}catch{}}
