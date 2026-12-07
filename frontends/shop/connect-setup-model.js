const fields=Object.freeze({
 shopware:['Client ID','Client secret'],sylius:['Access token'],akeneo:['Access token'],pimcore:['API key','Data Hub configuration','Optional schema'],odoo:['Access token','Database name'],sap:['Access token']
});
export const setupSteps=Object.freeze(['Connection','Authentication','Validation','Review']);
export function credentialRequirements(connector){return [...(fields[connector]||[])]}
export function normalizePreviewOrigin(value){
 if(typeof value!=='string'||value.length>253||!/^https:\/\/[a-z0-9.-]+\/?$/i.test(value))throw new Error('Use an HTTPS origin without a path, query, credentials or port.');
 const url=new URL(value);
 const host=url.hostname;
 const labels=host.split('.');
 if(labels.length<2||labels.some(x=>!x||x.length>63||! /^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/i.test(x))||/^\d+$/.test(labels.at(-1))||/\.(local|localhost|internal|test|invalid)$/i.test(host))throw new Error('Use a public hostname.');
 return url.origin;
}
export function validatePreview(name,origin,connector){
 if(!Object.hasOwn(fields,connector))throw new Error('Unsupported connector.');
 if(typeof name!=='string'||!name.trim()||new TextEncoder().encode(name.trim()).length>160)throw new Error('Enter a connection name (maximum 160 UTF-8 bytes).');
 return {name:name.trim(),origin:normalizePreviewOrigin(origin),connector};
}
