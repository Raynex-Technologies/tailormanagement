# FP-04 — Family Profiles final acceptance and release runbook

**TailorManagement · 17 December 2026 · Product owner acceptance**

## Implementation

Order setup uses **Making garments for** for subsequent garments, **Add Profile** for inline creation, and **For** for each garment’s assignment. The customer’s personal profile is automatic. The selectors use native pickers with bounded widths, and full names wrap in the fitting editor, review, order detail and Order Board. The customer portfolio continues to show independent revision and garment histories. The staff-facing instructions are in the [Family Profiles guide](family-profiles-staff-guide.md).

| Correction | Result |
| --- | --- |
| Assign a profile to a historically unassigned garment | Staff can explicitly confirm and retain an unchanged, unattributed fitting when the saved snapshot has no revision provenance. Order save validates the exact stored snapshot again. The original is retired with its raw values and fitting timestamps intact. The new active copy carries the verified wearer and leaves revision provenance empty. The unchanged values are not proposed for reusable save-back. |
| Reassign from a known person | Staff start a new fitting. The saved fitting stays in **Previous Fittings** with the former person's identity. A profile-based fitting cannot be transferred by selecting manual entry. |
| Correct a profile within a draft | An empty fitting changes immediately. Staff can confirm and keep manual values they took for the selected person. Values previously copied from a saved revision require a new fitting. Cancelling keeps the current draft intact. |

The payment trigger test checks its accessible name and action instead of the obsolete class combination. The inbound WhatsApp test uses a valid, different primary number, so the webhook still proves lookup by the normalized WhatsApp number. Production validation and payment authorization need no exceptions for either test. [Wearer editing](../app/Livewire/Concerns/ManagesOrderWearers.php) · [Attribution validation](../app/Services/Orders/OrderWearerAssignments.php) · [Snapshot handling](../app/Services/Orders/OrderMeasurementService.php)

The existing form accepts profile names up to 255 characters. Real MySQL verification exposed the application's 191-character default. FP-04 widens the profile name, revision name, and garment and measurement snapshot labels to the form limit where needed. [Name capacity migration](../database/migrations/2026_12_17_000003_expand_family_profile_names.php)

## Deployment plan

### Preflight and rehearsal

1. Obtain the owner’s release authorization and agree a maintenance window. Use the existing hosting runbook to locate the deployed application root, verify the configured database, build the frontend bundle from the release checkout and confirm the correct PHP binary. Preserve `.env`, application key, uploaded files, integration credentials and queued work. [Hosting runbook](DEPLOYMENT.md)
2. Take a consistent database backup and verify a restore to an isolated rehearsal database with production-equivalent MySQL/MariaDB configuration. Snapshot the deployed code/assets and record the release and migration history. Restrict access to the backup and audit outputs, which can contain customer and payment records.
3. Run `php artisan migrate:status`. Confirm the existing storefront, booking and WhatsApp schema required by the phone migration, the canonical measurement definitions and revision tables, and the order measurement provenance migration. Verify the actual foreign keys, column types, nullability, current-profile uniqueness and prior partial DDL against committed migrations. Establish a separate plan for any missing historical prerequisite. An entry in the migration ledger alone does not establish schema integrity.
4. Reconcile the rehearsal database using its actual data. Count customers, customer branches, personal profiles, named and unowned revisions, canonical and noncanonical Default lineages, multiple or missing current markers, orphan references, active and deleted snapshots, and source links. Older records may have mixed names or units, stale current keys, and manual snapshots without a profile. FP-02 materializes personal profiles and links only the canonical owned Default lineage. Review unusual mixed names in a single lineage before migration. Existing extra named or unowned rows stay as they are. FP-03 adds nullable garment and snapshot fields without a wearer backfill.
5. Record before and after counts and deterministic fingerprints on **original columns** in primary-key order. Include customers, measurement revisions and values, all active and archived garment snapshots, orders, invoice headers and lines, order payments and corrections, stock and package records, and the communication tables. Reconcile payable, paid and remaining totals by branch as well as representative invoices and payments. For the phone migration, separately verify original phone strings and newly derived values. Record schema/count findings without exporting customer details into the release report.

Useful aggregate checks on the rehearsal or release database when the relevant tables and fields exist:

```sql
SELECT customer_id, lineage_uuid, COUNT(*) AS revisions,
       SUM(is_current = 1) AS current_rows
FROM measurement_profiles
GROUP BY customer_id, lineage_uuid
HAVING current_rows <> 1;

SELECT COUNT(*) AS snapshots,
       COUNT(source_measurement_profile_id) AS source_revision_links,
       COUNT(source_profile_lineage) AS source_lineage_labels,
       SUM(deleted_at IS NOT NULL) AS deleted_snapshots
FROM order_measurements;

SELECT COUNT(*) AS customers_missing_personal_profile
FROM customers c
LEFT JOIN customer_wearers w ON w.customer_id = c.id AND w.is_personal = 1
WHERE w.id IS NULL;

SELECT COUNT(*) AS assignments_outside_the_order_customer
FROM order_lines l
JOIN orders o ON o.id = l.order_id
JOIN customer_wearers w ON w.id = l.customer_wearer_id
WHERE w.customer_id IS NULL OR w.customer_id <> o.customer_id;
```

Review mismatches against the before state. A named profile without a known individual or a legacy garment with no source can be valid historical data. Identity repair requires evidence and owner review.

### Migration order

With writes paused and workers drained, stage the release that includes the migrations. On the verified target, run pending paths in this order after checking the prerequisite history:

