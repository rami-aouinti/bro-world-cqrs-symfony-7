// Use the current storefront origin, never an imported external QR URL.
export function productQrUrl(product, origin) {
 const base = new URL(origin);
 const fallback = '/products/' + encodeURIComponent(product.id);
 const path = product.canonical_path;
 let url = new URL(fallback, base.origin);
 if (typeof path === 'string' && path.startsWith('/products/')) {
  const candidate = new URL(path, base.origin);
  if (candidate.origin === base.origin && candidate.pathname.startsWith('/products/')) url = candidate;
 }
 return url.origin + url.pathname;
}
