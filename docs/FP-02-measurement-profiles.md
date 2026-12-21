# FP-02 — Measurement profile foundation and customer experience

**TailorManagement · 17 December 2026 · Product owner review**

## Review in Customers

Open a customer and find **Measurements & Profiles**. The initial view shows their personal measurements, with the existing Record or Update Measurements action. The profile selector appears after an additional profile is created.

- **Add Profile** asks for a name and an optional relationship. The new profile is selected immediately and can be left without measurements.
- Switching profiles opens that individual’s current measurements and paginated revision history. Saving measurements creates a new revision and returns to that individual’s profile.
- **Edit Profile** updates the display name or relationship. **Archive** keeps the person selectable for historical review and disables measurement editing. The personal profile is managed automatically and uses the customer’s name.

Customer viewers can read the portfolio, including archived profiles. Staff with customer update permission can manage additional profiles and save revisions within the same branch boundary. [Customer workspace](../app/Livewire/Customers/Show.php) · [Measurement editor](../app/Livewire/Customers/MeasurementForm.php) · [Customer access rules](../app/Support/Customers/CustomerAccess.php)

## Local database reconciliation

The existing local application uses MySQL 8.4.7 and the `tailor2` database. Before changing the schema, I compared the live column, foreign-key and index definitions with the committed measurement migrations and recorded row counts and SHA-256 fingerprints in primary-key order.

| Area | Before FP-02 | After FP-02 |
| --- | --- | --- |
| Customers and wearer identities | 23 customers | 23 automatically managed personal profiles, one per customer |
| Measurement revisions | Two customer-owned current `Default` revisions with two distinct current profile keys. No other named or unowned revisions. | Both original revision IDs linked to their respective personal profiles. Original columns and current keys matched. |
| Values and garment snapshots | 15 measurement values and 18 garment measurement snapshots. None of the snapshots contained a source revision ID or lineage. | Original values and snapshots matched. The migration left historical wearer attribution unassigned. |
| Booking and commercial history | 0 bookings, 16 orders, 43 order lines, 16 invoices, 43 invoice lines and 13 payments | Counts and original row fingerprints matched. SMS logs and WhatsApp messages also matched. |

The live database already had the unique lineage/revision and current-key indexes and the order measurement provenance FK. `measurement_values` had its unique profile/field index without value-table FKs, as defined in the original schema. The unrelated phone country-code migration was still pending and was left outside FP-02. The new migration ran by explicit path in batch 17. [Original measurement tables](../database/migrations/2026_04_29_000001_create_online_booking_and_appointments_tables.php#L70) · [Revision and provenance foundations](../database/migrations/2026_08_24_000003_create_customer_measurement_revision_foundation.php#L20) · [New migration](../database/migrations/2026_12_17_000001_add_customer_wearer_profiles.php)

## Engineering decisions

- A profile in the UI is a stable `customer_wearers` record. A `measurement_profiles` row remains a revision and may reference that wearer through `customer_wearer_id`. The account supplies the branch, billing details and communication identity. The wearer stores a display name, optional relationship and archive date.
- The migration attaches only the existing owned `Default` lineage identified by the canonical current key. Other named, unowned or ambiguous rows retain their existing IDs and ownership. Every historical order measurement keeps its stored values and source reference. The migration makes no inferences about which legacy garments belong to a different person.
- Personal revisions retain the existing `Default` current key. Additional profiles use the same unique current-key column with a stable wearer-based key. The same field can therefore have a different current value for each individual, even if their display names match. The service preserves both lineage sequencing and existing value snapshots. The current name can change without rewriting the name stored on earlier revisions.
- Revisions lock the customer and selected wearer before applying changes. An editor opened on an older revision is rejected at save time. The archive action uses the same wearer row lock, and archived profiles retain historical access. The existing customer route, record route and direct revision links remain valid for personal measurements. [Revision service](../app/Services/Measurements/CustomerMeasurementProfileService.php) · [Profile models](../app/Models/CustomerWearer.php) · [Personal measurement scope](../app/Models/MeasurementProfile.php#L90)

## Implications for FP-03

- The order editor continues to offer the billing customer’s personal measurements. Both profile selection and submitted source provenance exclude additional wearer revisions in FP-02, even if a wearer is named `Default`. The existing order save-back continues to target the personal portfolio. [Order measurement service](../app/Services/Orders/OrderMeasurementService.php#L48)
- FP-03 can use the existing stable wearer IDs for line assignments. Source selection and validation will need to check the wearer for that line against the order customer and branch. Save-back must group changes by wearer before grouping by field. The account remains responsible for the invoice and existing notification routing. [Save-back proposal](../app/Services/Orders/OrderMeasurementSavebackService.php#L23)
- There is no trustworthy source attribution in the 18 pre-existing local garment snapshots. A source revision, when present elsewhere, records the measurements copied into a line. An explicit wearer assignment is still needed for garment history. Package and quantity operations will need to preserve assigned wearers when FP-03 adds those links.

## Verification

- The scoped migration was applied to the existing local database. All 12 original-column fingerprints matched, covering customers, revisions, measurement values, garment snapshots, bookings, orders, order lines, invoices, invoice lines, payments, SMS logs and WhatsApp messages.
- The local Laravel HTTP kernel rendered the customer portfolio, personal measurement editor and revision view against MySQL. The existing Vite asset build passed. Chrome attachment is blocked by the desktop browser policy, so interactive browser acceptance remains for product owner review.
- A transaction on the same MySQL database exercised two profiles with the same name, separate revision histories, the selected profile URL, archived revision access and rejection of archived editing. The transaction was rolled back and no verification profiles were retained.
- The focused PHPUnit runs passed 35 tests and 381 assertions across the new profile tests, existing customer measurement and migration suites, and existing order measurement suites. They cover automatic personal creation, name-only profiles, individual revision histories, stale editor rejection, rename and archive, branch and account isolation, view-only permissions, order compatibility and repeatable legacy backfill. PHPUnit uses the repository’s guarded in-memory database for regressions. No separate application environment was created. [FP-02 tests](../tests/Feature/Customers/CustomerWearerProfilesTest.php)
- The broader customer directory suite reported one visibility assertion on the unchanged directory view. An accountant without customer creation permission still receives the closed modal’s “New Customer” title in the page HTML. This is outside the new profile controls. [Directory assertion](../tests/Feature/Customers/CustomerCrudTest.php#L212) · [Existing modal](../resources/views/livewire/customers/index.blade.php#L151)

FP-02 stops at the customer profile experience for product owner acceptance.
