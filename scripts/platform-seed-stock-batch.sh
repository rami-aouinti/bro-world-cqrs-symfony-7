#!/usr/bin/env bash
# Compact demo only. Stop checkout, imports and other stock writers before apply.
set -euo pipefail
cd "$(dirname "$0")/.."
limit=100
target=100
mode=plan
while (($#)); do
    case "$1" in
        --limit) limit="$2"; shift 2;;
        --target) target="$2"; shift 2;;
        --apply) mode=apply; shift;;
        *) echo "Unknown argument: $1" >&2; exit 2;;
    esac
done
[[ "$limit" =~ ^[1-9][0-9]{0,2}$ ]] && ((limit<=100)) || exit 2
[[ "$target" =~ ^[1-9][0-9]{0,3}$ ]] || exit 2
if [[ "$mode" == apply && "${FIXTURE_CONFIRM_PUBLIC_DEMO:-}" != YES ]]; then
    echo "Demo only: set FIXTURE_CONFIRM_PUBLIC_DEMO=YES; pause checkout and stock writers first." >&2
    exit 2
fi
exec 9>/var/lock/bro-world-stock-seed.lock
flock -n 9 || { echo "Another stock seed is running" >&2; exit 1; }
compose=(python3 scripts/platform-compact.py compose)
sql() {
    "${compose[@]}" exec -T mysql-shared sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -N -B' 
}
pending=$(sql <<'SQL'
SELECT (SELECT COUNT(*) FROM inventory_db.inventory_outbox WHERE published_at IS NULL)
     + (SELECT COUNT(*) FROM inventory_db.inventory_availability_outbox WHERE published_at IS NULL);
SQL
)
if [[ "$mode" == apply ]] && ((pending>0)); then
    echo "Wait for existing inventory outboxes to drain ($pending pending)." >&2
    exit 1
fi
ids=$(sql <<SQL
SELECT p.id FROM catalog_db.catalog_products p
JOIN inventory_db.inventory_stock s ON s.product_id=p.id
WHERE p.status='published' AND s.closed=0 AND s.on_hand-s.reserved=0
ORDER BY p.id LIMIT $limit;
SQL
)
if [[ -z "$ids" ]]; then echo "No eligible products"; exit 0; fi
printf '%s\n' "$ids"
echo "Mode: $mode; target available: $target; candidates: $(wc -l <<<"$ids")"
[[ "$mode" == apply ]] || exit 0
"${compose[@]}" exec -T order-service php -r '
require "vendor/autoload.php";
$http=new App\Commerce\Http();
$token=$http->machineToken();
$target=(int)$argv[2];
foreach(preg_split("/\s+/",trim($argv[1])) as $id){
    if(!Ramsey\Uuid\Uuid::isValid($id))throw new RuntimeException("Invalid product ID");
    $base="http://inventory-service:8080/api/inventory";
    // Read the authoritative aggregate, not the lagging projection.
    $state=$http->call($base."/integrations/products/".$id."/stock-state","GET",null,$token);
    if(!isset($state["closed"],$state["available"]) || !is_int($state["available"]))throw new RuntimeException("Invalid authoritative stock response");
    if($state["closed"] || $state["available"]!==0){echo "Skipped $id\n";continue;}
    try{
        $http->call($base."/products/".$id."/receive","POST",["quantity"=>$target],$token);
    }catch(Throwable $e){
        fwrite(STDERR,"Receive outcome uncertain for $id; inspect authoritative state before restarting.\n");
        throw $e;
    }
    echo "Received $target for $id\n";
    usleep(200000);
}
' "$ids" "$target"
echo "Batch accepted. Wait for projections and outboxes before the next batch."
