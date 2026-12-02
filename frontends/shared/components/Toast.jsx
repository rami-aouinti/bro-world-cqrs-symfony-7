import {useLocale} from '../locale';
import React,{createContext,useCallback,useContext} from 'react';
import {Toaster,toast} from 'sonner';
const ToastContext=createContext(()=>{});
export function ToastProvider({children}){
 const {t}=useLocale();
 const notify=useCallback((message,type='success')=>type==='error'?toast.error(t(message)):toast.success(t(message)),[t]);
 return <ToastContext.Provider value={notify}>{children}<Toaster position="bottom-right" theme="system" richColors closeButton visibleToasts={4}/></ToastContext.Provider>
}
export const useToast=()=>useContext(ToastContext);
