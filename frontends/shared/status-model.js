// Stable, presentation-only status semantics shared by Shop and Admin.
const groups = {
  success: ['approved','active','published','paid','captured','completed','delivered','resolved','succeeded','refunded','confirmed','recovered','healthy','sent','imported','applied'],
  warning: ['draft','pending','in_review','processing','scheduled','requested','awaiting_payment','partially_refunded','degraded','retrying','reserved','on_hold'],
  danger: ['failed','cancelled','canceled','declined','rejected','suspended','expired','error','unhealthy','blocked','dead'],
  info: ['open','in_progress','shipped','authorized','assigned','queued','accepted','in_transit','running'],
};
const tones = new Map(Object.entries(groups).flatMap(([tone, values])=>values.map(value=>[value,tone])));
export function normalizeStatus(status) {
  return String(status ?? '').trim().toLowerCase().replace(/[\s-]+/g,'_').replace(/[^a-z0-9_]/g,'') || 'unknown';
}
export function statusTone(status) { return tones.get(normalizeStatus(status)) ?? 'neutral'; }
