import sys
import unittest
from collections import Counter
from pathlib import Path
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import seed


class CommerceFixturesTest(unittest.TestCase):
    def test_scaling_preserves_existing_orders_and_customer_coverage(self):
        plan = list(seed.orders(100, 1000))
        self.assertEqual(plan, list(seed.orders(100, 1100))[:1000])
        self.assertEqual(Counter(u for u, _, _ in plan), dict.fromkeys(range(1, 101), 10))
        self.assertEqual(len({oid for _, oid, _ in plan}), len(plan))
        mix = Counter(s for _, _, s in plan)
        self.assertEqual({**dict.fromkeys(seed.RETURNS, 50), "pending": 50, "declined": 100, "paid": 550}, mix)

    def test_cart_uses_one_feed_currency_and_partial_refund_leaves_a_balance(self):
        currencies = {"USD": ["a", "b"], "EUR": ["c"]}
        for _, oid, scenario in seed.orders(10, 100):
            cart = seed.cart(oid, currencies, scenario)
            ids = [line["id"] for line in cart]
            self.assertEqual(len(ids), len(set(ids)))
            self.assertTrue(any(set(ids) <= set(group) for group in currencies.values()))
            if scenario == "partial_refund":
                self.assertGreater(sum(line["quantity"] for line in cart), 1)
            self.assertEqual(cart, seed.cart(oid, currencies, scenario))

    def test_new_checkout_uses_customer_identity_and_receives_only_missing_stock(self):
        item = {"id": "p", "quantity": 2}
        initial = {"id": "order", "items": [item], "status": "pending"}
        paid = dict(initial, status="paid")
        customer, operator, stock, times = object(), object(), {}, []
        with patch.object(seed, "request", side_effect=[None, initial, {"available": 1}, None, paid]) as api:
            row = seed.checkout("order", 1, "paid", {"USD": ["p"]}, customer, operator, stock, times)
        self.assertEqual(paid, row)
        read, create, stock_read, receive, charge = api.call_args_list
        self.assertIs(customer, read.kwargs["token"])
        self.assertIs(customer, create.args[3])
        self.assertIs(operator, stock_read.kwargs["token"])
        self.assertEqual(("POST", seed.API + "/inventory/products/p/receive", {"quantity": 19}, operator), receive.args)
        self.assertEqual(("POST", seed.API + "/orders/order/checkout", {"choice": "approve", "provider": "fake"}, customer), charge.args)
        self.assertEqual({"p": 18}, stock)
        self.assertEqual(1, len(times))

    def test_new_partial_rma_follows_customer_and_admin_routes(self):
        items = [{"id": "a", "quantity": 1}, {"id": "b", "quantity": 3}]
        row = {"id": "order", "items": items}
        state = {"order_id": "order", "refund_allocation": None}
        requested = dict(state, status="requested")
        approved = dict(state, status="approved")
        inspected = dict(state, status="inspected")
        confirmed = dict(inspected, refund_allocation={"confirmed_at": "2026-01-01", "cents": 10})
        replies = [None, {"eligible": True}, requested, None, approved, None, inspected, None, None, confirmed]
        customer, operator = object(), object()
        with patch.object(seed, "request", side_effect=replies) as api:
            self.assertEqual("inspected", seed.return_order(row, "partial_refund", customer, operator))
        calls = api.call_args_list
        self.assertIs(customer, calls[1].kwargs["token"])
        self.assertIs(customer, calls[2].args[3])
        self.assertEqual([{"order_line_id": "b", "quantity": 1}], calls[2].args[2]["lines"])
        self.assertEqual({"status": "approved"}, calls[3].args[2])
        self.assertEqual([{"order_line_id": "b", "received_quantity": 1, "accepted_quantity": 1}], calls[5].args[2]["lines"])
        self.assertTrue(calls[7].args[1].endswith("/refund-allocation"))
        self.assertTrue(calls[8].args[1].endswith("/refund"))
        self.assertIs(operator, calls[8].kwargs["token"])

    def test_existing_paid_order_is_read_without_topping_up_or_charging_again(self):
        row = {"id": "existing", "status": "paid", "items": [{"id": "product", "quantity": 2}]}
        with patch.object(seed, "request", return_value=row) as api:
            self.assertEqual(row, seed.checkout("existing", 1, "paid", {}, None, None, {}, []))
        api.assert_called_once_with("GET", seed.API + "/orders/existing", token=None, missing=True)

    def test_stock_cancellation_does_not_count_as_a_declined_payment(self):
        row = {"status": "cancelled", "last_error": "Insufficient stock"}
        with patch.object(seed, "request", return_value=row), self.assertRaisesRegex(RuntimeError, "Insufficient stock"):
            seed.checkout("existing", 1, "declined", {}, None, None, {}, [])

    def test_rma_resumes_after_allocation_and_does_not_repeat_confirmed_refund(self):
        order = {"id": "order", "items": [{"id": "product", "quantity": 3}]}
        allocation = {"cents": 10, "confirmed_at": None}
        detail = {"order_id": "order", "status": "inspected", "refund_allocation": allocation}
        writes = []

        def api(method, url, **kwargs):
            if method == "PUT":
                self.assertTrue(url.endswith("/refund"))
                writes.append(url)
                allocation["confirmed_at"] = "2026-01-01"
                return None
            return detail

        with patch.object(seed, "request", side_effect=api):
            for _ in range(2):
                self.assertEqual("inspected", seed.return_order(order, "partial_refund", None, None))
        self.assertEqual(1, len(writes))

    def test_shipping_replay_uses_the_same_event_and_timestamp(self):
        shipment = {"status": "preparing", "created_at": "2026-01-01 10:00:00.123456"}
        with patch.object(seed, "request", side_effect=[shipment, {}, {}, shipment, {}, {}]) as api:
            for _ in range(2):
                seed.send_delivery("order", None, b"dev-key")
        calls = api.call_args_list
        self.assertEqual(calls[:3], calls[3:])
        self.assertLess(calls[1].args[2]["occurred_at"], calls[2].args[2]["occurred_at"])


if __name__ == "__main__":
    unittest.main()