```sh
php artisan migrate --force --path=database/migrations/2026_10_03_000002_add_phone_country_codes.php
php artisan migrate --force --path=database/migrations/2026_12_17_000001_add_customer_wearer_profiles.php
php artisan migrate --force --path=database/migrations/2026_12_17_000002_add_order_garment_wearers.php
php artisan migrate --force --path=database/migrations/2026_12_17_000003_expand_family_profile_names.php
php artisan migrate:status --no-ansi
```

1. The phone migration adds derived country and national-number fields and their customer lookup index. Existing writes, including ordinary order creation, use these columns.
2. FP-02 depends on the customer and measurement revision schema. It adds stable profiles and a nullable link from existing measurement revisions.
3. FP-03 depends on `customer_wearers` and the existing order-line and snapshot schema. New writes populate wearer links. Existing attribution remains unknown until explicitly verified.
4. FP-04 depends on both family-profile migrations. It makes the validated 255-character name limit available on narrower MySQL columns without changing row values. The recovery path keeps the wider columns.

Skip a completed path after confirming its real schema. Evaluate partial MySQL DDL against the backup and migration record before retrying. Rebuild caches according to the hosting runbook, release the version-matched assets, and restart or reload the configured application and worker processes. Keep outbound queues paused until the target branch, configured contacts, and reconciliation are verified. [Phone prerequisite](../database/migrations/2026_10_03_000002_add_phone_country_codes.php) · [FP-02 schema](../database/migrations/2026_12_17_000001_add_customer_wearer_profiles.php) · [FP-03 schema](../database/migrations/2026_12_17_000002_add_order_garment_wearers.php)

### Production verification checklist

- Confirm the four migration paths, complete same-snapshot reconciliation, and check that the released CSS/JS loads with no failed requests.
- With an approved verification account and contact, register an ordinary customer, create a personal order, add two profiles, and create a mixed order with one newly added profile. Test the selectors and long names at a desktop and phone width.
- Apply a prior revision to one garment, record another fitting manually, and save selected profile revisions. Confirm independent garment and revision history. On a rehearsal record, verify legacy attribution, reassignment, an archived profile, and rejected cross-branch assignments.
- Verify a package quantity edit and associated stock movements against a controlled test item. Check invoice headers, printed lines, one billing customer, deposits, partial payments, settlement, and payment history. Keep financial adjustments to agreed test records.
- Check SMS and WhatsApp recipient and consent routing with controlled test contacts. Confirm queue health, provider responses, and an ordinary customer’s historical order visibility before restoring normal processing.

### Recover without losing newly recorded work

On a failed reconciliation or unsafe behavior, pause affected writes and queue processing. Capture a fresh copy of the affected database and migration state before remediation. Prefer a forward fix or an application rollback to a version that understands and preserves family-profile data. Do not downgrade to a version that overwrites wearer-linked fittings or roll back the additive migrations after staff have created profiles, assignments, or retired fitting snapshots. If a database restore is necessary, rehearse it in isolation and reconcile valid writes made after the backup, including revisions, wearer links, inventory, invoices and payments, before replacing anything. Resume queues only after checking for previously sent messages and duplicate processing risks.

## Verification and release status

### Local application and data

- The normal Laravel/Livewire entry points against local MySQL 8.4.7 exercised customer registration, an ordinary order, creating a partner profile, two revisions and an order using the older revision. The same run used a 25-profile selector and a mixed order with a profile added inline.
- The 255-character name persisted through the profile, reusable revision and new order measurement's saved source label. Order detail displayed that name, while the printable invoice used the billing identity. A deposit, subsequent payment and settlement produced the expected balances.
- The run also verified the exact copy and original history on confirmed legacy attribution, a new fitting after known reassignment, and garment and revision access after archiving. It used one rollback transaction and disabled delivery. Before and after fingerprints matched on all original rows across 24 tables after the column widening and rollback.
- Vite built the release assets and the JavaScript money input checks passed. Chrome attachment was blocked by the desktop browser policy. The Laravel HTML checks covered the named controls, long values and profile count. Interactive desktop and mobile verification remains an acceptance item.

### Automated regressions

| Run | Result |
| --- | --- |
| Full PHPUnit inventory, 103 files in eight guarded shards | 683 tests, 3,667 assertions. 669 passed, 14 failed at existing assertions, zero errors or skips. |
| Focused order, family fitting, compact payment and WhatsApp verification | 59 tests and 403 assertions passed. Both requested regression corrections passed. |
| Final family, order measurement compatibility and migration hotfix recheck | 22 tests and 276 assertions passed. |
| JavaScript money input checks, Vite build and Pint on changed PHP logic | Passed. |

The failing cases were rerun in an isolated test checkout of tracked baseline `1e36710`. All 14 reproduced at the same assertions. They are tracked separately from Family Profiles:

| Area | Baseline failures |
| --- | --- |
| Public booking and appointments | Five booking wizard and appointment workflow assertions. [Booking tests](../tests/Feature/Bookings/BookingWorkflowTest.php) |
| Order due-date notices | Two due-date assertions. [Due-date tests](../tests/Feature/Orders/OrderDueDateChangeTest.php) |
| Package display | Two order and invoice presentation totals assertions. [Package tests](../tests/Feature/OrderCatalog/OrderPackagePresentationTest.php) |
| Reports and dashboard | One order report live-binding assertion and one dashboard permission disclosure assertion. [Order reports](../tests/Feature/Reports/OrdersReportDateFilterTest.php) · [Dashboard](../tests/Feature/DashboardTest.php) |
| Existing UI contracts | One theme token assertion and one order form money-input source assertion. [Theme settings](../tests/Feature/Settings/SystemUiSettingsTest.php) · [UI polish](../tests/Feature/AppUiPolishTest.php) |
| Default route example | One expected success status from the root route. [Example test](../tests/Feature/ExampleTest.php) |

The production checklist is for the authorized release and remains pending.
