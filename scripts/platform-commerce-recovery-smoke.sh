#!/usr/bin/env bash
# Creates two isolated demo orders. Run against a disposable Compose deployment.
set -euo pipefail
cd "$(dirname "$0")/.."
dc=(docker compose --env-file .env.microservices -f compose.microservices.yaml --profile commerce)
api=http://localhost:8100
token=$(bash scripts/platform-token.sh)
auth=(-H "Authorization: Bearer $token" -H 'Content-Type: application/json')
suffix=$(openssl rand -hex 6)
product=$(curl -fsS -X POST "$api/api/catalog/products" "${auth[@]}" -d '{"name":"Recovery smoke fixture","cents":1200,"currency":"EUR"}' | jq -er .id)
curl -fsS -X PATCH "$api/api/catalog/products/$product/details" "${auth[@]}" -d "{\"sku\":\"QA-$suffix\",\"description\":\"Commerce recovery test\"}" >/dev/null
curl -fsS -X POST "$api/api/catalog/products/$product/publish" "${auth[@]}" >/dev/null

await_json(){
  local path=$1 condition=$2
  for ((attempt=0;attempt<60;attempt++)); do
    if curl -fsS "$api$path" "${auth[@]}" 2>/dev/null | jq -e "$condition" >/dev/null; then return; fi
    sleep 1
  done
  echo "Timed out: $path ($condition)" >&2
  return 1
}
await_json "/api/catalog/public/products/$product" '.cents==1200'
await_json "/api/inventory/products/$product" '.on_hand==0'
curl -fsS -X POST "$api/api/inventory/products/$product/receive" "${auth[@]}" -d '{"quantity":10}'
await_json "/api/inventory/products/$product" '.on_hand==10'

for outcome in capture cancel; do
  order=$(cat /proc/sys/kernel/random/uuid)
  curl -fsS -X PUT "$api/api/orders/$order" "${auth[@]}" -d "$(jq -nc --arg product "$product"     '{items:[{id:$product,quantity:1}],shipping:{name:"QA Client",address:"Test 1",city:"Köln",postalCode:"50000",country:"DE"}}')" >/dev/null
  "${dc[@]}" exec -T -e QA_ORDER="$order" -e QA_OUTCOME="$outcome" order-service php <<'PHP'
<?php
require '/app/vendor/autoload.php';
$db = new PDO(
    'mysql:host='.getenv('DATABASE_HOST').';dbname='.getenv('DATABASE_NAME'),
    getenv('DATABASE_USER'), getenv('DATABASE_PASSWORD'),
);
$id = getenv('QA_ORDER');
$select = $db->prepare('SELECT owner_hash, cents, currency FROM shop_orders WHERE id=? AND status=\'pending\'');
$select->execute([$id]);
$order = $select->fetch(PDO::FETCH_ASSOC) ?: throw new RuntimeException('Fixture missing');
$steps = $db->prepare('SELECT product_id, reservation_id, quantity FROM order_steps WHERE order_id=?');
$steps->execute([$id]);
$http = new App\Commerce\Http();
$token = $http->machineToken();
$secret = ['X-Commerce-Secret: '.getenv('COMMERCE_INTERNAL_SECRET')];
$payments = 'http://payment-service:8080/api/payments/internal/'.$id;
foreach ($steps->fetchAll(PDO::FETCH_ASSOC) as $step) {
    $stock = 'http://inventory-service:8080/api/inventory/products/'.$step['product_id'].'/reservations/'.$step['reservation_id'];
    $http->call($stock, 'PUT', ['quantity'=>(int) $step['quantity']], $token);
    $http->call($stock.'/confirm', 'POST', null, $token);
}
$http->call($payments, 'PUT', ['owner_hash'=>$order['owner_hash'], 'cents'=>(int) $order['cents'], 'currency'=>$order['currency'], 'choice'=>'approve'], $token, $secret);
$outcome = getenv('QA_OUTCOME');
$operation = Ramsey\Uuid\Uuid::uuid5(Ramsey\Uuid\Uuid::NAMESPACE_URL, 'order:'.$id.':'.$outcome)->toString();
$http->call($payments.'/'.$outcome, 'POST', null, $token, [...$secret, 'Idempotency-Key: '.$operation]);
$db->beginTransaction();
$db->prepare("UPDATE order_steps SET status='confirmed' WHERE order_id=?")->execute([$id]);
$db->prepare("UPDATE shop_orders SET status='authorized', payment_choice='approve', created_at=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 31 SECOND) WHERE id=?")->execute([$id]);
$db->commit();
PHP
  if [[ "$outcome" == capture ]]; then
    await_json "/api/orders/$order" '.status=="paid"'
    expected=1
  else
    await_json "/api/orders/$order" '.status=="cancelled"'
    expected=0
  fi
  await_json "/api/inventory/products/$product" '.on_hand==9 and .reserved==0'
  "${dc[@]}" exec -T -e QA_ORDER="$order" -e QA_EXPECTED="$expected" order-service php <<'PHP'
<?php
$db = new PDO('mysql:host='.getenv('DATABASE_HOST').';dbname='.getenv('DATABASE_NAME'), getenv('DATABASE_USER'), getenv('DATABASE_PASSWORD'));
$query = $db->prepare("SELECT COUNT(*) FROM order_integration_outbox WHERE event_type='order.paid.v1' AND JSON_UNQUOTE(JSON_EXTRACT(payload, '$.order_id'))=?");
$query->execute([getenv('QA_ORDER')]);
if ((int) $query->fetchColumn() !== (int) getenv('QA_EXPECTED')) {
    throw new RuntimeException('Unexpected number of OrderPaid messages.');
}
PHP
done
echo 'Commerce recovery smoke passed.'
