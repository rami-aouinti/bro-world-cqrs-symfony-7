# Campaign Manager

Admin: Enterprise > Campaigns. Create a draft, edit it with version checking, then activate it. Dates are UTC; start inclusive, end exclusive. Active campaigns are filtered by dates and ordered by priority (higher first). Duplicate creates a new draft with dates reset. Uploads use the catalog banner media endpoint. Localized text and mobile images appear on the homepage. Product, category and brand targets are stored as metadata only; target URL determines the actual landing page. No checkout discount is claimed by this feature yet. Existing order coupons remain authoritative. Do not promise automatic discounts until pricing integration is implemented and tested.

Run marketing PHPUnit and frontend build before deployment.
