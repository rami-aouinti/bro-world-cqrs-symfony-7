import React,{useState} from 'react';
import {Tabs} from '../shared/components/Tabs';
import {Drawer} from '../shared/components/Drawer';
import {Modal} from '../shared/components/Modal';
import {Feedback,TableSkeleton} from '../shared/components/Feedback';
import {Button,Card,StatusBadge,EmptyState} from '../shared/ui';
import {MetricCard} from '../shared/components/MetricCard';
export default {title:'Bro World/Design System',component:Button};
export const Buttons={render:()=> <div className="row"><Button>Primary</Button><Button variant="secondary">Secondary</Button><Button loading>Loading</Button><Button disabled>Disabled</Button></div>};
export const Statuses={render:()=> <Card><div className="row">{['draft','published','paid','pending','cancelled'].map(s=><StatusBadge key={s} status={s}/>)}</div></Card>};
export const Metrics={render:()=> <MetricCard label="Demo metric" value={128} detail="Illustrative data"/>};
export const Empty={render:()=> <EmptyState title="Aucun résultat"/>};

export const BusinessStatuses={render:()=> <Card><div className="row">{['paid','delivered','recovered','pending','partially_refunded','degraded','failed','declined','open','in_transit','archived','unknown'].map(s=><StatusBadge key={s} status={s}/>)}</div></Card>};

export const ErrorFeedback={render:()=> <Feedback title="Cette page est indisponible" description="Rechargez la page pour réessayer." onRetry={()=>{}}/>};
export const TableLoading={render:()=> <TableSkeleton/>};

function OverlayDemo({drawer=false}){const [open,setOpen]=useState(false);const Component=drawer?Drawer:Modal;return <><Button onClick={()=>setOpen(true)}>Open</Button><Component open={open} onClose={()=>setOpen(false)} title="Preview"><p>Accessible overlay preview.</p><Button onClick={()=>setOpen(false)}>Close</Button></Component></>}
export const DialogExample={render:()=> <OverlayDemo/>};
export const DrawerExample={render:()=> <OverlayDemo drawer/>};

function TabsDemo(){const [value,setValue]=useState('overview');return <Tabs label="Preview" value={value} onChange={setValue} items={[{value:'overview',label:'Overview'},{value:'details',label:'Details'},{value:'history',label:'History'}]}>{active=><Card>{active}</Card>}</Tabs>}
export const InteractiveTabs={render:()=> <TabsDemo/>};
