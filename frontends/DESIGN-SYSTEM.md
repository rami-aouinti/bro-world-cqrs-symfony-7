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

## Lot 2 — feedback and recovery

Shared Feedback and TableSkeleton primitives provide accessible, reduced-motion-aware states. Admin lazy routes now use table skeletons; both applications reset their error boundary when the route changes and offer a local render retry. A full reload remains available for failed dynamic imports. Sonner observes the actual app theme and document direction (RTL), rather than using only the OS preference. No additional dependencies are required. Storybook includes feedback and loading examples. Verify route recovery, dark mode and RTL through browser tests.

## Lot 3 — native overlays

DialogSurface centralizes native dialog lifecycle, Escape handling, optional backdrop dismissal, and disabled closing. Backdrop dismissal requires a pointer interaction beginning on the backdrop to avoid accidentally dismissing during drag selection. Modal and the existing storefront catalog filter use it; Drawer is available for future cart and quick-view experiences. Logical CSS properties support RTL and animations respect reduced-motion preferences. No additional dependency. Storybook includes interactive overlay previews. Verify focus restoration, keyboard containment, close-disabled behavior, and mobile/RTL layouts in a real browser.

## Lot 4 — keyboard-first interactions

The existing Admin command palette now uses combobox/listbox semantics, active-descendant navigation, wraparound keyboard selection and scrolling to the active result. Shared controlled Tabs supports manual keyboard activation, Home/End and RTL arrow direction. It is available for future feature migrations; URL-based account navigation remains unchanged. Unit tests cover the pure keyboard navigation helpers; Storybook provides interactive tabs. Browser and assistive-technology verification remains required.

## Lot 5 — smart form safety

Shared JSON dirty tracking and beforeunload protection are integrated into CampaignEditor and ConfigurationAdmin. Campaign cancel/Escape and configuration reload confirm unsaved changes; image preparation and saves block campaign closing. Motion provides a lightweight status indicator with reduced-motion support. No browser storage of form data and no automatic server writes. SPA navigation blocking, autosave and schema-driven field validation are separate future work. Unit tests cover dirty-state comparison; browser tests remain required.

## Lot 6 — Smart Storefront

ProductCard has an explicit Quick view action outside the main product link. It mounts the existing product query only on demand, reuses validated product media and the real AddToCart component, and sends bundles/variants to the full product page. Header CartLink now opens the shared Drawer, using the same CommerceProvider state, quantity limits, sync error handling and authenticated quote flow as the full cart. The full cart and checkout remain accessible; guest totals are local estimates. No new service, storage model, or dependency. Verify guest/authenticated carts, mixed currency handling, quantity limits, route changes, mobile/RTL, and keyboard focus in browser tests.

## Lot 7 — mobile purchase and search feedback

Product detail enables a mobile sticky purchase action when the primary purchase controls have scrolled above the viewport. Both controls share quantity, disabled state and the existing cart mutation. Quick View does not mount sticky controls. Motion provides reduced-motion-aware entry and press feedback. Search autocomplete scrolls to the selected result and exposes a retry action on API failure. No dependency or backend change. Verify mobile safe areas, cart restrictions, overlay interaction, search errors and keyboard scrolling in browser tests.

## Lot 8 — gallery and comparison

Product gallery uses shared DialogSurface, explicit zoom controls, touch swipe with vertical-scroll rejection, RTL-aware arrows and keyboard navigation. Comparison highlights known differing values and offers a differences-only filter; missing data is not treated as a difference. Unit tests cover pure helpers. Native scroll-snap carousel is unchanged in this lot; browser verification remains required.

## Lot 9 — Embla and recommendation hydration

Embla Carousel React 8.6.0 powers the shared product carousel, including homepage, co-purchases, similar products and recently viewed detail sections. Native buttons retain side placement; no autoplay. Batch hydration preserves recommendation order and removes invalid/duplicate IDs. Purchase-based and catalog-similar recommendations are distinct sections; missing records are skipped. The npm lock metadata was updated without running npm in this environment; verify npm ci and regenerate lock metadata if needed. Browser drag, focus, RTL and reduced-motion checks remain required.

## Lot 10 — checkout and order progress

Checkout step transitions use Motion and reduced-motion preferences, focus the new step heading, and expose aria-current. Saved address fields are normalized to strings. Order details display a progress timeline derived from existing order statuses only; no fabricated shipping information or live connection. Cancelled, declined and compensating states display an interruption. Confirmation animation and corrected invoice link to /profile?tab=invoices. Unit test covers progress mapping. Browser and payment-flow verification remain required.

## Lot 11 — customer profile

Invoices use an authenticated PDF fetch and transient blob URL for inline browser preview, with download fallback and URL cleanup. Saved addresses and demo cards use responsive cards, shared modal editing and deletion confirmation. Profile and entry forms track unsaved changes; browser unload is guarded, but profile tab SPA navigation remains unblocked. Browser PDF support and CSP must be verified. No new dependencies or backend changes.

## Lot 12 — authenticated status refresh

Order status refreshes every 15 seconds only during an already initiated, nonterminal payment flow, never while a payment mutation is running. Pending invoice PDFs refresh every 20 seconds while the invoice page is visible, excluding active preview/download/email actions. Shared visible refresh hook stops on hidden tabs and aborts in-flight requests on cleanup. Read-only existing authenticated API endpoints are used. Mercure currently publishes private notification topics but does not expose a customer subscription-token endpoint or order-status event stream; this lot does not claim Mercure integration. A later backend contract must authorize exact customer topics and publish order/invoice invalidations. Verify route changes, slow requests, payment recovery and background tabs in browser tests.
