# TailorPro Phase 0 foundation review

18 December 2026 · Owner review

Phase 0 establishes the current product baseline before the [first implementation work package](UX-03-tailorpro-implementation-plan.md#phase-1--customer-fitting-and-production). The [UI rules](../UI_RULES.md) now agree with the repository’s configurable theme requirements. The [component reference](../DESIGN.md) describes the existing Studio patterns and the proposed rules for reusing them.

## Representative screens

| Workspace | Desktop | Phone | Review note |
| --- | --- | --- | --- |
| Dashboard | [1366 px](ux-03-phase-0-evidence/dashboard-1366.png) | [390 px](ux-03-phase-0-evidence/dashboard-390.png) | Production and due work precede the business ledger. Keep operational figures close to the work they describe. |
| Orders Management | [1366 px](ux-03-phase-0-evidence/orders-management-1366.png) | [390 px](ux-03-phase-0-evidence/orders-management-390.png) | The list retains its table format. Keep the customer and reference easy to reach when the table scrolls. |
| Order Board | [1366 px](ux-03-phase-0-evidence/order-board-1366.png) | [390 px](ux-03-phase-0-evidence/order-board-390.png) | Stage links and counts are visible on the phone. The cards still need a named alternative to drag-and-drop status movement. |
| Customer portfolio | [1366 px](ux-03-phase-0-evidence/customer-portfolio-1366.png) | [390 px](ux-03-phase-0-evidence/customer-portfolio-390.png) | The long name wraps in the page title. The selector clips the display name on the phone. Pair the selector with the current wearer’s readable identity near the measurements. |
| Order entry | [1366 px](ux-03-phase-0-evidence/order-entry-1366.png) | [390 px](ux-03-phase-0-evidence/order-entry-390.png) | Customer search appears first. Use the current draft interaction as the reference for the direct Self path. |
| Family order detail | [1366 px](ux-03-phase-0-evidence/order-detail-1366.png) | [390 px](ux-03-phase-0-evidence/order-detail-390.png) | Billing and garment details are available. Use the saved fixture to verify that Phase 1 makes wearer and fit source easier to find. |

Each screen rendered in standalone Chromium at 320, 390, 768, 1366 and 1920 CSS pixels. The page and main workspace measurements showed zero horizontal overflow in the tested states. The [collapsed rail](ux-03-phase-0-evidence/navigation-collapsed-1366.png) showed the urgent-order dot. In the expanded 1366 px rail the two-line label had 49 px between its rightmost text and the 12 badge. The [phone drawer](ux-03-phase-0-evidence/navigation-expanded-390.png) displayed the label and count, and Escape returned focus to its toggle.

The fixture successfully moved between the [first saved palette in light mode](ux-03-phase-0-evidence/theme-baseline-light-1366.png) and an [alternate saved palette in dark mode](ux-03-phase-0-evidence/theme-alternate-dark-1366.png). The shell read distinct values for navigation, primary action and accent in each case. These samples exercise saved configuration through the app’s usual tokens.

## Decisions for owner review

| Decision | Proposed choice | What to compare |
| --- | --- | --- |
| Navigation | Retain the compact rail, mobile drawer and visible branch context. Keep the urgent count within Orders Management, with space for a two-digit count and a clear collapsed indicator. | Find Orders Management in expanded, collapsed, and mobile navigation. Confirm the label, count and active branch are easy to recognize. |
| Operational density | Use lists and compact summaries for Dashboard and Orders Management. Keep cards where each order has a next action, as on Order Board. | Locate an urgent job, its due date and its current stage. Compare the list-first view and the board from the perspective of reception and production. |
| Actions and fitting | Keep the billing customer in the order summary. Give each garment its own wearer and fitting context. Put the next eligible action near the work it affects. | Start a repeat order with one garment, then compare a family order involving Self and a named wearer. |
| Status hierarchy | Put production stage and promised date together. Place payment beside balance and show urgency as a separate exception. | Compare an urgent order with a future date and an overdue unpaid order. Check whether each status answers its own question. |

## Baseline data and how to repeat it

The [fixture launcher](../scripts/ux-phase-zero.php) uses a disposable SQLite database and its own storage, session cookie, application key, mail and queue settings. It starts with two branches and fixture accounts for a global administrator, reception, a tailor, and a manager at the other branch. The fixture includes 12 urgent orders in one branch, a long billing name, a family order for 1,250,000, and both saved revisions and a legacy fitting with unknown wearer provenance.

From the TailorPro project root, initialize the fixture once and start the loopback server. The four synthetic logins are `owner@phase-zero.test`, `reception@phase-zero.test`, `tailor@phase-zero.test`, and `west@phase-zero.test`. Each uses the fixture password `local-ux-baseline`.

```powershell
php scripts/ux-phase-zero.php seed
php -S 127.0.0.1:8776 -t public scripts/ux-phase-zero.php
```

The fixture needs the existing Vite assets. Run `php scripts/ux-phase-zero.php alternate` in a second terminal to store a second sample theme and reload a page. Run the same command with `default` to restore the first sample. The two palettes are sample saved settings for verification.

| Fixture | Use |
| --- | --- |
| Jordan Sample and `UX-REPEAT` | Existing customer with a personal fitting. Create a repeat jacket without choosing a wearer. |
| Amara Sample With A Long Customer Name and `UX-FAMILY` | Two garment wearers, recent and earlier saved measurements, and a large unpaid balance. Riley’s first revision has 70 cm and the current revision has 71 cm. |
| `UX-LEGACY` | Historical values in inches with no recorded wearer. Confirm that the UI presents the saved data without attributing the fitting. |
| `UX-WEST` | A separate branch record. Confirm the West manager sees only the work authorized for West. |

## Workflow baseline

Timings below are one Chromium automation pass from the loaded workspace to the verified result. Each click, selection, or field entry is one interaction. Typing a value counts once regardless of length. Use the same fixtures and counting method for before-and-after comparisons. Staff timing belongs to the pilot.

| Journey | Current result |
| --- | --- |
| Ordinary order at 390 px | 6 interactions in 8.1 seconds. The order saved and reopened. The billing customer’s personal wearer was stored on the garment without a required wearer selection. |
| Family order at 390 px | 23 interactions in 20.5 seconds. The synthetic order saved and reopened with the same billing customer. The saved coat used the customer’s 88 cm revision and the trousers used Riley’s earlier 70 cm revision. Both source revision IDs were present on their respective saved snapshots. |
| Authorized stage change at 1366 px | 1 drag in 2.1 seconds. The East branch manager moved `UX-REPEAT` from New to In Progress. It remained there after reload. The saved order stayed Unpaid and Urgent. |
| Stage change at 390 px | The authorized branch manager’s card had no labeled move control. Phase 1 should add the keyboard and touch action using the existing transition and authorization. |
| Default tailor and branch scope | The tailor received HTTP 403 opening order creation. An attempted drag as the default tailor left the order in New. The West manager’s search did not show the East reference. |

**Permission finding.** The default tailor role has `orders.view` but lacks `orders.change_status`. Its board cards are still draggable in the current UI. Phase 1 should show movement only where the existing policy permits it. The plan now uses an authorized branch manager for the successful move and reserves assigned-work visibility for the default tailor. Any change to who advances work is a separate owner decision. [Role seeder](../database/seeders/RolesAndPermissionsSeeder.php) · [Order policy](../app/Policies/OrderPolicy.php)

**Fitting finding.** The first exercise with custom garment lines saved both wearers but left both fittings empty. Applying a revision fills matching measurement rows. The verified exercise added Waist to each untemplated line before selecting and applying a saved revision. It then applied each fitting to its garment and confirmed **Save Order Only** at review. In Phase 1, show which values the revision copied and tell the fitter when no garment fields match. Preserve the existing ability to save an order before completing a fitting. [Measurement service](../app/Services/Orders/OrderMeasurementService.php)

## Technical baseline

- The focused PHPUnit baseline ran 81 tests and 654 assertions using the repository’s guarded in-memory SQLite configuration. There were 79 passes and two failures. Both match cases recorded by UX-01 before Phase 0. [UX-01 verification](UX-01-design-foundation.md#verification)
- The two failures were the order-form money-input source assertion in [AppUiPolishTest.php](../tests/Feature/AppUiPolishTest.php#L56) and the Dashboard permission disclosure assertion in [DashboardTest.php](../tests/Feature/DashboardTest.php#L60). Review them against their specific contracts in the relevant work packages. The separate JavaScript money-input tests passed.
- Vite built successfully into the fixture’s temporary directory. PHP lint and Pint passed for the fixture launcher.

## Family Profiles dependency

Phase 1 should use the saved order line wearer and measurement snapshot as the source of record for existing garments. Revisions belong to the selected wearer, and the billing customer stays at order level. Ordinary orders use Self through the current flow. For legacy orders, show the original saved values and any missing provenance explicitly. Use the [FP-04 release runbook](FP-04-family-profiles-release.md) for the existing release checks. The Phase 0 fixture proves only the local setup.

The foundation and its proposed navigation, density and action choices are ready for owner review. The decision to extend them into the first implementation work package belongs to that review.
