import {parse} from '@babel/parser';
import {readFileSync,readdirSync} from 'node:fs';
import {join,relative} from 'node:path';
import {fileURLToPath} from 'node:url';
const root=fileURLToPath(new URL('../',import.meta.url));
const catalogs=Object.fromEntries(['en','fr','de','ar'].map(l=>[l,JSON.parse(readFileSync(join(root,'shared/i18n',l+'.json'),'utf8'))]));
const attrs=new Set(['title','description','eyebrow','label','placeholder','aria-label','alt','caption']);
const translatedProps={PageHeader:new Set(['title','description','eyebrow']),EmptyState:new Set(['title','description']),LoadingState:new Set(['label']),DataTable:new Set(['caption']),StatusChart:new Set(['title','description'])};
const skip=new Set(['SKU','UUID','SEO','UTC','EUR','USD','GBP','S3','JSON','HTML','HTTP','HTTPS','Slug','Meta title','Meta description','BRO WORLD','Bro World','B','v','KiB','Ctrl K','/pages/','DHL, DPD, UPS…','WhatsApp']);
function* files(dir){for(const e of readdirSync(dir,{withFileTypes:true})){const p=join(dir,e.name);if(e.isDirectory())yield* files(p);else if(/\.(jsx|tsx)$/.test(p)&&!p.includes('.stories.'))yield p}}
export function auditSource(source,path,catalog=catalogs.en){
 const issues=[],ast=parse(source,{sourceType:'module',plugins:['jsx','typescript']});
 const add=(node,kind,value)=>issues.push({file:path,line:node.loc.start.line,kind,value});
 const visible=v=>{if(typeof v!=='string')return false;const clean=v.trim().replace(/^[·\s]+|[·\s]+$/g,'');return /\p{L}/u.test(clean)&&!skip.has(clean)&&!/^https?:\/\//.test(clean)};
 const key=(n,v)=>{if(!v.trim())return;if(!Object.hasOwn(catalog,v)&&!Object.hasOwn(catalog,v+'_one')&&!Object.hasOwn(catalog,v+'_other'))add(n,'missing-key',v)};
 const strings=(n,cb)=>{if(!n)return;if(n.type==='StringLiteral')cb(n,n.value);else if(n.type==='ConditionalExpression'){strings(n.consequent,cb);strings(n.alternate,cb)}else if(n.type==='LogicalExpression'&&n.operator==='||')strings(n.right,cb)};
 const walk=(n,parent,translated=false)=>{if(!n||typeof n!=='object')return;
  const isT=n.type==='JSXElement'&&n.openingElement.name.type==='JSXIdentifier'&&n.openingElement.name.name==='T';
  if(n.type==='JSXText'){const v=n.value.trim().replace(/\s+/g,' ');if(visible(v)){if(translated)key(n,v);else add(n,'raw-text',v)}}
  if(n.type==='JSXAttribute'&&attrs.has(n.name.name)&&n.value?.type==='StringLiteral'&&visible(n.value.value)){const component=parent?.name?.name;if(translatedProps[component]?.has(n.name.name))key(n,n.value.value);else add(n,'raw-attribute',n.value.value)}
  if(n.type==='JSXExpressionContainer'&&parent?.type!=='JSXAttribute')strings(n.expression,(x,v)=>{if(translated)key(x,v);else if(visible(v))add(x,'raw-expression',v)});
  if(n.type==='CallExpression'&&n.callee.type==='Identifier'&&n.callee.name==='t')strings(n.arguments[0],key);
  for(const [k,v] of Object.entries(n)){if(['loc','start','end','extra','comments','tokens'].includes(k))continue;if(Array.isArray(v))for(const x of v)walk(x,n,translated||isT);else if(v?.type)walk(v,n,translated||isT)}
 };
 walk(ast,null);return issues;
}
export function runAudit(){const issues=[];for(const dir of ['admin','shop','shared'])for(const p of files(join(root,dir))){try{issues.push(...auditSource(readFileSync(p,'utf8'),relative(root,p)))}catch(e){issues.push({file:relative(root,p),line:e.loc?.line||0,kind:'parse-error',value:e.message})}}return issues}
if(process.argv[1]&&fileURLToPath(import.meta.url)===process.argv[1]){
 const issues=runAudit();if(process.argv.includes('--json'))console.log(JSON.stringify(issues,null,2));else{for(const x of issues)console.log(x.file+':'+x.line+' ['+x.kind+'] '+x.value);console.log('Total findings: '+issues.length)}
 if(issues.some(x=>x.kind==='parse-error')||(process.argv.includes('--strict')&&issues.length))process.exitCode=1;
}
