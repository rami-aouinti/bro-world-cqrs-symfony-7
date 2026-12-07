import React,{useState} from 'react';
import {useQuery} from '@tanstack/react-query';
import {Plug,Search,ShoppingBag,Database,Boxes,Layers,Building2,ChevronDown,Lock,CheckCircle2} from 'lucide-react';
import {callForAccount} from './commerce';
import {Feedback,TableSkeleton} from '../shared/components/Feedback.jsx';
import {categories,capabilityLabel,filterConnectors,connectorCapabilities} from './connect-marketplace-model.js';
import {ConnectorSetupPreview} from './connect-setup-preview.jsx';
import './connect-marketplace.css';

const icons={shopware:ShoppingBag,sylius:ShoppingBag,akeneo:Database,pimcore:Layers,odoo:Boxes,sap:Building2};
function ConnectorCard({item,onPreview}){
 const Icon=icons[item.id]||Plug;
 const {implemented,planned}=connectorCapabilities(item);
 return <article className="connect-market-card"><div className="connect-market-card-top"><span className="connect-market-icon" data-connector={item.id}><Icon size={24} aria-hidden="true"/></span><span className="connect-market-preview">Preview</span></div><div><h4>{item.name}</h4><small>{categories.find(c=>c.id===item.category)?.name||item.category}</small></div><div className="connect-market-capabilities">{implemented.map(c=><span key={c}><CheckCircle2 size={14} aria-hidden="true"/>{capabilityLabel(c)}</span>)}</div><details><summary>Connector details <ChevronDown size={16} aria-hidden="true"/></summary><p>Platform adapter capabilities are not yet enabled for customer workflows.</p>{planned.length>0&&<><strong>Additional planned capabilities</strong><ul>{planned.map(c=><li key={c}>{capabilityLabel(c)}</li>)}</ul></>}</details><button type="button" className="secondary" onClick={()=>onPreview(item.id)}>Preview setup</button><div className="connect-market-locked"><Lock size={15} aria-hidden="true"/><span>Customer configuration and synchronization not available yet</span></div></article>
}
export function ConnectorMarketplace({account,id}){
 const [category,setCategory]=useState('all'),[search,setSearch]=useState(''),[selected,setSelected]=useState('');
 const query=useQuery({queryKey:['connect-customer',account,id,'connectors'],queryFn:({signal})=>callForAccount(account,'/api/integration/saas/customer/organizations/'+encodeURIComponent(id)+'/connectors',{signal}),retry:false,staleTime:0,gcTime:0});
 const items=query.isSuccess?filterConnectors(query.data.items):[];
 const filtered=filterConnectors(items,category,search);
 const connector=items.find(item=>item.id===selected);
 return <section className="connect-insights connect-marketplace" aria-label="Connector marketplace"><header className="connect-market-heading"><div><h3><Plug size={20} aria-hidden="true"/> Connector marketplace</h3><p>Explore commerce, ERP and product information integrations.</p></div><span className="connect-market-preview">Read-only preview</span></header>{query.isPending?<TableSkeleton rows={3} columns={3}/>:query.isError?<Feedback title="Marketplace unavailable" description="The connector catalog could not be loaded for this organization." onRetry={()=>query.refetch()}/>:<><label className="connect-market-search"><Search size={18} aria-hidden="true"/><input type="search" aria-label="Search connectors" placeholder="Search connectors…" value={search} onChange={e=>setSearch(e.target.value)}/></label><div className="connect-market-filters" role="group" aria-label="Connector category">{categories.map(c=><button type="button" className="secondary" key={c.id} aria-pressed={category===c.id} onClick={()=>setCategory(c.id)}>{c.name} <small>{filterConnectors(items,c.id).length}</small></button>)}</div><p className="connect-market-count" role="status">{filtered.length} of {items.length} connectors</p><div className="connect-market-grid">{filtered.map(item=><ConnectorCard key={item.id} item={item} onPreview={setSelected}/>)}</div>{connector&&<ConnectorSetupPreview key={connector.id} item={connector} onClose={()=>setSelected('')}/>} {!filtered.length&&<Feedback kind="empty" title="No connectors found" description="Try another search or category."/>}</>}</section>
}
