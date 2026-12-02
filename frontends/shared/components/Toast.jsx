import React,{createContext,useCallback,useContext,useEffect,useRef,useState} from 'react';
const ToastContext=createContext(()=>{});
export function ToastProvider({children}){
 const [items,setItems]=useState([]),seq=useRef(0),timers=useRef(new Map());
 const dismiss=useCallback(id=>{clearTimeout(timers.current.get(id));timers.current.delete(id);setItems(old=>old.filter(x=>x.id!==id))},[]);
 const notify=useCallback((message,type='success')=>{const id=++seq.current;setItems(old=>[...old.slice(-3),{id,message,type}]);timers.current.set(id,setTimeout(()=>dismiss(id),type==='error'?8000:4500));return id},[dismiss]);
 useEffect(()=>()=>{for(const t of timers.current.values())clearTimeout(t);timers.current.clear()},[]);
 return <ToastContext.Provider value={notify}>{children}<div className="bw-toast-stack" aria-label="Notifications">{items.map(item=><div key={item.id} className={'bw-toast bw-toast--'+item.type}><span aria-hidden="true">{item.type==='error'?'!':'✓'}</span><div role={item.type==='error'?'alert':'status'}>{item.message}</div><button type="button" aria-label="Fermer la notification" onClick={()=>dismiss(item.id)}>×</button></div>)}</div></ToastContext.Provider>;
}
export const useToast=()=>useContext(ToastContext);
