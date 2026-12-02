import React,{createContext,useCallback,useContext} from 'react';
import {Toaster,toast} from 'sonner';
const ToastContext=createContext(()=>{});
export function ToastProvider({children}){
 const notify=useCallback((message,type='success')=>type==='error'?toast.error(message):toast.success(message),[]);
 return <ToastContext.Provider value={notify}>{children}<Toaster position="bottom-right" theme="system" richColors closeButton visibleToasts={4}/></ToastContext.Provider>
}
export const useToast=()=>useContext(ToastContext);
