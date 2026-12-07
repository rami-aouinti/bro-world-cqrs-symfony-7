import React,{useEffect,useMemo,useState} from 'react';
import {useQuery} from '@tanstack/react-query';
import {ReactFlow,Background,Controls,MiniMap,Handle,Position,MarkerType,useNodesState} from '@xyflow/react';
import '@xyflow/react/dist/style.css';
import {Network,Server,Database,Monitor,Workflow,Box,RefreshCw,Search,Maximize2,Minimize2,Radio} from 'lucide-react';
import {graphModel,impactOf,brokerModel,layoutNodes} from './infrastructure-model.js';
import './infrastructure-studio.css';
const icons={Worker:Workflow,Database,Frontend:Monitor,Microservice:Server,Infrastructure:Box,Exchange:Radio,Queue:Workflow};
const colors={Healthy:'#16a34a',Running:'#0ea5e9',Degraded:'#d97706',Down:'#dc2626',Restarting:'#9333ea',Stopped:'#64748b','Not created':'#64748b',Unknown:'#64748b'};
function InfraNode({data,selected}){
 const Icon=icons[data.kind]||Box;
 return <div className="infra-node" data-selected={selected} style={{'--node-status':colors[data.status]}}>
 <Handle type="target" position={Position.Top}/><div><Icon size={18}/><strong>{data.name||data.id}</strong></div><small>{data.kind} · {data.status}</small><Handle type="source" position={Position.Bottom}/></div>
}
const nodeTypes={infra:InfraNode};
export function InfrastructureStudio({call}){
 const q=useQuery({queryKey:['deployment-center'],queryFn:({signal})=>call('/api/configuration/admin/deployments',{signal}),refetchInterval:60000,retry:1});
 const [search,setSearch]=useState(''),[filter,setFilter]=useState('All'),[selected,setSelected]=useState(null),[mode,setMode]=useState('infrastructure'),[full,setFull]=useState(false);
 const stale=!!(q.isError||q.data?.stale||!q.data||Date.now()-Date.parse(q.data.generated_at)>600000);
 const model=useMemo(()=>mode==='broker'?brokerModel(q.data,stale):graphModel(q.data,stale),[q.data,stale,mode]);
 const visible=useMemo(()=>model.nodes.filter(n=>(filter==='All'||n.kind===filter)&&(n.name||n.id).toLowerCase().includes(search.toLowerCase())),[model,search,filter]);
 const [nodes,setNodes,onNodesChange]=useNodesState([]);
 useEffect(()=>{setNodes(previous=>{const old=new Map(previous.map(n=>[n.id,n.position]));const layout=layoutNodes(visible,model.edges);return visible.map((n,i)=>({id:n.id,type:'infra',position:old.get(n.id)||layout.get(n.id),data:n}))})},[visible,setNodes,model.edges]);
 const ids=new Set(visible.map(n=>n.id));
 const impact=selected?impactOf(selected,model.edges):new Set();
 const edges=model.edges.filter(e=>ids.has(e.source)&&ids.has(e.target)).map(e=>({...e,type:'smoothstep',markerEnd:{type:MarkerType.ArrowClosed},style:{stroke:selected&&(e.source===selected||e.target===selected)?'#38bdf8':'#64748b',strokeWidth:1.5}}));
 const detail=model.nodes.find(n=>n.id===selected);
 return <section className={"infra-studio"+(full?" infra-full":"")}><header><div><h1><Network size={25}/> Workflow Studio</h1><p>Infrastructure topology · read-only production monitoring</p></div><button className="secondary" onClick={()=>q.refetch()} disabled={q.isFetching}><RefreshCw size={16}/> Refresh</button></header>
 <div className="infra-summary">{['Healthy','Running','Degraded','Down','Restarting','Stopped','Not created','Unknown'].map(s=><div key={s}><span style={{color:colors[s]}}>●</span> {s}<strong>{model.nodes.filter(n=>n.status===s).length}</strong></div>)}</div>
 <p role="status">{mode==="broker"&&(!q.data?.broker_bindings?.available?"Broker bindings unavailable · ":q.data.broker_bindings.truncated?"Bindings truncated · ":"Broker bindings observed · ")}{q.isPending?'Loading snapshot…':stale?'Snapshot unavailable or stale — status unknown':'Snapshot: '+new Date(q.data.generated_at).toLocaleString()} · {q.data?.infrastructure_graph?.available?'Compose startup dependencies':'Dependency graph unavailable — observed containers only'}</p>
 <div className="infra-tools"><div role="group" aria-label="Graph mode"><button className="secondary" aria-pressed={mode==="infrastructure"} onClick={()=>{setMode("infrastructure");setFilter("All");setSelected(null)}}>Infrastructure</button><button className="secondary" aria-pressed={mode==="broker"} onClick={()=>{setMode("broker");setFilter("All");setSelected(null)}}>Event Bus</button><button className="secondary" onClick={()=>setFull(v=>!v)} aria-label={full?"Exit fullscreen":"Fullscreen"}>{full?<Minimize2 size={16}/>:<Maximize2 size={16}/>}</button></div><label><Search size={16}/><input aria-label="Search services" placeholder="Search components…" value={search} onChange={e=>setSearch(e.target.value)}/></label><select aria-label="Component type" value={filter} onChange={e=>setFilter(e.target.value)}>{(mode==='broker'?['All','Exchange','Queue']:['All','Microservice','Worker','Database','Frontend','Infrastructure']).map(k=><option key={k}>{k}</option>)}</select></div>
 <div className="infra-workspace"><div className="infra-canvas">{nodes.length>0?<ReactFlow nodes={nodes} edges={edges} nodeTypes={nodeTypes} onNodesChange={onNodesChange} onNodeClick={(_,n)=>setSelected(n.id)} onPaneClick={()=>setSelected(null)} nodesConnectable={false} edgesReconnectable={false} deleteKeyCode={null} fitView minZoom={.05} maxZoom={2}><Background gap={20}/><Controls showInteractive={false}/><MiniMap pannable zoomable nodeColor={n=>colors[n.data.status]}/></ReactFlow>:<p>No components available.</p>}</div>
 <aside className="infra-details">{detail?<><h2>{detail.name||detail.id}</h2><p>{detail.kind} · {detail.status}</p>{detail.metrics&&<><h3>Queue counters</h3><p>Ready: {detail.metrics.messages_ready} · Unacknowledged: {detail.metrics.messages_unacknowledged} · Consumers: {detail.metrics.consumers}</p></>}<h3>{mode==='broker'?'Destinations':'Declared dependencies'}</h3>{model.edges.filter(e=>e.source===detail.id).map(e=><button className="secondary" key={e.id} onClick={()=>setSelected(e.target)}>{e.target}</button>)}<h3>{mode==='broker'?'Upstream bindings':'Potentially impacted'}</h3><p>{mode==='broker'?'Bindings do not identify producer or consumer processes.':'Based on startup dependencies, not observed traffic.'}</p>{[...impact].sort().map(id=><button className="secondary" key={id} onClick={()=>setSelected(id)}>{id}</button>)}<h3>Containers</h3>{detail.rows.map((r,i)=><div key={i}><p>{r.status} / {r.health}</p><small>Restarts: {r.restarts} · OOM: {r.oom?'yes':'no'}</small>{!stale&&q.data?.container_metrics?.containers?.filter(m=>m.name===r.name).map(m=><p key={m.name}>CPU: {m.cpu} · RAM: {m.memory} ({m.memory_percent})</p>)}</div>)}</>:<p>Select a component to inspect its status and dependencies.</p>}</aside></div></section>
}
