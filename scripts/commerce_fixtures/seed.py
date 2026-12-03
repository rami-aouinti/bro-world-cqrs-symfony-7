"""Generate reproducible local commerce data through the platform's business APIs."""
import argparse
import fcntl
import json
import math
import os
import random
import signal
import sys
import time
import uuid
from collections import Counter, defaultdict
from datetime import datetime, timedelta, timezone
from pathlib import Path

from identity import API, check_admin_login, customer, customer_name, local_client, local_key, password, request, username

RETURNS = ("full_refund", "partial_refund", "inspected", "approved", "rejected", "requested")
CYCLE = RETURNS + ("declined", "declined", "pending") + ("paid",) * 11
CITIES = (("Köln", "50667", "DE"), ("Lyon", "69001", "FR"), ("Tunis", "1000", "TN"),
          ("Berlin", "10115", "DE"), ("Bruxelles", "1000", "BE"))


def orders(users, count):
    for index in range(count):
        turn, user = divmod(index, users)
        scenario = CYCLE[(user + 7 * turn) % len(CYCLE)]
        order_id = uuid.uuid5(uuid.NAMESPACE_URL, f"bro-world:fixture:customer:{user+1}:order:{turn+1}")
        yield user + 1, str(order_id), scenario


def cart(order_id, products, scenario):
    rng = random.Random(order_id)
    group = rng.choice(list(products.values()))
    chosen = rng.sample(group, min(len(group), rng.randint(1, 3)))
    items = [{"id": product, "quantity": rng.randint(1, 3)} for product in chosen]
    if scenario == "partial_refund":
        items[0]["quantity"] = max(2, items[0]["quantity"])
    return items


