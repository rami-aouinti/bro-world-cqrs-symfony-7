import unittest
from infrastructure_operations import diagnostic,eligible,recovery_status,maintenance_locks
import tempfile
from pathlib import Path
import fcntl

class OperationsTests(unittest.TestCase):
    def test_worker_allowlist(self):
        for service in ("order-worker","billing-order-worker","inventory-outbox","marketing-newsletter-relay"):
            self.assertTrue(eligible(service))
        for service in ("mysql-shared","rabbitmq","order-service","order-worker-migrate","order-worker;whoami","../order-worker"):
            self.assertFalse(eligible(service))
    def test_recovery_status(self):
        self.assertEqual("healthy",recovery_status({"Running":True,"Health":{"Status":"healthy"}}))
        self.assertEqual("running_unverified",recovery_status({"Running":True}))
        self.assertEqual("pending",recovery_status({"Running":True,"Health":{"Status":"starting"}}))
        self.assertEqual("pending",recovery_status({"Running":False}))
    def test_deploy_lock_blocks_maintenance(self):
        with tempfile.TemporaryDirectory() as d:
            state=Path(d)
            with (state/"backend-deploy.lock").open("a") as f:
                fcntl.flock(f,fcntl.LOCK_EX|fcntl.LOCK_NB)
                with self.assertRaises(RuntimeError):
                    with maintenance_locks(state):
                        self.fail("Lock should block")
    def test_health_output_never_exposed(self):
        row=diagnostic({"State":{"ExitCode":0,"Health":{"FailingStreak":2,"Log":[{"Start":"a","End":"b","ExitCode":1,"Output":"secret"}]}}})
        self.assertEqual(2,row["failing_streak"])
        self.assertNotIn("Output",row["health_checks"][0])
        self.assertEqual(1,row["health_checks"][0]["exit_code"])

if __name__=="__main__":
    unittest.main()
