import {useLocale} from '../shared/locale';
import {T} from '../shared/locale';
import React,{useMemo} from 'react';
import {Link} from 'react-router-dom';
import {useResource} from '../shared/use-resource';
import {Calendar} from '../shared/components/Calendar';
import {couponEvents} from '../shared/calendar';
import {PageHeader,Button,LoadingState} from '../shared/ui';
export function CalendarAdmin({call}){const {t}=useLocale();
 const {data,error,refresh}=useResource(call,'/api/orders/admin/coupons');
 const events=useMemo(()=>couponEvents(data?.items||[]),[data]);
 return <><PageHeader title="Calendrier commercial" description="Consultez les dates de début et de fin des coupons renvoyés par le service de commandes." actions={<><Link className="btn secondary" to="/coupons">{t('Gérer les coupons')}</Link><Button onClick={refresh}><T>{"Actualiser"}</T></Button></>}/>{error?<p role="alert" className="error">{t(error)}</p>:!data?<LoadingState/>:<Calendar events={events}/>}</>;
}
