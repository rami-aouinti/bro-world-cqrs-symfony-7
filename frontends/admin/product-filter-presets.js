import {z} from 'zod';
export const productFilterSchema=z.object({
 status:z.enum(['','draft','in_review','approved','published','suspended','archived']),
 currency:z.enum(['','EUR','USD','GBP']),
 sort:z.object({key:z.enum(['name','price']),direction:z.enum(['asc','desc'])}),
 minCents:z.number().int().min(0).max(2147483647).nullable().default(null),
 maxCents:z.number().int().min(0).max(2147483647).nullable().default(null),
 limit:z.union([z.literal(10),z.literal(20),z.literal(25),z.literal(50),z.literal(100)])
}).refine(v=>(v.sort.key!=='price'&&v.minCents===null&&v.maxCents===null||!!v.currency)&&(v.minCents===null||v.maxCents===null||v.minCents<=v.maxCents));
const presetSchema=z.array(z.object({name:z.string().trim().min(1).max(40),value:productFilterSchema})).max(12);
export function readProductPresets(raw){
 try{const parsed=presetSchema.safeParse(JSON.parse(raw||'[]'));return parsed.success?parsed.data:[]}catch{return []}
}
export function saveProductPreset(presets,name,value){
 const item={name:name.trim(),value};
 const result=presetSchema.safeParse([...presets.filter(p=>p.name!==item.name),item]);
 return result.success?result.data:null;
}
