import {useLocale} from '../shared/locale';
import React,{useState,useEffect} from 'react';
import {LayoutDashboard,PanelsTopLeft,Package,Warehouse,Truck,FolderTree,Tags,SlidersHorizontal,ShoppingCart,CreditCard,Ticket,CalendarDays,Star,Users,FileText,Settings,Search,BarChart3,Bell,ChevronDown,Layers,Images,Plug} from 'lucide-react';
import {NavLink,useLocation} from 'react-router-dom';
export const groups=[['Vue générale',[['/','Dashboard','◫'],['/workspace','Mon espace','⊞'],['/reporting','reporting.title','▥']]],['Catalogue',[['/products','Produits','▦'],['/inventory','Inventaire','▤'],['/suppliers','Fournisseurs','◇'],['/categories','Catégories','≡'],['/brands','Marques','◈'],['/attributes','Attributs','⊞']]],['Commerce',[['/orders','Commandes','▣'],['/payments','Paiements','€'],['/billing','admin.billing.title','▧'],['/returns','admin.returns.title','↶'],['/sales','Sales Manager','%'],['/coupons','Coupons','%'],['/calendar','Calendrier','▦'],['/reviews','Avis clients','☆'],['/users','Utilisateurs','◎']]],['Contenu & système',[['/homepage','Homepage','▧'],['/blog','Blog & CMS','▧'],['/cms-media','Media Library','◇'],['/configuration','Configuration','⚙'],['/notifications','notification.title','◇']]]];
groups.push(['Enterprise',[["/enterprise/cart","Carts","◇"],["/enterprise/marketing","Campaigns","◇"],["/enterprise/procurement","Purchase orders","◇"],["/enterprise/loyalty","Rewards","◇"],["/enterprise/support","Support tickets","◇"],["/enterprise/fraud","Risk assessments","◇"],["/enterprise/recommendation","Recommendations","◇"],["/integrations","Integration Center","◇"]]]);
export const moduleIcons={'/':LayoutDashboard,'/workspace':PanelsTopLeft,'/reporting':BarChart3,'/products':Package,'/inventory':Warehouse,'/suppliers':Truck,'/categories':FolderTree,'/brands':Tags,'/attributes':SlidersHorizontal,'/orders':ShoppingCart,'/payments':CreditCard,'/billing':FileText,'/returns':Truck,'/sales':Tags,'/coupons':Ticket,'/calendar':CalendarDays,'/reviews':Star,'/users':Users,'/homepage':PanelsTopLeft,'/blog':FileText,'/cms-media':Images,'/configuration':Settings,'/notifications':Bell,'/integrations':Plug};
export function ModuleIcon({path,size=18}){const Icon=moduleIcons[path]||Package;return <Icon size={size} aria-hidden="true"/>}
const groupIcons=[LayoutDashboard,Package,ShoppingCart,Settings,Layers];
const activeGroup=pathname=>groups.find(([,items])=>items.some(([path])=>pathname===path||(path!=='/'&&pathname.startsWith(path+'/'))))?.[0];
export function AdminNavigation({onNavigate,collapsed=false,onExpand}){
  const {t}=useLocale();
  const {pathname}=useLocation();
  const currentGroup=activeGroup(pathname);
  const [expanded,setExpanded]=useState(currentGroup??groups[0][0]);
  const [filter,setFilter]=useState('');
  useEffect(()=>{if(currentGroup)setExpanded(currentGroup)},[currentGroup,pathname]);
  const query=filter.trim().toLocaleLowerCase();
  const matches=groups.map(([group,items],index)=>({group,index,items:t(group).toLocaleLowerCase().includes(query)?items:items.filter(([,label])=>t(label).toLocaleLowerCase().includes(query))})).filter(({items})=>items.length);
  return <aside id="bw-admin-navigation" className="bw-admin-navigation" aria-label={t('admin.navigation')}>
    <label className="bw-nav-search"><Search size={16} aria-hidden="true"/><span className="bw-sr-only">{t('Filtrer les modules')}</span><input type="search" value={filter} onChange={e=>setFilter(e.target.value)} placeholder={t("Rechercher un module…")}/></label>
    {matches.map(({group,items,index})=>{
      const open=Boolean(query)||expanded===group;
      const Icon=groupIcons[index]||Layers;
      const id='bw-nav-children-'+index;
      return <div key={group} className="bw-nav-group">
        <button type="button" className="bw-nav-parent" aria-label={t(group)} title={t(group)} aria-expanded={open} aria-controls={id} data-active={currentGroup===group} onClick={()=>{if(query)setFilter('');if(collapsed&&window.matchMedia('(min-width:1001px)').matches){onExpand?.();setExpanded(group);return}setExpanded(open&&!query?null:group)}}>
          <Icon size={19} aria-hidden="true"/><span>{t(group)}</span><ChevronDown size={16} aria-hidden="true" className="bw-nav-chevron"/>
        </button>
        <div id={id} className="bw-nav-children" hidden={!open}>
          {items.map(([path,label])=><NavLink end={path==='/'} to={path} key={path} title={t(label)} aria-label={t(label)} onClick={onNavigate}><span className="bw-nav-icon"><ModuleIcon path={path} size={16}/></span><span>{t(label)}</span></NavLink>)}
        </div>
      </div>
    })}
    {!matches.length&&<p className="muted">{t('Aucun module.')}</p>}
  </aside>
}
