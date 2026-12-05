import React from 'react';
import {ReactFlow,Background,Controls,MiniMap,Handle,Position,MarkerType} from '@xyflow/react';
import '@xyflow/react/dist/style.css';
import {Mail,Clock,GitBranch,Zap} from 'lucide-react';
import {useLocale} from '../shared/locale';
import {canConnect,canvasPosition,triggerTypes} from './workflow-canvas-model';
const icons={wait:Clock,send_email:Mail,locale_branch:GitBranch};
function WorkflowNode({data,selected}){
 const Icon=icons[data.kind]||Zap;
 return <div className="bw-flow-node" data-kind={data.kind} data-selected={selected}>
 {!triggerTypes.has(data.kind)&&<Handle type="target" position={Position.Top}/>}
 <div className="bw-flow-node-title"><Icon size={18}/><strong>{data.label}</strong></div><small>{data.description}</small>
 <Handle type="source" position={Position.Bottom}/>
 </div>
}
const nodeTypes={workflow:WorkflowNode};
export function WorkflowCanvas({nodes,edges,templates,labels,locked,onPosition,onConnect,onDisconnect}){
 const {t}=useLocale();
 const template=id=>templates.find(x=>x.id===id)?.name||templates.find(x=>x.id===id)?.subject||t('Select template');
 const flowNodes=nodes.map((n,i)=>({id:n.id,type:'workflow',position:canvasPosition(n,i),data:{kind:n.type,label:t(labels[n.type]||n.type),description:n.type==='wait'?n.config.minutes+' '+t('Minutes'):n.type==='send_email'?template(n.config.template_id):n.type==='locale_branch'?n.config.locale.toUpperCase()+' → '+template(n.config.yes_template_id):t('Trigger')}}));
 const flowEdges=edges.map(e=>({...e,id:e.source+'--'+e.target,type:'smoothstep',markerEnd:{type:MarkerType.ArrowClosed},selectable:!locked}));
 return <div className="bw-flow-canvas" aria-label={t('Workflow canvas')}><ReactFlow nodes={flowNodes} edges={flowEdges} nodeTypes={nodeTypes} nodesDraggable={!locked} nodesConnectable={!locked} elementsSelectable={!locked} edgesReconnectable={false} deleteKeyCode={locked?null:['Backspace','Delete']} nodesFocusable={!locked} fitView minZoom={.15} maxZoom={2} onNodesChange={changes=>{if(!locked)for(const c of changes)if(c.type==='position'&&c.position)onPosition(c.id,c.position)}} onConnect={e=>{if(!locked&&canConnect(nodes,edges,e.source,e.target))onConnect(e.source,e.target)}} isValidConnection={e=>!locked&&canConnect(nodes,edges,e.source,e.target)} onEdgesChange={changes=>{if(!locked){const removed=new Set(changes.filter(c=>c.type==='remove').map(c=>c.id));if(removed.size)onDisconnect(edges.filter(e=>!removed.has(e.source+'--'+e.target)))}}}><Background gap={20}/><Controls showInteractive={false}/><MiniMap pannable zoomable nodeColor={n=>n.data.kind==='wait'?'#d97706':n.data.kind==='locale_branch'?'#8b5cf6':n.data.kind==='send_email'?'#2563eb':'#16a34a'}/></ReactFlow></div>
}
