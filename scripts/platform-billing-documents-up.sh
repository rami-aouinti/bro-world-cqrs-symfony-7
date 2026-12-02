#!/usr/bin/env bash
# Explicitly local development only: reuse the existing RustFS local credentials.
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
env_file=.env.microservices
test -f "$env_file" || { echo 'Run platform-browser-up.sh first'; exit 1; }

for suffix in ACCESS_KEY SECRET_KEY; do
    key="CATALOG_S3_$suffix"
    if ! grep -Eq "^$key=.+" "$env_file"; then
        if grep -Eq "^$key=" "$env_file"; then
            echo "$key is explicitly empty; configure it before continuing" >&2
            exit 1
        fi
        printf '\n%s=%s\n' "$key" "$(openssl rand -hex 24)" >> "$env_file"
    fi
    target="BILLING_S3_$suffix"
    if ! grep -Eq "^$target=.+" "$env_file"; then
        if grep -Eq "^$target=" "$env_file"; then
            echo "$target is explicitly empty; remove that empty entry before retrying" >&2
            exit 1
        fi
        # Copy the dotenv value without sourcing the file or printing credentials.
        value=$(sed -n "s/^$key=//p" "$env_file" | tail -n 1)
        printf '\n%s=%s\n' "$target" "$value" >> "$env_file"
    fi
done

dc=(docker compose --env-file "$env_file" -f compose.microservices.yaml --profile billing --profile billing-events --profile billing-documents --profile media)
# Existing storage volumes and credentials are preserved.
"${dc[@]}" up -d rustfs
"${dc[@]}" up -d --wait mysql-billing
"${dc[@]}" build billing-service
"${dc[@]}" run --rm --no-deps billing-migrate
# Provision only the configured local bucket. Do not change bucket ACLs.
"${dc[@]}" run --rm --no-deps -T --entrypoint php billing-service -r '
$endpoint = rtrim((string)getenv("BILLING_S3_ENDPOINT"), "/");
$bucket = (string)getenv("BILLING_S3_BUCKET");
$region = (string)getenv("BILLING_S3_REGION");
$access = (string)getenv("BILLING_S3_ACCESS_KEY");
$secret = (string)getenv("BILLING_S3_SECRET_KEY");
if ($endpoint !== "http://rustfs:9000" || $region !== "us-east-1" ||
    !preg_match("/^[a-z0-9][a-z0-9.-]{1,61}[a-z0-9]$/", $bucket) ||
    $access === "" || $secret === "" || !defined("CURLOPT_AWS_SIGV4")) {
    fwrite(STDERR, "Local S3 settings invalid; provision custom storage separately.\n"); exit(1);
}
$request = static function(string $method) use ($endpoint,$bucket,$region,$access,$secret): int {
    $curl = curl_init($endpoint."/".rawurlencode($bucket));
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_NOBODY => $method === "HEAD",
        CURLOPT_AWS_SIGV4 => "aws:amz:".$region.":s3",
        CURLOPT_USERPWD => $access.":".$secret,
        CURLOPT_HTTPHEADER => ["x-amz-content-sha256: ".hash("sha256","")],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 10,
    ]);
    if ($method === "PUT") curl_setopt($curl, CURLOPT_POSTFIELDS, "");
    $result = curl_exec($curl);
    return $result === false ? 0 : (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
};
for ($attempt=0;$attempt<30;$attempt++) {
    $status = $request("HEAD");
    if ($status === 200) { echo "Invoice bucket accessible.\n"; exit(0); }
    if ($status === 404) {
        $created = $request("PUT");
        if (($created === 200 || $created === 409) && $request("HEAD") === 200) {
            echo "Invoice bucket accessible.\n"; exit(0);
        }
        if ($created === 401 || $created === 403) { fwrite(STDERR,"Bucket creation denied.\n"); exit(1); }
    } elseif ($status === 401 || $status === 403) {
        fwrite(STDERR,"RustFS authentication or bucket permission denied.\n"); exit(1);
    }
    sleep(2);
}
fwrite(STDERR,"Invoice bucket unavailable; check RustFS logs.\n"); exit(1);
'
"${dc[@]}" up -d --no-deps --force-recreate billing-service billing-outbox billing-order-worker
"${dc[@]}" up -d billing-pdf-renderer
"${dc[@]}" up -d --no-deps --force-recreate billing-document-worker
"${dc[@]}" exec -T billing-service php bin/console app:billing:archive-invoices --no-interaction
echo 'Billing PDF services started. Existing pending invoices are retried automatically.'
