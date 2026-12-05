import React from 'react';
import {Button,Card,StatusBadge,EmptyState} from '../shared/ui';
import {MetricCard} from '../shared/components/MetricCard';
export default {title:'Bro World/Design System',component:Button};
export const Buttons={render:()=> <div className="row"><Button>Primary</Button><Button variant="secondary">Secondary</Button><Button loading>Loading</Button><Button disabled>Disabled</Button></div>};
export const Statuses={render:()=> <Card><div className="row">{['draft','published','paid','pending','cancelled'].map(s=><StatusBadge key={s} status={s}/>)}</div></Card>};
export const Metrics={render:()=> <MetricCard label="Demo metric" value={128} detail="Illustrative data"/>};
export const Empty={render:()=> <EmptyState title="Aucun résultat"/>};

export const BusinessStatuses={render:()=> <Card><div className="row">{['paid','delivered','recovered','pending','partially_refunded','degraded','failed','declined','open','in_transit','archived','unknown'].map(s=><StatusBadge key={s} status={s}/>)}</div></Card>};
