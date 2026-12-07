import unittest
from infrastructure_operations import diagnostic,eligible

class OperationsTests(unittest.TestCase):
    def test_worker_allowlist(self):
        for service in ("order-worker","billing-order-worker","inventory-outbox","marketing-newsletter-relay"):
            self.assertTrue(eligible(service))
        for service in ("mysql-shared","rabbitmq","order-service","order-worker-migrate","order-worker;whoami","../order-worker"):
            self.assertFalse(eligible(service))
    def test_health_output_never_exposed(self):
        row=diagnostic({"State":{"ExitCode":0,"Health":{"FailingStreak":2,"Log":[{"Start":"a","End":"b","ExitCode":1,"Output":"secret"}]}}})
        self.assertEqual(2,row["failing_streak"])
        self.assertNotIn("Output",row["health_checks"][0])
        self.assertEqual(1,row["health_checks"][0]["exit_code"])

if __name__=="__main__":
    unittest.main()
