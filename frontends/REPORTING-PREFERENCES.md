# Reporting display preferences

Open Admin → Reporting, run an analytics query and expand the metric settings below the export controls. Select the table columns and chart metric; Reset restores all seven columns and the net revenue chart.

Preferences are validated and saved under `bw.reporting.preferences.v1` in browser local storage. They are browser-local, not synchronized to a user account, and contain no report data. The current and comparison periods share the same display settings. CSV, XLSX and PDF exports retain the original server-side report contract and are not restricted by visible columns.

## Verify

From `frontends/`, run `node --test tests/reporting-preferences.test.js`. Build the Admin using `npm run build -- --mode admin` after installing the locked dependencies. In the browser, hide a column, reload, verify the preference persists, and reset. Confirm that comparison and export remain functional.

This change does not implement drag-and-drop dashboard widgets or server-side account preferences.
