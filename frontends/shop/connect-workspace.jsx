import React,{useState} from 'react';
import {Link} from 'react-router-dom';
import {Building2,Check,ArrowLeft,ArrowRight,Plug,Package,Users,Wallet,LayoutDashboard,ShieldCheck,RefreshCw} from 'lucide-react';
import {connectPlans,connectPrice} from './connect-plans.js';
import {connectors,planFor,normalizeSelection,toggleConnector,validDemoName,createDemoWorkspace} from './connect-workspace-model.js';
import './connect-landing.css';
import './connect-workspace.css';

const steps=['Organization','Plan','Connectors','Review'];
function Wizard({onComplete}){
 const [step,setStep]=useState(0),[name,setName]=useState('Demo Enterprise'),[planId,setPlanId]=useState('professional'),[selection,setSelection]=useState([]);
 const plan=planFor(planId);
 const changePlan=id=>{setPlanId(id);setSelection(old=>normalizeSelection(old,id))};
 return <section className="connect-wizard"><header><span className="bw-connect-kicker">INTERACTIVE DEMO</span><h1>Build your workspace</h1><p>Configure a fictitious organization. Do not enter real customer information or credentials.</p></header>
 <ol className="connect-stepper">{steps.map((label,i)=><li key={label} aria-current={step===i?'step':undefined} data-done={i<step}><span>{i<step?<Check size={16}/>:i+1}</span><small>{label}</small></li>)}</ol>
 <form onSubmit={e=>{e.preventDefault();if(step===0&&!validDemoName(name))return;if(step<3)setStep(s=>s+1);else onComplete(createDemoWorkspace(name,planId,selection))}}>
 <div className="connect-wizard-body">
 {step===0&&<><h2>Organization</h2><label htmlFor="connect-demo-name">Fictitious company name</label><input id="connect-demo-name" value={name} maxLength={80} onChange={e=>setName(e.target.value)} required minLength={2}/></>}
 {step===1&&<><h2>Select a plan</h2><div className="connect-choice-grid">{connectPlans.map(p=><label key={p.id} data-selected={planId===p.id}><input type="radio" name="connect-demo-plan" checked={planId===p.id} onChange={()=>changePlan(p.id)}/><strong>{p.name}</strong><span>{connectPrice(p.monthlyCents)} / month</span><small>{p.connections} connections · {p.products.toLocaleString()} products</small></label>)}</div></>}
 {step===2&&<><h2>Choose integrations</h2><p role="status">{selection.length} of {plan.connections} demo connections selected.</p><div className="connect-choice-grid">{connectors.map(c=><label key={c} data-selected={selection.includes(c)}><input type="checkbox" checked={selection.includes(c)} disabled={!selection.includes(c)&&selection.length>=plan.connections} onChange={()=>setSelection(old=>toggleConnector(old,c,planId))}/><Plug size={20}/><strong>{c}</strong></label>)}</div></>}
 {step===3&&<><h2>Review your demo</h2><dl className="connect-review"><dt>Organization</dt><dd>{name}</dd><dt>Plan</dt><dd>{plan.name} · {connectPrice(plan.monthlyCents)}/month (indicative)</dd><dt>Integrations</dt><dd>{selection.join(', ')||'None selected'}</dd></dl><p>No account, subscription or external connection will be created.</p></>}
 </div><div className="connect-wizard-actions"><button type="button" className="secondary" disabled={step===0} onClick={()=>setStep(s=>s-1)}><ArrowLeft size={16}/> Back</button><button type="submit" disabled={step===0&&!validDemoName(name)}>{step===3?'Open demo workspace':'Continue'} <ArrowRight size={16}/></button></div>
 </form></section>
}
function Workspace({data,onReset}){
 const [tab,setTab]=useState('overview'),plan=planFor(data.planId);
 const tabs=[['overview','Overview',LayoutDashboard],['connectors','Connectors',Plug],['billing','Billing',Wallet],['team','Team',Users]];
 return <section className="connect-demo-workspace"><header className="connect-workspace-header"><div><span className="bw-connect-kicker">DEMO WORKSPACE</span><h1>{data.name}</h1><p>{plan.name} plan · local simulation only</p></div><button type="button" className="secondary" onClick={onReset}><RefreshCw size={16}/> Restart demo</button></header>
 <nav className="connect-demo-tabs" aria-label="Demo workspace views">{tabs.map(([id,label,Icon])=><button type="button" key={id} className="secondary" aria-pressed={tab===id} onClick={()=>setTab(id)}><Icon size={17}/>{label}</button>)}</nav>
 {tab==='overview'&&<><div className="connect-demo-metrics">{[[Plug,'Selected connections',data.connectors.length+' / '+plan.connections],[Package,'Product quota',plan.products.toLocaleString()],[Users,'Demo members','1'],[Wallet,'Indicative monthly price',connectPrice(plan.monthlyCents)]].map(([Icon,label,value])=><article key={label}><Icon size={22}/><small>{label}</small><strong>{value}</strong></article>)}</div><h2>Getting started</h2><p><Check size={16}/> Demo organization configured.</p><p><ShieldCheck size={16}/> No real data or credentials are stored.</p></>}
 {tab==='connectors'&&<><h2>Connector marketplace</h2><div className="connect-choice-grid">{connectors.map(c=><article key={c}><Plug size={22}/><h3>{c}</h3><span>{data.connectors.includes(c)?'Selected for demo':'Available in demo catalog'}</span><small>Not connected to an external system</small></article>)}</div></>}
 {tab==='billing'&&<><h2>Subscription preview</h2><article className="connect-billing-preview"><h3>{plan.name}</h3><strong>{connectPrice(plan.monthlyCents)} / month</strong><p>Not subscribed. No payment method collected.</p><Link to="/connect#connect-pricing">View proposed pricing</Link></article></>}
 {tab==='team'&&<><h2>Team preview</h2><article className="connect-billing-preview"><Users size={22}/><h3>Demo owner</h3><p>Owner role · simulated identity. Invitations are not available.</p></article></>}
 </section>
}
export function ConnectWorkspace(){
 const [workspace,setWorkspace]=useState(null);
 return <div className="bw-connect connect-workspace"><div className="connect-demo-banner"><ShieldCheck size={18}/><span>Interactive demo · no API calls, signup, billing or persistent storage.</span><Link to="/connect">Back to Connect</Link></div>{workspace?<Workspace data={workspace} onReset={()=>setWorkspace(null)}/>:<Wizard onComplete={setWorkspace}/>}</div>
}
