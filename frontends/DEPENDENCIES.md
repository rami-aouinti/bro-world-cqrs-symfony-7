# Frontend adoption plan

Baseline: React 19.1.1, Vite 6.4.1, Node 22 in Docker. Existing shared UI and CSS variables are retained. The repository has no npm lockfile at the inspected revision. No external packages have been added to the runtime manifest in this commit.

Run from frontends:
```sh
npm test
node scripts/check-dependencies.mjs
```

The check resolves candidate packages cumulatively in an isolated temporary directory using strict peer dependencies, without running lifecycle scripts or modifying this repository. A successful result is only a dependency-resolution check, not a build or security review. Latest versions are candidates, not approved pins. If resolution fails, select supported versions explicitly; never use --force or --legacy-peer-deps to hide conflicts. Commit a real npm-generated lockfile when introducing packages.

Adopt foundation first, then admin (lazy routes), then shop, then quality tooling. shadcn is a source-component generator, not a runtime UI library; migrate styles selectively without global resets. Keep checkout simulated until backend provider sessions, webhook handling and reconciliation are validated. Never collect raw card data. Charts must label real aggregation scope; calendars require actual date fields; rich HTML must be sanitized both at rendering and server boundaries. Keep API auth and role gates unchanged.

Build checks: npm run build -- --mode shop and npm run build -- --mode admin. Compare output sizes before and after each stage. The first commit uses native request cancellation, reusable payment table/pagination and route splitting without adding runtime dependencies.

## Staged adoption command
Run `node scripts/adopt-dependencies.mjs foundation` to resolve and install candidate packages in a temporary directory with strict peer dependencies. Add `--apply` only after a successful check to copy the exact manifest and genuine npm lockfile into the project. This command does not yet wire third-party components into React. Review npm audit, install lifecycle scripts with npm ci, run npm test and both builds before committing. Repeat for admin, shop and quality. Package versions are resolved by npm at execution time.

## UI showcase and locale foundation
Storybook configuration and stories are provided. Install matching Storybook packages using `sh scripts/storybook-install.sh`, then run `npm exec -- storybook dev -p 6006`. The main application build does not depend on Storybook. The locale switcher translates selected Shop navigation labels; full screen and backend-content translation is outstanding. RTL is enabled at document level and needs visual testing.
