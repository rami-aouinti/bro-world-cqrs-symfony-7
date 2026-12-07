import importlib.util
import tempfile
import unittest
from pathlib import Path
import datetime as dt
from unittest.mock import patch

def load(name):
    spec=importlib.util.spec_from_file_location(name,Path(__file__).with_name(name+".py"))
    module=importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module

safety=load("deployment-safety")
report=load("production-deployment-report")
G=1024**3

class MonitoringTests(unittest.TestCase):
    def metrics(self):
        return {"memory":{"total":4*G,"used":3*G},"disk":{"total":100*G,"used":30*G},
                "swap":{"total":8*G,"used":4*G},"cpu_count":2,"load_1m":1}
    def test_safety_pass(self):
        self.assertTrue(safety.evaluate(self.metrics())["allowed"])
    def test_each_gate_blocks(self):
        for key,value in [("memory",{"total":4*G,"used":4*G}),("disk",{"total":100*G,"used":98*G}),
                          ("swap",{"total":8*G,"used":8*G}),("load_1m",4)]:
            with self.subTest(key=key):
                m=self.metrics()
                m[key]=value
                self.assertFalse(safety.evaluate(m)["allowed"])
    def test_no_swap(self):
        m=self.metrics()
        m["swap"]={"total":0,"used":0}
        self.assertTrue(safety.evaluate(m)["allowed"])
    def test_missing_expected_runtime(self):
        with tempfile.TemporaryDirectory() as directory,patch.object(report,"STATE",Path(directory)):
            self.assertFalse(report.expected_runtime({"containers":[]})["configured"])
            (Path(directory)/"expected-runtime.json").write_text('{"schema":1,"captured_at":"test","services":["api","worker"]}')
            data={"containers":[{"service":"api","running":True}]}
            self.assertEqual(["worker"],report.expected_runtime(data)["missing"])
    def test_failure_queue_and_missing_worker(self):
        data={"alerts":[],"integrity":{"families":[]},"topology":[],
              "expected_runtime":{"missing":["worker"]},
              "rabbitmq":{"available":True,"queues":[{"name":"audit_failed","messages_ready":11}]}}
        alerts=report.monitoring_alerts(data)
        self.assertEqual({"warning","critical"},{a["severity"] for a in alerts})
    def test_incident_lifecycle(self):
        with tempfile.TemporaryDirectory() as directory,patch.object(report,"STATE",Path(directory)):
            data={"generated_at":"2026-12-07T10:00:00Z","monitoring_alerts":[],
                  "rabbitmq":{"available":True,"queues":[{"name":"orders","messages_ready":100,"consumers":0}]}}
            first=report.incident_history(data)["incidents"][0]
            self.assertIsNone(first["resolved_at"])
            data["rabbitmq"]={"available":False}
            self.assertEqual("unknown",report.incident_history(data)["incidents"][0]["observation"])
            data["rabbitmq"]={"available":True,"queues":[]}
            data["generated_at"]="2026-12-07T10:05:00Z"
            self.assertEqual(data["generated_at"],report.incident_history(data)["incidents"][0]["resolved_at"])
    def test_history_deduplication_and_expiry(self):
        with tempfile.TemporaryDirectory() as directory,patch.object(report,"STATE",Path(directory)):
            now=dt.datetime(2026,12,7,tzinfo=dt.timezone.utc)
            data={"generated_at":now.isoformat(),"resources":None,"rabbitmq":{"available":False}}
            self.assertEqual(1,len(report.metric_history(data)))
            self.assertEqual(1,len(report.metric_history(data)))
            data["generated_at"]=(now+dt.timedelta(days=8)).isoformat()
            rows=report.metric_history(data)
            self.assertEqual(1,len(rows))
            self.assertIsNone(rows[0]["ready"])

if __name__=="__main__":
    unittest.main()
