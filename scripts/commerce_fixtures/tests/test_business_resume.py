import unittest
from business import remaining_transitions

class BusinessResumeTest(unittest.TestCase):
    def test_resume_from_initial(self):
        self.assertEqual(["active","paused"], remaining_transitions("marketing", {"data":{"name":"Demo"},"version":1,"status":"draft"}, {"name":"Demo"}, ["active","paused"]))

    def test_resume_partial(self):
        self.assertEqual(["paused"], remaining_transitions("marketing", {"data":{},"version":2,"status":"active"}, {}, ["active","paused"]))

    def test_complete(self):
        self.assertEqual([], remaining_transitions("marketing", {"data":{},"version":3,"status":"paused"}, {}, ["active","paused"]))

    def test_preserve_modified(self):
        for row in ({"data":{"other":1},"version":1,"status":"draft"}, {"data":{},"version":4,"status":"active"}, {"data":{},"version":2,"status":"cancelled"}):
            self.assertEqual([], remaining_transitions("marketing", row, {}, ["active","paused"]))

if __name__ == "__main__":
    unittest.main()
