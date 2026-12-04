"""Local Keycloak identities and authenticated JSON calls for the commerce fixtures."""
import hashlib
import hmac
import json
import os
import secrets
import time
from contextlib import contextmanager
from urllib.error import HTTPError
from urllib.parse import urlencode, urlsplit
from urllib.request import Request, urlopen

KC = "http://keycloak:8080"
REALM = KC + "/realms/bro-world"
MANAGE = KC + "/admin/realms/bro-world"
API = "http://kong:8000/api"
CLIENT = "local-commerce-fixtures"
AUDIENCE = "bro-world-api"
GIVEN_NAMES = ("Amira", "Jonas", "Léa", "Samir", "Nora", "Felix", "Inès", "Youssef", "Maya", "Paul")
FAMILY_NAMES = ("Meyer", "Haddad", "Laurent", "Ben Salem", "Weber", "Moreau", "Fischer", "Mansour", "Dubois", "Keller")


def request(method, url, data=None, token=None, *, form=False, missing=False, signing_key=None):
    headers = {"Accept": "application/json"}
    body = None
    if data is not None:
        headers["Content-Type"] = "application/x-www-form-urlencoded" if form else "application/json"
        body = (urlencode(data) if form else json.dumps(data)).encode()
    if signing_key:
        headers["X-Shipping-Signature"] = hmac.new(signing_key, body, hashlib.sha256).hexdigest()
    for attempt in range(5):
        if token:
            headers["Authorization"] = "Bearer " + token()
        try:
            with urlopen(Request(url, body, headers, method=method), timeout=125) as response:
                raw = response.read()
                return json.loads(raw) if raw else response.headers.get("Location")
        except HTTPError as error:
            if error.code == 404 and missing:
                return None
            if error.code in (400, 401) and url == KC + "/realms/master/protocol/openid-connect/token":
                raise RuntimeError(
                    f"Keycloak rejected the master realm admin login (HTTP {error.code}). "
                    "Run bash scripts/platform-seed-commerce.sh --running-admin --check-auth to test the "
                    "running container's bootstrap credentials, or use --ask-admin for your current admin login."
                ) from None
            if error.code == 429 and attempt < 4:
                delay = error.headers.get("Retry-After", "60")
                time.sleep(min(120, max(1, int(delay) if delay.isdigit() else 60)))
                continue
            # Symfony dev error pages and token responses may contain credentials.
            raise RuntimeError(f"{method} {url.split('?')[0]} returned HTTP {error.code}") from None


def token_source(realm, grant):
    value, expires = "", 0

    def token():
        nonlocal value, expires
        if time.monotonic() >= expires:
            result = request("POST", realm + "/protocol/openid-connect/token", grant, form=True)
            value = result["access_token"]
            expires = time.monotonic() + max(1, result["expires_in"] - 30)
        return value

    return token


def local_key(directory):
    path = directory / "key"
    if not path.exists():
        temporary = directory / "key.tmp"
        temporary.write_bytes(secrets.token_bytes(32))
        temporary.replace(path)
    key = path.read_bytes()
    if len(key) != 32:
        raise RuntimeError("Invalid fixture key in the commerce-fixture-data volume")
    return key


def password(key, identity):
    return hmac.new(key, identity.encode(), hashlib.sha256).hexdigest()


def username(number):
    return f"bw-fixture-{number:05d}"


def customer_name(number):
    family, given = divmod(number - 1, len(GIVEN_NAMES))
    return GIVEN_NAMES[given], FAMILY_NAMES[family % len(FAMILY_NAMES)]


def master_admin_token():
    discovery = request("GET", REALM + "/.well-known/openid-configuration")
    expected = "http://localhost:8081/realms/bro-world"
    if os.environ.get("FIXTURE_PUBLIC_DEMO") == "1":
        expected = os.environ.get("FIXTURE_EXPECTED_ISSUER", "")
        parsed = urlsplit(expected)
        if (parsed.scheme != "https" or not parsed.hostname or parsed.username or parsed.password
                or parsed.path != "/realms/bro-world" or parsed.query or parsed.fragment):
            raise RuntimeError("Public demo fixtures require an explicit HTTPS realm issuer")
    if discovery["issuer"] != expected:
        raise RuntimeError("Commerce fixtures issuer mismatch; refusing to write demo data")
    return token_source(KC + "/realms/master", {
        "client_id": "admin-cli", "grant_type": "password",
        "username": os.environ.get("KEYCLOAK_ADMIN_USERNAME", "admin"),
        "password": os.environ["KEYCLOAK_ADMIN_PASSWORD"],
    })


def check_admin_login():
    request("GET", MANAGE + "/clients?max=1", token=master_admin_token())


@contextmanager
def local_client(key):
    master = master_admin_token()
    clients = MANAGE + "/clients"
    secret = password(key, "client:" + CLIENT)
    matches = request("GET", clients + "?" + urlencode({"clientId": CLIENT}), token=master)
    if matches:
        # A previous interrupted run can be resumed under the same volume lock.
        url = clients + "/" + matches[0]["id"]
        existing = request("GET", url + "/client-secret", token=master)
        if not hmac.compare_digest(existing["value"], secret):
            raise RuntimeError("Fixture client name is already in use with another credential")
    else:
        mapper = {"name": "fixture-api-audience", "protocol": "openid-connect",
                  "protocolMapper": "oidc-audience-mapper",
                  "config": {"included.custom.audience": AUDIENCE, "access.token.claim": "true",
                             "introspection.token.claim": "true"}}
        location = request("POST", clients, {
            "clientId": CLIENT, "secret": secret, "protocol": "openid-connect",
            "publicClient": False, "standardFlowEnabled": False, "fullScopeAllowed": True,
            "directAccessGrantsEnabled": True, "serviceAccountsEnabled": True,
            "protocolMappers": [mapper],
        }, master)
        url = clients + "/" + location.rstrip("/").rsplit("/", 1)[-1]
    try:
        service_user = request("GET", url + "/service-account-user", token=master)
        role = request("GET", MANAGE + "/roles/platform.admin", token=master)
        request("POST", MANAGE + "/users/" + service_user["id"] + "/role-mappings/realm", [role], master)
        credentials = {"client_id": CLIENT, "client_secret": secret}
        operator = token_source(REALM, {**credentials, "grant_type": "client_credentials"})
        yield master, credentials, operator
    finally:
        request("DELETE", url, token=master)


def customer(number, key, master, credentials):
    name = username(number)
    first, last = customer_name(number)
    email = name + "@example.invalid"
    pwd = password(key, "customer:" + name)
    users = MANAGE + "/users"
    existing = request("GET", users + "?" + urlencode({"username": name, "exact": "true"}), token=master)
    if existing:
        if len(existing) != 1 or existing[0]["email"] != email:
            raise RuntimeError(f"Fixture username collision: {name}")
    else:
        request("POST", users, {
            "username": name, "email": email, "emailVerified": True, "enabled": True,
            "firstName": first, "lastName": last,
            "credentials": [{"type": "password", "value": pwd, "temporary": False}],
        }, master)
    token = token_source(REALM, {**credentials, "grant_type": "password", "username": name,
                                 "password": pwd, "scope": "openid email profile"})
    display = f"{first} {last}"
    profile = request("PUT", API + "/users/me", {"display_name": display}, token)
    if profile["email"] != email or profile["display_name"] != display:
        raise RuntimeError(f"Profile verification failed for {name}")
    return token
