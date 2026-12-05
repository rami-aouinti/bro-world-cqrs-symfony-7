import React from 'react';
import {motion,useReducedMotion} from 'motion/react';
import {CheckCircle2,AlertCircle,LoaderCircle} from 'lucide-react';
import {useLocale} from '../locale';
import './FormStatus.css';
export function FormStatus({dirty,busy=false}){
 const {t}=useLocale(),reduced=useReducedMotion();
 const Icon=busy?LoaderCircle:dirty?AlertCircle:CheckCircle2;
 return <motion.span layout={!reduced} initial={false} className="bw-form-status" data-state={busy?'busy':dirty?'dirty':'clean'} role="status" aria-live="polite">
 <Icon size={16} aria-hidden="true"/>{t(busy?'Saving changes…':dirty?'Unsaved changes':'No unsaved changes')}
 </motion.span>;
}
