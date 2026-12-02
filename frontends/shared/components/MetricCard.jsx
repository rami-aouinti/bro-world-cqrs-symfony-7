import React from 'react';
import {Card} from '../ui';
export function MetricCard({label,value,detail,icon}){
 return <Card className="bw-metric"><div className="bw-metric__label">{label}{icon&&<span aria-hidden="true">{icon}</span>}</div><strong className="bw-metric__value">{value??'—'}</strong>{detail&&<small>{detail}</small>}</Card>
}
