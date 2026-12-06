/** UI visibility only. The API must independently authorize every operation. */
export function canAccess({roles=[],requiredRoles=[],feature,flags={}}={}) {
  const available=new Set(roles);
  return requiredRoles.every(role=>available.has(role))&&(!feature||(Object.hasOwn(flags,feature)&&flags[feature]===true));
}
export function visibleModules(modules,{roles=[],flags={}}={}) {
  return modules.filter(module=>canAccess({roles,flags,requiredRoles:module.requiredRoles,feature:module.feature}));
}
