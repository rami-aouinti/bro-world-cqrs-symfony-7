// Public catalog endpoint builders. Transport remains shared/api.js.
const root='/api/catalog/public';
export const catalogPaths={
 products(params='',limit=20){
  const query=new URLSearchParams(params);
  query.set('limit',String(limit));
  return root+'/products?'+query.toString();
 },
 product:id=>root+'/products/'+encodeURIComponent(id),
 brands:()=>root+'/brands',
 categories:()=>root+'/categories',
 suggestions:q=>root+'/suggestions?'+new URLSearchParams({q:q.trim()}).toString()
};
