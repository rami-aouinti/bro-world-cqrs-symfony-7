import {useLocale} from '../locale';
import React,{createContext,useCallback,useContext,useSyncExternalStore} from 'react';
import {Toaster,toast} from 'sonner';
const ToastContext=createContext(()=>{});
function subscribe(callback){const observer=new MutationObserver(callback);observer.observe(document.documentElement,{attributes:true,attributeFilter:['data-theme','dir']});return()=>observer.disconnect()}
function snapshot(){return (document.documentElement.dataset.theme==='dark'?'dark':'light')+':'+(document.documentElement.dir==='rtl'?'rtl':'ltr')}
export function ToastProvider({children}){
 const {t}=useLocale();
 const [theme,dir]=useSyncExternalStore(subscribe,snapshot,()=> 'light:ltr').split(':');
 const notify=useCallback((message,type='success')=>type==='error'?toast.error(t(message)):type==='warning'?toast.warning(t(message)):type==='info'?toast.info(t(message)):toast.success(t(message)),[t]);
 return <ToastContext.Provider value={notify}>{children}<Toaster position={dir==='rtl'?'bottom-left':'bottom-right'} dir={dir} theme={theme} richColors closeButton visibleToasts={4}/></ToastContext.Provider>
}
export const useToast=()=>useContext(ToastContext);
