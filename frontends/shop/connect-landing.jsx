import React,{useEffect} from 'react';
import {Link} from 'react-router-dom';
import {ArrowRight,ArrowDown,Database,ShoppingBag,Network,Package,RefreshCw,ShieldCheck,ChartNoAxesCombined,Check,Building2,Plug} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {connectPlans,connectPrice} from './connect-plans.js';
import './connect-landing.css';

const capabilities=[
 [Package,'Catalog integration','Map supplier and PIM product data to your commerce catalog.'],
 [RefreshCw,'Stock and price workflows','Prepare controlled inventory and pricing synchronization.'],
 [Network,'Connector orchestration','Manage connections, mappings and integration jobs.'],
 [ShieldCheck,'Controlled access','Organization-level permissions and subscription controls are being developed.'],
];
const faq=[
 ['Can I subscribe today?','Not yet. Bro World Connect is in development. Live payments and customer registration are not enabled.'],
 ['Which systems are targeted?','Shopware, Sylius, Akeneo, Pimcore, Odoo and SAP connector foundations exist. Availability and compatibility must be validated for each customer.'],
 ['Are these final prices?','No. These are proposed monthly list prices, excluding any applicable taxes, and are subject to validation before launch.'],
 ['Is this the same as the Bro World store?','No. Connect is a planned business integration product, separate from the consumer shopping experience.'],
];
export function ConnectLanding(){
 const {locale}=useLocale();
 useEffect(()=>{const previous=document.title;document.title='Bro World Connect | Commerce integrations';return()=>{document.title=previous}},[]);
 return <div className="bw-connect">
 <section className="bw-connect-hero"><div><span className="bw-connect-kicker"><span/> BRO WORLD CONNECT · PRODUCT PREVIEW</span><h1>Connect your commerce. Simplify your operations.</h1><p>One planned workspace for your ERP, PIM and commerce integrations. Bring catalog, price and inventory workflows together.</p><div className="bw-connect-actions"><a className="bw-connect-primary" href="#connect-pricing">Explore plans <ArrowRight size={18}/></a><a className="bw-connect-secondary" href="#connect-capabilities">Explore capabilities <ArrowDown size={16}/></a></div><div className="bw-connect-actions"><Link className="bw-connect-secondary" to="/connect/demo">Try the workspace demo <ArrowRight size={18}/></Link></div><small>Development preview · No live billing or customer signup</small></div>
 <div className="bw-connect-diagram" aria-label="Illustration of the planned integration platform"><div className="bw-connect-nodes">{[['Shopware',ShoppingBag],['Sylius',ShoppingBag],['Akeneo',Database]].map(([name,Icon])=><div key={name}><Icon size={20}/>{name}</div>)}</div><span className="bw-connect-line"/><div className="bw-connect-hub"><Network size={34}/><strong>Bro World Connect</strong><small>Integration workspace</small></div><span className="bw-connect-line"/><div className="bw-connect-nodes">{[['Pimcore',Database],['Odoo',Building2],['SAP',Building2]].map(([name,Icon])=><div key={name}><Icon size={20}/>{name}</div>)}</div></div></section>
 <section className="bw-connect-section" id="connect-capabilities"><span className="bw-connect-kicker">CAPABILITIES</span><h2>Built around integration workflows</h2><p>Product direction and existing connector foundations, subject to end-to-end validation.</p><div className="bw-connect-features">{capabilities.map(([Icon,title,description])=><article key={title}><Icon size={26}/><h3>{title}</h3><p>{description}</p></article>)}</div></section>
 <section className="bw-connect-section" id="connect-pricing"><span className="bw-connect-kicker">PROPOSED PRICING</span><h2>A plan for every stage of your business</h2><p>Indicative monthly prices. Subscriptions are not available yet.</p><div className="bw-connect-pricing">{connectPlans.map(plan=><article key={plan.id} data-featured={plan.id==='professional'}><div className="bw-connect-plan-head"><h3>{plan.name}</h3>{plan.id==='professional'&&<span>For growing teams</span>}</div><div className="bw-connect-price">{connectPrice(plan.monthlyCents,locale)}<small> / month</small></div><ul><li><Check size={18}/> Up to {plan.connections} connections</li><li><Check size={18}/> Up to {new Intl.NumberFormat(locale).format(plan.products)} products</li><li><Check size={18}/> Integration workspace (planned)</li></ul><span className="bw-connect-plan-note">Not yet available</span></article>)}</div><p className="bw-connect-disclaimer">Prices exclude applicable taxes. Limits and features may change before launch.</p></section>
 <section className="bw-connect-section"><span className="bw-connect-kicker">HOW IT WORKS</span><h2>From organization to synchronization</h2><div className="bw-connect-steps">{[[Building2,'Create an organization'],[Plug,'Configure a connector'],[ChartNoAxesCombined,'Monitor integration jobs']].map(([Icon,label],i)=><article key={label}><span>0{i+1}</span><Icon size={26}/><h3>{label}</h3></article>)}</div><p>Planned customer workflow; self-service onboarding is not enabled.</p></section>
 <section className="bw-connect-section bw-connect-faq"><h2>Frequently asked questions</h2>{faq.map(([question,answer])=><details key={question}><summary>{question}</summary><p>{answer}</p></details>)}</section>
 </div>
}
