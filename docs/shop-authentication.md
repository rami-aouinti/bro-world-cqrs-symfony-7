# Interactive Shop authentication

Login and registration render the real Keycloak forms inside the Shop modal. The browser sends credentials directly to Keycloak; React receives only an OIDC authorization callback, checked against the current state and source frame. The existing keycloak-js adapter performs the PKCE code exchange and holds tokens in memory.

## Existing local realm

Keycloak startup import skips existing realms. After pulling the change, recreate only Keycloak to mount the theme, apply the local realm settings and rebuild the Shop:

```bash
docker compose --env-file .env.microservices -f compose.microservices.yaml up -d --no-deps --force-recreate keycloak
# Confirm Keycloak has started before running the next command:
curl -fsS http://localhost:8081/realms/bro-world/.well-known/openid-configuration >/dev/null
bash scripts/platform-shop-auth-configure.sh
docker compose --env-file .env.microservices -f compose.microservices.yaml up -d --build --no-deps shop
```

The script uses the existing bootstrap admin environment variables inside the Keycloak container. If the administrator password was changed, use the console instead: realm bro-world → Realm settings → Login (User registration ON), Themes (Login theme bro-world), Security defenses → Headers (Content-Security-Policy: `frame-src 'self'; frame-ancestors 'self' http://localhost:5173; object-src 'none';`, clear X-Frame-Options). Do not alter the master realm or use a wildcard frame ancestor.

## Production

These embedding settings target the localhost development realm only. Cross-site iframe cookie restrictions, identity-provider redirects, MFA/passkey permissions and clickjacking policy must be validated before deploying. Keep standard full-page Authorization Code + PKCE available as a fallback. Use HTTPS and a narrowly scoped trusted origin, or prefer top-level redirects. Do not enable Direct Access Grants or expose administrative credentials to React.

## Checks

```bash
cd frontends
npm test
npm run build -- --mode shop
```

In the browser open Login and Register, verify the form appears inside the modal, submit valid and invalid credentials, confirm return to the same Shop route and check authenticated Profile and Orders. Test the fallback and logout, all supported languages, and both themes. No runtime end-to-end check was performed by the authoring environment.