def suppliers(count, products, operator):
    known = {}
    page = 1
    while True:
        listing = request("GET", f"{API}/catalog/suppliers?q=bw-fixture-supplier-&limit=100&page={page}", token=operator)
        for row in listing["items"]:
            known[row["email"]] = row
        if page * listing["limit"] >= listing["total"]:
            break
        if not listing["items"] or listing["page"] != page:
            raise RuntimeError("Supplier pagination stopped before reaching the total")
        page += 1
    ids = []
    for i in range(1, count + 1):
        regions = ("Rhein", "Sahel", "Atlas", "Meuse", "Loire")
        trades = ("Home Goods", "Electronics", "Grocery", "Textiles", "Beauty", "Wholesale")
        name = f"{regions[(i - 1) % len(regions)]} {trades[((i - 1) // len(regions)) % len(trades)]} · {i:05d}"
        email = f"bw-fixture-supplier-{i:05d}@example.invalid"
        row = known.get(email)
        if row and row["name"] != name:
            raise RuntimeError(f"Fixture supplier email collision: {email}")
        if row is None:
            row = request("POST", API + "/catalog/suppliers", {"name": name, "email": email}, operator)
        ids.append(row["id"])
    # Assign every supplier and every feed product at least once.
    for i in range(max(len(products), count)):
        product, cents, currency = products[i % len(products)]
        supplier = ids[i % count]
        request("PUT", f"{API}/catalog/content/{product}/suppliers/{supplier}", {
            "supplier_sku": f"FX-{product[:8]}-{i % count + 1:05d}", "currency": currency,
            "purchase_cents": max(1, cents * 65 // 100), "lead_days": 1 + i % 12,
        }, operator)


def checkout(order_id, user, scenario, products, token, operator, stock, checkout_times):
    url = f"{API}/orders/{order_id}"
    row = request("GET", url, token=token, missing=True)
    if row is None:
        city, postal, country = CITIES[(user - 1) % len(CITIES)]
        shipping = {"name": " ".join(customer_name(user)), "address": f"Fixture Street {user}",
                    "city": city, "postalCode": postal, "country": country}
        row = request("PUT", url, {"items": cart(order_id, products, scenario), "shipping": shipping}, token)
    expected = {"declined": "cancelled", "pending": "pending"}.get(scenario, "paid")
    if scenario != "pending" and row["status"] not in ("paid", "cancelled"):
        for item in row["items"]:
            product, quantity = item["id"], item["quantity"]
            inventory = f"{API}/inventory/products/{product}"
            if stock.get(product, 0) < quantity:
                current = wait_for("Inventory stock for " + product, lambda: request(
                    "GET", inventory, token=operator, missing=True))
                available = int(current["available"])
                if available < quantity:
                    # Re-read before each top-up. Never replay a receive after an unknown outcome.
                    request("POST", inventory + "/receive", {"quantity": 20 - available}, operator)
                    available = 20
                stock[product] = available
        choice = "decline" if scenario == "declined" else "approve"
        started = time.monotonic()
        row = request("POST", url + "/checkout", {"choice": choice, "provider": "fake"}, token)
        checkout_times.append(time.monotonic() - started)
        if row["status"] == "paid":
            for item in row["items"]:
                stock[item["id"]] -= item["quantity"]
    if row["status"] != expected or (scenario == "declined" and row["last_error"] != "Payment declined"):
        raise RuntimeError(f"Order {order_id}: expected {expected} for {scenario}, got {row['status']} ({row.get('last_error')})")
    return row


def wait_for(description, check):
    deadline = time.monotonic() + 120
    while True:
        result = check()
        if result:
            return result
        if time.monotonic() >= deadline:
            raise RuntimeError(f"Timed out waiting for {description}. Check the Commerce workers and rerun.")
        time.sleep(2)


def send_delivery(order_id, operator, signing_key):
    shipment = wait_for("Shipping to create " + order_id, lambda: request(
        "GET", f"{API}/shipments/admin/{order_id}", token=operator, missing=True))
    paid_at = datetime.fromisoformat(shipment["created_at"]).replace(tzinfo=timezone.utc)
    for seconds, state in enumerate(("shipped", "delivered"), 1):
        if shipment["status"] == "delivered" or shipment["status"] == state:
            continue
        request("POST", API + "/webhooks/shipping/dhl", {
            "order_id": order_id, "event_id": f"fixture-{order_id}-{state}",
            "event_type": "shipment." + state, "tracking_number": "FX" + order_id.replace("-", ""),
            "occurred_at": (paid_at + timedelta(seconds=seconds)).isoformat(),
        }, signing_key=signing_key)


def return_order(row, scenario, token, operator):
    order_id = row["id"]
    rid = uuid.uuid5(uuid.NAMESPACE_URL, "bro-world:fixture:return:" + order_id)
    admin = f"{API}/returns/admin/requests/{rid}"
    detail = request("GET", admin, token=operator, missing=True)
    items = row["items"]
    lines = [{"order_line_id": i["id"], "quantity": i["quantity"]} for i in items]
    if scenario != "full_refund":
        # Checkout sorts product IDs, so the first stored line can differ from the input.
        line = max(lines, key=lambda x: x["quantity"])
        lines = [{"order_line_id": line["order_line_id"], "quantity": 1}]
    if detail is None:
        wait_for("delivered order projection " + order_id, lambda: request(
            "GET", f"{API}/orders/{order_id}/return-eligibility", token=token)["eligible"])
        detail = request("PUT", f"{API}/returns/requests/{rid}", {
            "order_id": order_id, "reason": "Fixture: " + scenario.replace("_", " "), "lines": lines,
        }, token)
    if detail["status"] == "requested" and scenario != "requested":
        decision = {"status": "approved"} if scenario != "rejected" else {
            "status": "rejected", "reason": "Fixture: item outside the requested condition"}
        request("PUT", admin + "/decision", decision, operator)
        detail = request("GET", admin, token=operator)
    if detail["status"] == "approved" and scenario in ("inspected", "full_refund", "partial_refund"):
        inspected = [{"order_line_id": line["order_line_id"], "received_quantity": line["quantity"],
                      "accepted_quantity": line["quantity"]} for line in lines]
        request("PUT", admin + "/inspection", {"lines": inspected}, operator)
        detail = request("GET", admin, token=operator)
    expected = "inspected" if scenario.endswith("_refund") else scenario
    if detail["status"] != expected or detail["order_id"] != order_id:
        raise RuntimeError(f"Return {rid}: expected {expected} for order {order_id}")
    if scenario.endswith("_refund"):
        allocation = detail["refund_allocation"]
        if not allocation:
            request("PUT", admin + "/refund-allocation", token=operator)
        if not allocation or not allocation["confirmed_at"]:
            request("PUT", admin + "/refund", token=operator)
        confirmed = request("GET", admin, token=operator)["refund_allocation"]
        if not confirmed or not confirmed["confirmed_at"] or confirmed["cents"] <= 0:
            raise RuntimeError(f"Refund was not confirmed for return {rid}")
    return expected


def payment_status(order, scenario, token):
    row = request("GET", f"{API}/payments/{order['id']}", token=token, missing=True)
    expected = {"full_refund": "refunded", "partial_refund": "partially_refunded",
                "declined": "declined", "pending": "none"}.get(scenario, "captured")
    actual = row["status"] if row else "none"
    if actual != expected or (row and (row["currency"] != order["currency"] or int(row["cents"]) != int(order["cents"]))):
        raise RuntimeError(f"Payment for {order['id']}: expected {expected} for {order['cents']} {order['currency']}, got {actual}")
    return actual


def seed(args, key):
    feed = []
    by_currency = defaultdict(list)
    for line in sys.stdin:
        product, cents, currency = line.split()
        product = str(uuid.UUID(product))
        feed.append((product, int(cents), currency))
        by_currency[currency].append(product)
    if not feed:
        raise RuntimeError("No published DummyJSON products. Run bash scripts/platform-import-dummyjson.sh first.")
    signing_key = os.environ.get("SHIPMENT_WEBHOOK_SECRET", "").encode()
    if not signing_key:
        raise RuntimeError("Missing local SHIPMENT_WEBHOOK_SECRET. Start the Commerce stack first.")
    started = time.monotonic()
    report = {"feed_products": len(feed), "users": args.users, "suppliers": args.suppliers,
              "orders": Counter(), "payments": Counter(), "returns": Counter()}
    with local_client(key) as (master, credentials, operator):
        # Check required application routes before creating data.
        for service in ("shipping", "inventory"):
            request("GET", f"http://{service}-service:8080/health/ready")
        for path in ("/users/admin/profiles?limit=1", "/orders/admin?limit=1", "/payments/admin?limit=1",
                     "/returns/admin/requests?limit=1"):
            request("GET", API + path, token=operator)
        suppliers(args.suppliers, feed, operator)
        print(f"Linked {args.suppliers} suppliers to {len(feed)} feed products.")
        tokens = {i: customer(i, key, master, credentials) for i in range(1, args.users + 1)}
        print(f"Verified {len(tokens)} customer profiles.")
        stock, returns, checkout_times = {}, [], []
        for n, (user, order_id, scenario) in enumerate(orders(args.users, args.orders), 1):
            order = checkout(order_id, user, scenario, by_currency, tokens[user], operator, stock, checkout_times)
            report["orders"][order["status"]] += 1
            if scenario in RETURNS:
                returns.append((user, order, scenario))
            else:
                report["payments"][payment_status(order, scenario, tokens[user])] += 1
            if n % 50 == 0:
                print(f"Orders checked: {n}/{args.orders}")
        for _, order, _ in returns:
            send_delivery(order["id"], operator, signing_key)
        for n, (user, order, scenario) in enumerate(returns, 1):
            state = return_order(order, scenario, tokens[user], operator)
            report["returns"][state] += 1
            report["payments"][payment_status(order, scenario, tokens[user])] += 1
            if n % 25 == 0:
                print(f"Returns checked: {n}/{len(returns)}")
    if checkout_times:
        milliseconds = sorted(round(t * 1000) for t in checkout_times)
        report["checkout_ms"] = {"samples": len(milliseconds),
                                 "p50": milliseconds[math.ceil(0.50 * len(milliseconds)) - 1],
                                 "p95": milliseconds[math.ceil(0.95 * len(milliseconds)) - 1],
                                 "max": milliseconds[-1]}
    report["elapsed_seconds"] = round(time.monotonic() - started, 1)
    print(json.dumps(report, indent=2))


def positive(raw):
    value = int(raw)
    if value < 1:
        raise argparse.ArgumentTypeError("must be at least 1")
    return value


def stop(signum, frame):
    raise SystemExit(128 + signum)


def main():
    signal.signal(signal.SIGTERM, stop)
    parser = argparse.ArgumentParser(description=__doc__, epilog=(
        "The shell launcher accepts --running-admin or --ask-admin before these options "
        "to select the Keycloak administrator credentials."
    ))
    parser.add_argument("--users", type=positive, default=100)
    parser.add_argument("--suppliers", type=positive, default=100)
    parser.add_argument("--orders", type=positive, default=1000)
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument("--check-auth", action="store_true", help="check the master admin login and client-list access")
    mode.add_argument("--plan", action="store_true", help="show the scenario counts without writing data")
    mode.add_argument("--login", type=positive, metavar="N", help="print the local store credentials for fixture customer N")
    args = parser.parse_args()
    if args.check_auth:
        check_admin_login()
        print("Keycloak master login OK. The account can list clients in bro-world.")
        return
    if args.plan:
        mix = Counter(s for _, _, s in orders(args.users, args.orders))
        print(json.dumps({"users": args.users, "suppliers": args.suppliers, "orders": args.orders, "scenarios": mix}, indent=2))
        return
    os.umask(0o077)
    directory = Path("/data")
    with (directory / "seed.lock").open("a") as lock:
        try:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            raise RuntimeError("Another commerce fixture run is active") from None
        if args.login and not (directory / "key").is_file():
            raise RuntimeError("Seed the local fixture accounts before requesting a login")
        key = local_key(directory)
        if args.login:
            name = username(args.login)
            print(name, password(key, "customer:" + name), sep="\n")
        else:
            seed(args, key)


if __name__ == "__main__":
    try:
        main()
    except (RuntimeError, ValueError, OSError) as exc:
        sys.exit(f"Commerce fixtures stopped: {exc}")
