import unittest
import json
from infrastructure_traces import parse_observation

class OutboxTraceTests(unittest.TestCase):
    def test_event_id_observation(self):
        row={"message":"BW trace observation","datetime":"2026-12-07T10:00:00+00:00","context":{"correlation_id":"12345678-1234-4234-8234-123456789abc","kind":"outbox","operation":"order.integration.publish","duration_ms":3,"success":True}}
        result=parse_observation(json.dumps(row),"order-integration-outbox")
        self.assertEqual("event_id",result["correlation_origin"])
        self.assertEqual("outbox",result["kind"])
if __name__=="__main__":
    unittest.main()
