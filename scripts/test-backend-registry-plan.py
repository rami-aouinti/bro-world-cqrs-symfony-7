import importlib.util
import unittest
from pathlib import Path

path = Path(__file__).with_name("backend-registry-plan.py")
spec = importlib.util.spec_from_file_location("registry_plan", path)
mod = importlib.util.module_from_spec(spec)
spec.loader.exec_module(mod)
SHA = "a"*40

class RegistryPlanTest(unittest.TestCase):
    def setUp(self):
        self.source = (mod.ROOT / "compose.microservices.yaml").read_text()

    def test_inventory(self):
        groups = mod.families(self.source)
        self.assertIn("catalog-service", groups)
        self.assertIn("enterprise-audit-consumer", groups["cart-service"])
        self.assertIn("order-payment-consumer", groups["order-service"])
        self.assertNotIn("shop", groups)

    def test_selective_overlay(self):
        result = mod.plan(self.source, {"catalog-service": SHA})
        row = result["families"][0]
        self.assertEqual(row["migrations"], ["catalog-migrate"])
        self.assertIn("catalog-pricing-observer", row["runtime"])
        self.assertNotIn("catalog-migrate", row["runtime"])
        self.assertNotIn("order-service", result["overlay"]["services"])
        self.assertEqual(set(result["overlay"]["services"]), set(row["runtime"] + row["migrations"]))
        self.assertTrue(all(v["image"] == row["image"] for v in result["overlay"]["services"].values()))

    def test_invalid_input(self):
        for releases in ({"mysql-catalog": SHA}, {"catalog-service": "latest"}):
            with self.assertRaises(ValueError):
                mod.plan(self.source, releases)

if __name__ == "__main__":
    unittest.main()
