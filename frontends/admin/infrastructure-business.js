import {graphModel} from './infrastructure-model.js';
// Each route is backed by a Messenger transport and a Compose consumer command.
// No inferred producer edges or claims of end-to-end execution.
export const workflows={
 payment:{label:'Payment events',routes:[['payment_events','order_payment_events','payment.#','order-payment-consumer'],['reporting_payment_history','reporting_payment_captures','payment.captured.v1','reporting-payment-consumer'],['reporting_payment_history','reporting_payment_captures','payment.partially_refunded.v1','reporting-payment-consumer'],['reporting_payment_history','reporting_payment_captures','payment.refunded.v1','reporting-payment-consumer']]},
 billing:{label:'Billing & invoice email',routes:[['order_events','billing_order_invoices','order.ready_for_invoicing.v1','billing-order-worker'],['billing_events','notification_invoice_email','billing.invoice.email_requested.v1','notification-invoice-worker']]},
 shipping:{label:'Shipping & order status',routes:[['order_events','shipping_order_paid','order.paid.v1','shipping-worker'],['shipment_status_events','order_shipment_status','shipment.status_changed.v1','order-shipment-consumer']]},
 inventory:{label:'Inventory & procurement',routes:[['bro_world_events','inventory_catalog','App.Catalog.Domain.Event.ProductCreated','inventory-worker'],['bro_world_events','inventory_catalog','App.Catalog.Domain.Event.ProductArchived','inventory-worker'],['procurement_events','inventory_procurement_receipts','procurement.goods_received.v1','inventory-worker'],['inventory_availability_events','procurement_stock_signals','inventory.availability.changed.v1','procurement-stock-consumer']]},
 returns:{label:'Returns & support',routes:[['returns_events','support_return_requests','returns.requested.v1','support-return-consumer']]},
 marketing:{label:'Customer purchase journeys',routes:[['order_events','marketing_journey_purchases','order.customer_purchase_recorded.v1','marketing-journey-consumer']]}
};
export function businessModel(report,stale,key){
 const nodes=new Map(),edges=new Map();
 const infra=new Map(graphModel(report,stale).nodes.map(n=>[n.id,n]));
 const bindings=report?.broker_bindings;
 const queues=new Map((report?.rabbitmq?.queues||[]).map(q=>[q.name,q]));
 for(const [exchange,queue,routing,worker] of workflows[key]?.routes||[]){
  const a='exchange:'+exchange,b='queue:'+queue;
  const observed=!stale&&bindings?.available&&bindings.bindings.some(x=>x.source_name===exchange&&x.destination_name===queue&&x.destination_kind==='queue'&&x.routing_key===routing);
  const evidence=observed?'Binding observed':stale||!bindings?.available||bindings.truncated?'Not verified':'Not observed';
  nodes.set(a,{id:a,name:exchange,kind:'Exchange',status:'Unknown',rows:[]});
  nodes.set(b,{id:b,name:queue,kind:'Queue',status:'Unknown',rows:[],metrics:stale?undefined:queues.get(queue)});
  nodes.set(worker,infra.get(worker)||{id:worker,kind:'Worker',status:'Unknown',rows:[]});
  const id=JSON.stringify([a,b,routing]);edges.set(id,{id,source:a,target:b,label:routing, evidence});
  const wid=JSON.stringify([b,worker]);edges.set(wid,{id:wid,source:b,target:worker,label:'Configured consumer',evidence:'Declared only'});
 }
 return {nodes:[...nodes.values()],edges:[...edges.values()]};
}
