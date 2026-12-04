import io
import os
import sys
import unittest
from pathlib import Path
from unittest.mock import patch
from urllib.error import HTTPError
from urllib.parse import parse_qs

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import identity
import seed


class FixtureAdminLoginTest(unittest.TestCase):
    def test_check_auth_uses_configured_master_account_and_only_reads_clients(self):
        requests = []

        def respond(req, timeout):
            requests.append(req)
            if req.full_url.endswith("/.well-known/openid-configuration"):
                return io.BytesIO(b'{"issuer":"http://localhost:8081/realms/bro-world"}')
            if req.full_url.endswith("/token"):
                return io.BytesIO(b'{"access_token":"test-token","expires_in":60}')
            return io.BytesIO(b'[]')

        credentials = {"KEYCLOAK_ADMIN_USERNAME": "local operator", "KEYCLOAK_ADMIN_PASSWORD": "a $&b"}
        with patch.dict(os.environ, credentials), patch("identity.urlopen", side_effect=respond), \
                patch.object(sys, "argv", ["seed.py", "--check-auth"]), \
                patch("seed.local_key", side_effect=AssertionError("unexpected fixture key access")), \
                patch("builtins.print"):
            seed.main()
        discovery, login, lookup = requests
        self.assertEqual("GET", discovery.method)
        self.assertEqual(identity.KC + "/realms/master/protocol/openid-connect/token", login.full_url)
        self.assertEqual("POST", login.method)
        self.assertEqual({"client_id": ["admin-cli"], "grant_type": ["password"],
                          "username": ["local operator"], "password": ["a $&b"]},
                         parse_qs(login.data.decode()))
        self.assertEqual(("GET", identity.MANAGE + "/clients?max=1"), (lookup.method, lookup.full_url))
        self.assertEqual("Bearer test-token", lookup.get_header("Authorization"))

    def test_master_401_offers_recovery_without_printing_credentials(self):
        url = identity.KC + "/realms/master/protocol/openid-connect/token"
        rejected = HTTPError(url, 401, "test-secret", {}, io.BytesIO(b"test-secret"))
        with patch("identity.urlopen", side_effect=rejected), self.assertRaises(RuntimeError) as error:
            identity.request("POST", url, {"password": "test-secret"}, form=True)
        self.assertIn("HTTP 401", str(error.exception))
        self.assertIn("--ask-admin", str(error.exception))
        self.assertNotIn("test-secret", str(error.exception))

    def test_public_demo_requires_exact_https_issuer(self):
        issuer = "https://auth.example.invalid/realms/bro-world"
        with patch.dict(os.environ, {"FIXTURE_PUBLIC_DEMO": "1", "FIXTURE_EXPECTED_ISSUER": issuer,
                                     "KEYCLOAK_ADMIN_PASSWORD": "test"}), patch("identity.request", return_value={"issuer": issuer}):
            self.assertTrue(callable(identity.master_admin_token()))
        with patch.dict(os.environ, {"FIXTURE_PUBLIC_DEMO": "0"}), patch("identity.request", return_value={"issuer": issuer}):
            with self.assertRaises(RuntimeError):
                identity.master_admin_token()
        with patch.dict(os.environ, {"FIXTURE_PUBLIC_DEMO": "1", "FIXTURE_EXPECTED_ISSUER": issuer}), patch("identity.request", return_value={"issuer": "https://other.example.invalid/realms/bro-world"}):
            with self.assertRaises(RuntimeError):
                identity.master_admin_token()
