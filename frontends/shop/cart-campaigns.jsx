import {useEffect,useState} from 'react';
import {api} from '../shared/api';
import {useLocale} from '../shared/locale';
import {Tag,Info} from 'lucide-react';
import {CampaignCard} from './home/CampaignCard';
import './account-experience.css';

export function CartCampaigns(){
 const {t}=useLocale(),[items,setItems]=useState([]);
 useEffect(()=>{
  const controller=new AbortController();
  api('/api/marketing/public/campaigns',{signal:controller.signal})
   .then(data=>{if(!controller.signal.aborted)setItems(Array.isArray(data?.items)?data.items:[])})
   .catch(()=>{});
  return()=>controller.abort();
 },[]);
 if(!items.length)return null;
 return <section className="card bw-cart-campaigns"><div className="bw-cart-campaign-heading"><span className="bw-account-symbol"><Tag size={20}/></span><h2>{t('campaigns.active')}</h2><span className="bw-campaign-count">{items.length}</span></div><div className="bw-cart-campaign-list">{items.map(item=><CampaignCard key={item.id} campaign={item}/>)}</div><p className="bw-cart-campaign-note"><Info size={16}/><span>{t('campaigns.checkoutRules')}</span></p></section>;
}
