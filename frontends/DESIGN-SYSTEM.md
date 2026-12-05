# Enterprise frontend design system

## Lot 1 — shared status semantics

Use `StatusBadge` from `shared/ui.jsx` for business statuses rather than defining colors in feature pages. Its presentation-only tone mapping lives in `shared/status-model.js`; it does not change domain state or authorize actions. Unknown statuses are neutral. Labels remain visible so color is not the only signal. Pass an explicit localized label where a domain needs different wording.

The shared stylesheet defines semantic foreground, background and border tokens for light and dark themes. Storybook previews the actual document theme and includes representative commerce statuses.

## Next migration steps

- Inventory existing feature-specific badges and adopt the shared component where semantics match.
- Standardize form fields, validation errors, skeletons and empty/error states.
- Expand Storybook to include tables, dialogs, uploads and responsive/RTL cases.
- Add browser accessibility and visual regression tests before large-scale layout migration.

## Verification

Run `npm test` and `npm run build` inside `frontends/`. Storybook setup remains documented by the existing installation script. Verify light/dark and Arabic RTL in the browser; this change does not claim an accessibility certification.
