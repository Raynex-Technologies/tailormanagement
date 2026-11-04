# Payment corrections

The Payments page supports corrections to manually entered **order payments**.
POS sales and installment-plan payments have separate lifecycles and are outside
this workflow.

## Access

Under **Access Control > Roles > Edit Role > Payments**, assign:

- **View Payments** (`payments.view`) to open the Payments page and read history.
- **Correct Payment Amount** (`payments.correct`) to correct an amount.
- **Void Payment Entry** (`payments.void`) to void a duplicate or wrongly assigned entry.

Correction and void are independent permissions, and each also requires View
Payments. Branch users can act only within their assigned branch. Global users
retain the active branch selection. Existing superadmin access is preserved;
other roles receive no new mutation permissions automatically.

## Behavior

Every correction requires a reason of 5–1000 characters. The original and revised
amounts, actor ID/name, timestamp and revision are stored in append-only application
history. The amount, history and order payment status commit in one transaction.
History begins when this feature is installed; earlier edits cannot be reconstructed.
The original receipt date, receiver, reference and note remain intact. Corrections
do not emit another payment-received SMS/email event.

Amounts must be positive, have at most two decimal places, differ from the current
amount and fit the existing payment column. Corrections cannot exceed the order's
payable total, including storefront grand totals. Order-first row locks and a
checked revision prevent stale forms from overwriting later corrections.

Voiding soft-deletes the payment and records a void history entry. Its amount and
original details remain stored; it no longer contributes to active payment totals,
order balances, invoices or the existing Eloquent-based reports. **Include voided
payment entries** displays voided rows and their history without adding their
amounts back to the summary cards. Voiding is an entry correction, not a refund.
For a payment assigned to the wrong order, void the incorrect entry and record the
verified payment against the correct order using the existing recording workflow.

Payments with a transaction ID, gateway name or gateway reference cannot be
corrected or voided manually, including by superadmins. This feature does not
implement provider refunds or reconciliation. Existing customer messages and
previously downloaded receipts/PDFs are historical artifacts and are not rewritten.
Delivery/fulfillment status and existing delivery notes are not reversed when a
correction reopens a balance.

## Deploying an existing installation

Back up the production database using the normal deployment procedure, deploy the
code and apply these migrations in order:

```sh
php artisan migrate --force --path=database/migrations/2026_11_04_000001_add_order_payment_corrections.php --path=database/migrations/2026_11_04_000002_add_payment_correction_permissions.php
php artisan permission:cache-reset
```

Rebuild frontend assets with the normal `npm run build` deployment step, clear or
rebuild the normal application/view caches and restart long-lived workers as usual.
Both migrations are additive; they do not change existing payment amounts. The
permission migration creates the options and grants them to the existing superadmin
role without resetting any other role or direct-user assignments. Assign access to
other roles through the role editor after deployment.

Do **not** rerun `RolesAndPermissionsSeeder` as a deployment step: it intentionally
resets built-in roles to their default mappings and would discard custom grants.
It has been updated for fresh installations. Rolling back the schema migration
removes correction history, so use a reviewed restore/rollback procedure if needed.

## Verification

```sh
php vendor/bin/phpunit tests/Feature/Payments tests/Feature/Roles/RolePermissionsUiTest.php tests/Feature/Reports/SalesReportDateFilterTest.php tests/Feature/Orders/OrderInvoiceWorkflowTest.php
php tests/Support/payment-correction-mysql.php
```

PHPUnit uses the repository's isolated in-memory SQLite configuration. The MySQL
probe creates and retains a new uniquely named `tmhub_payment_correction_*_testing`
schema and exercises real two-process receipt/correction and correction/void races.
It does not change or reset the configured application database.
