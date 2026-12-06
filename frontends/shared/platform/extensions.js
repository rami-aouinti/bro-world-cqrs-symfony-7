/** Local, trusted extensions registered by application code. */
export function createExtensionRegistry() {
  const slots=new Map();
  function register(slot,extension) {
    if(typeof slot!=='string'||!slot||typeof extension?.id!=='string'||!extension.id||typeof extension.render!=='function')throw new TypeError('Invalid extension');
    const entries=slots.get(slot)||new Map();
    if(entries.has(extension.id))throw new Error('Duplicate extension: '+extension.id);
    const order=extension.order??0;
    if(!Number.isFinite(order))throw new TypeError('Invalid extension order');
    const entry=Object.freeze({...extension,order});
    entries.set(entry.id,entry);slots.set(slot,entries);
    return ()=>{if(entries.get(entry.id)===entry)entries.delete(entry.id);};
  }
  function list(slot){return Object.freeze([...(slots.get(slot)?.values()||[])].sort((a,b)=>a.order-b.order||a.id.localeCompare(b.id)));}
  return Object.freeze({register,list});
}
