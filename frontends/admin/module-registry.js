const groups=[['Vue générale',[['/','Dashboard','◫'],['/workspace','Mon espace','⊞'],['/reporting','reporting.title','▥']]],['Catalogue',[['/products','Produits','▦'],['/inventory','Inventaire','▤'],['/suppliers','Fournisseurs','◇'],['/categories','Catégories','≡'],['/brands','Marques','◈'],['/attributes','Attributs','⊞']]],['Commerce',[['/orders','Commandes','▣'],['/payments','Paiements','€'],['/billing','admin.billing.title','▧'],['/returns','admin.returns.title','↶'],['/sales','Sales Manager','%'],['/coupons','Coupons','%'],['/calendar','Calendrier','▦'],['/reviews','Avis clients','☆'],['/users','Utilisateurs','◎']]],['Contenu & système',[['/homepage','Homepage','▧'],['/blog','Blog & CMS','▧'],['/cms-media','Media Library','◇'],['/configuration','Configuration','⚙'],['/deployments','Deployment Center','◇'],['/system/workflow-studio','Workflow Studio','◇'],['/notifications','notification.title','◇']]]];
groups.push(['Enterprise',[["/enterprise/cart","Carts","◇"],["/enterprise/marketing","Campaigns","◇"],["/enterprise/procurement","Purchase orders","◇"],["/enterprise/loyalty","Rewards","◇"],["/enterprise/support","Support tickets","◇"],["/enterprise/fraud","Risk assessments","◇"],["/enterprise/recommendation","Recommendations","◇"],["/integrations","Integration Center","◇"]]]);
groups.push(['SaaS Management',[['/saas','Business Overview','◇'],['/integrations/sandbox','Connector Sandbox','◇']]]);
export const modules = Object.freeze(groups.flatMap(([group,items])=>items.map(([path,label,icon])=>Object.freeze({
  id:path==='/'?'dashboard':path.slice(1).replaceAll('/','.'),
  path, label, icon, group,
  route:path.startsWith('/enterprise/')?'/enterprise/:service':path
}))));
export function navigationGroups(entries=modules) {
  const result=new Map();
  for(const entry of entries){
    if(!result.has(entry.group))result.set(entry.group,[]);
    result.get(entry.group).push([entry.path,entry.label,entry.icon]);
  }
  return [...result];
}
export function validateModules(entries,routes){
  const ids=new Set(),paths=new Set(),registered=new Set(routes.map(route=>route.path));
  for(const entry of entries){
    if(!entry.id||ids.has(entry.id)||paths.has(entry.path))throw new Error('Duplicate or invalid module: '+entry.id);
    if(!registered.has(entry.route))throw new Error('Missing module route: '+entry.route);
    ids.add(entry.id);paths.add(entry.path);
  }
  return true;
}
