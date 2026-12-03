import {z} from 'zod';
export const statuses=['draft','in_review','approved','published','suspended','archived'];
export const currencies=['EUR','USD','GBP'];
const rule=z.discriminatedUnion('field',[
 z.object({field:z.literal('status'),op:z.enum(['eq','ne']),value:z.enum(statuses)}).strict(),
 z.object({field:z.literal('currency'),op:z.enum(['eq','ne']),value:z.enum(currencies)}).strict(),
 z.object({field:z.literal('cents'),op:z.enum(['eq','ne','gte','lte']),value:z.number().int().min(0).max(2147483647)}).strict()
]);
const node=z.lazy(()=>z.union([rule,z.object({logic:z.enum(['and','or']),rules:z.array(node).min(1).max(8)}).strict()]));
export function expressionValid(value,currency){
 let count=0;
 function bounded(n,depth){
  if(!n||typeof n!=='object'||++count>20||depth>3)return false;
  if('logic' in n)return Array.isArray(n.rules)&&n.rules.length<=8&&n.rules.every(r=>bounded(r,depth+1));
  return n.field!=='cents'||currencies.includes(currency);
 }
 return value===null||(bounded(value,0)&&node.safeParse(value).success);
}
export const newRule=()=>({field:'status',op:'eq',value:'published'});
export const newGroup=()=>({logic:'and',rules:[newRule()]});
