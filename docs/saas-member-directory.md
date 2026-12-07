# Stable membership identifiers

Each membership receives a stable opaque UUID. Existing rows are backfilled during Version20261207100000. New organizations and invitation acceptance assign an identifier in the same transaction as membership creation. Identity-provider issuer and subject remain internal.

The migration adds a required column: old application images cannot create memberships after migration. Keep registration and invitation writes disabled before migration and during any rollback to an older image. Verify all membership insertion paths and run migration on a MySQL test database before production. Existing customer data must be backed up.