import unittest
import json
from infrastructure_traces import parse_observation

class TraceTests(unittest.TestCase):
    def test_allowlist(self):
        row={"message":"BW trace observation","datetime":"2026-12-07T10:00:00+00:00","context":{"correlation_id":"12345678-1234-4234-8234-123456789abc","kind":"http","operation":"GET","duration_ms":12.5,"success":True,"secret":"never expose"}}
        result=parse_observation(json.dumps(row),"order-service")
        self.assertEqual(12.5,result["duration_ms"])
        self.assertNotIn("secret",result)
        row["context"]["duration_ms"]=float("nan")
        self.assertIsNone(parse_observation(json.dumps(row),"order-service"))
    def test_consumer_retry_metadata(self):
        row={"message":"BW trace observation","datetime":"2026-12-07T10:00:00+00:00","context":{"correlation_id":"12345678-1234-4234-8234-123456789abc","kind":"consumer","operation":"Example","duration_ms":2,"success":False,"attempt":2,"retry":True,"correlation_origin":"propagated"}}
        result=parse_observation(json.dumps(row),"order-worker")
        self.assertEqual(2,result["attempt"])
        self.assertTrue(result["retry"])
        row["context"]["attempt"]=-1
        self.assertIsNone(parse_observation(json.dumps(row),"order-worker"))
    def test_ignore_unstructured_logs(self):
        self.assertIsNone(parse_observation("raw log","order-service"))
        self.assertIsNone(parse_observation('{"message":"other"}',"order-service"))

if __name__=="__main__":
    unittest.main()
