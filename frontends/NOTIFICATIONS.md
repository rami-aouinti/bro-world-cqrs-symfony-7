# Notification delivery history

Open `/admin/notifications` with the existing platform.admin account. The page uses authenticated GET `/api/notifications?page=N`, with 50 jobs per page, scoped by the caller's actor hash. It shows job ID, channel, transport status, attempts and UTC timestamps localized for display. Refresh manually to retrieve current status. No recipient or payload is exposed. Sent means transport acceptance, not receipt.

## Local verification

Start the notification service and database using `bash scripts/platform-notification-up.sh` from the repository root. Rebuild admin, then open the route with an administrator. Verify empty history, pagination, service failure and translations EN/FR/DE/AR. Run `node --test tests/notification-jobs.test.js` from `frontends/`.

## Remaining customer notification work

A recipient-scoped inbox projection, read/unread commands, preference storage, authorization tests and a short-lived authenticated Mercure subscription issuer are required before enabling a customer Notification Center. Do not expose signing keys or grant admin roles to customers. The existing sender-owned job history cannot serve as a customer inbox. This page does not send notifications or retry failed jobs.
