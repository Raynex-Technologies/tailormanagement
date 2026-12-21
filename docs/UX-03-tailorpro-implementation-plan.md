# TailorPro phased UI/UX implementation plan

Proposed for product owner review · 18 December 2026

**The first milestone is the fitting-to-production workflow.** A receptionist can create an ordinary or family order, a fitter can verify which measurements belong to each garment, and staff with status-change permission can advance an order on a phone. The default tailor role can view assigned work. Use the existing UX-01 shell and components as the baseline. Extend the approved patterns to the counter, stockroom, and public fittings.

The [application audit](UX-02-tailorpro-application-audit.md) sets the priorities. The [page register](UX-02-tailorpro-page-review.md) supplies the individual recommendations, relevant source views, and browser coverage for 128 routes. The [UX-01 foundation](UX-01-design-foundation.md) records the representative work presented for owner review. The [FP-04 release runbook](FP-04-family-profiles-release.md) governs Family Profiles release readiness and the existing owner authorization step.

## Sequence and checkpoints

| Phase | Work package | Dependency | Review evidence |
| --- | --- | --- | --- |
| 0 | Confirm UX-01 and establish reusable patterns | Current branch, UX-01 feedback, and a synthetic baseline | Representative desktop and phone screens, component spec, and before measurements for the first milestone |
| 1 | Customer fitting and production | Approved representative foundation | Ordinary order, family order, measurement history, and keyboard or touch board movement |
| 2A | Counter, billing and handoff | Phase 1 status and order-detail patterns | Partial payment through final balance, receipt, and eligible handoff with matching documents |
| 2B | Fabric, stock and purchasing | Phase 1 lists, actions and status patterns | Order request, partial issue, purchase order, partial receipt, and reconciled stock evidence |
| 3A | Fittings and public bookings | Phase 1 calendar and detail patterns | Guest booking and reception handling across available, full, and pending appointment states |
| 3B | Removed from this release | Product owner decision | Storefront routes, customer sign-up, and staff Storefront navigation are unavailable. |
| 4 | Catalog, administration, reports and communications | Reusable patterns proven in Phases 1–3A | Internal order catalog previews, branch reports, staff permission checks, and communication states |
| 5 | Staff pilot and release readiness | Reviewed phase evidence and remaining defects triaged | Staff walkthrough, route register closeout, and release checklist |

The owner reviews the existing foundation before wider rollout and authorizes production release separately. The reviews below are proposed demonstrations of complete work packages. Plan the team’s effort after Phase 0 confirms the amount of reusable UI and the availability of test data, hardware, and gateway sandboxes.

Keep existing Laravel routes, Livewire actions, authorization, branch isolation, and domain calculations as the implementation boundary. A UX change that depends on a new payment rule, a stock adjustment, a data migration or a change to garment attribution needs a separate decision supported by the affected workflow and data.

## Phase 0 · Confirm the foundation

1. Review the current Dashboard, Orders Management, Order Board, customer portfolio and order form against UX-01. Record the owner’s choices for navigation, information density, and the visual weight of statuses and actions. Include the expanded and collapsed Orders Management indicator and mobile drawer.
2. Reconcile [UI_RULES.md](../UI_RULES.md) with the canonical theme requirements in [AGENTS.md](../AGENTS.md). Specify the shared header, filter toolbar, queue rows, summary strip, cards, status labels, form errors, menus, and dialogs using [Studio CSS](../resources/css/studio.css), [Studio components](../resources/views/components/studio/) and Flux. Use the existing `SystemUiSettings` tokens for navigation, primary actions and accent. Show the patterns with the saved theme and one alternate configuration.
3. Identify dependencies on existing Family Profiles work and record current test failures before edits. Prepare synthetic records for ordinary and family orders, historical measurements, two branches, and representative roles. Record baseline completion, time, steps and errors on the Phase 1 journeys. Include a long name, a large total and multiple urgent orders in the sample.

**Review evidence.** The owner sees the existing foundation and a proposed component reference. The team can identify which shared patterns get reused and can repeat the first milestone’s baseline tasks.

See the [Phase 0 foundation review](UX-03-phase-0-foundation-review.md) for the baseline screens, fixture and findings.

## Phase 1 · Customer fitting and production

1. **Order entry and editing.** Lead with billing customer, branch and promised date. Give each garment a visible wearer, measurement source, units and fit action. Keep the ordinary Self path direct. Return from wearer selection or a fitting editor with the order draft intact. Show a visible save outcome and the next authorized action.
2. **Customer portfolio and fitting.** Keep the selected wearer in view while recording or comparing revisions. Put measured date, units, provenance and fit notes near the values. Use existing saved measurements, revisions and snapshots when presenting history. Use the existing legacy or unknown state for information older records lack.
3. **Daily work.** Apply the same reading order across Orders Management, Order Board, My Tasks, Dashboard and Calendar. Put promised date and work stage together in production queues. Put payment and balance in their own position. Give board cards a labeled **Move to** action wired into the same allowed transitions and authorization as drag and drop. Use a mobile agenda for Calendar and preserve the date and filters when returning from an event.

**Review evidence.** Reception saves an ordinary repeat order with no added mandatory step. A family order contains garments for Self and a named wearer with visibly distinct measurement revisions. Reopening the saved order shows the correct billing customer and each garment’s original fit source. A branch manager moves an eligible order using keyboard and touch and gets confirmation. The default tailor role can open assigned work. Verify that roles without status-change permission cannot move orders and that another branch cannot move the order. The move preserves payment and urgency.

Start regression checks with the existing [order flow](../tests/Feature/Orders/OrderFlowTest.php), [family order wearers](../tests/Feature/Orders/FamilyOrderWearersTest.php), [customer wearer profiles](../tests/Feature/Customers/CustomerWearerProfilesTest.php) and [theme settings](../tests/Feature/Settings/SystemUiSettingsTest.php) tests. Add a focused interaction check for keyboard and touch board movement because the new control changes how staff invoke the transition.

See the [Phase 1 production review](UX-03-phase-1-production-review.md) for the implementation and local acceptance evidence.

## Phase 2A · Counter, billing and handoff

1. **Invoices and payments.** Align list filters, references, amounts, due balances and payment states. Place the primary eligible action near the relevant total. Show the recorded outcome after submission. Keep correction, void, and their histories easy to find for authorized staff. Use existing payment, tax, discount and installment rules.
2. **POS and installments.** Keep barcode/search, cart and the total easy to reach. Show the selected payment method before submission. Preserve scanner focus when appropriate, and make receipt retrieval clear. For installments, put the next due amount and date beside the remaining plan balance.
3. **Delivery and documents.** Show handoff status and eligible actions with recipient, order and branch context. Verify invoice preview on phone, generated PDF, delivery note and receipt. Address the recorded invoice template preview overflow with a fit-to-width or zoomable preview through the existing invoice renderer.

**Review evidence.** An authorized cashier records a partial payment and reopens the order, invoice and payment history to verify the same balance. A duplicate submission or retry follows existing protections and leaves money correct. A receipt can be reprinted, and an eligible final payment and handoff produce the expected records. Verify a multipage A4 invoice, a narrow receipt, and a historical correction with synthetic data.

See the [Phase 2A counter, billing and handoff review](UX-03-phase-2a-counter-review.md) for the implementation and local acceptance evidence.

## Phase 2B · Fabric, stock and purchasing

1. **Inventory.** Use item, variant, SKU, branch and unit consistently across item records, stock, stock movements, sales and their references. Apply the same list and form patterns to categories, units, suppliers and variants.
2. **Order requests and store issue.** Connect the order-side and store-side request views. Keep requested, approved, issued and remaining quantities distinct. Show the order, garment or request reference where the existing record provides it.
3. **Procurement and receiving.** Keep requests, purchase orders and goods receipts linked by reference. Show ordered, already received and pending quantities in matching units. Make line validation and acceptance of a partial receipt clear before and after submission.

**Review evidence.** A storekeeper can trace a partial issue back to its order and see what remains. A buyer opens the PO and records a partial receipt. The goods receipt history and stock movements agree with the exact quantities and branch. Check an unavailable item, wrong branch, and repeated submission against existing inventory behavior.

See the [Phase 2B stock and purchasing review](UX-03-phase-2b-stock-and-purchasing-review.md) for screenshots and local acceptance evidence.

## Phase 3A · Fittings and public bookings

1. Fix the confirmed Availability Settings overflow. Stack time and date fields at narrow widths. Check weekly availability, closures, appointment types and preview. Put branch and time zone next to the affected slot.
2. Align the reception booking queue, appointments and Calendar around request, confirmation and reschedule states. Provide a way back to the same day and filters.
3. Refine the public wizard for touch and small screens. Preserve answers when going back. Show selected branch, service and slot at review and distinguish submitted requests from confirmed appointments.

**Review evidence.** Use synthetic data to exercise guest scheduling, return through a previous step, a slot becoming unavailable, and reception handling. Verify the resulting booking or appointment state in the application. Run existing booking workflow tests and document historical failures against the current baseline. [Booking workflow tests](../tests/Feature/Bookings/BookingWorkflowTest.php)

See the [Phase 3A fittings and public bookings review](UX-03-phase-3a-booking-review.md) for the browser evidence and regression results.

## Phase 3B · Removed from this release

This version excludes the online shop, storefront administration and shipping, cart, checkout, and the storefront customer portal. Guest fitting bookings, staff order entry, inventory, POS, and standard order and payment records remain part of the release. Existing Storefront records are retained.

The release configuration disables Storefront regardless of previous shop settings. It also disables the legacy Storefront payment callback endpoints. Before a production cutover from a live shop, determine whether any outstanding Storefront gateway transactions still rely on those endpoints. Production release remains a separate owner decision.

## Phase 4 · Catalog, administration, reports and communications

| Work area | Implementation | Review |
| --- | --- | --- |
| Order catalog and garment setup | Standardize catalog items, packages, garment types, measurement fields, groups and choices. Preview how configuration appears in a new order. Surface package bounds, required choices and active state beside the affected item. | Open an existing order after a catalog edit and verify historical fit, selections and totals. Check the revised setup in a new synthetic order. |
| Expenses, capital and reports | Align registers, scope, date labels, export filters and drill-through. Fix the Capital Audit and Inventory report filter overflow. Give large tables a named scroll area. | A manager can reproduce report totals from records in the same branch and period. At phone width, reset and date controls stay reachable. |
| Staff, branches and settings | Make effective branch and role scope visible. Organize Business, Orders, System UI, Payment Methods, Tax, email and invoice template settings by task. Bring authentication and personal settings into the approved field, action and feedback patterns. | Check representative role permissions on routes and actions, cross-branch access, custom themes, and sign-in, recovery and two-factor states where available. |
| Communications | Align inbox, conversation, SMS logs, WhatsApp templates and provider configuration. Place recipient, channel, branch and delivery outcome near the relevant action. | Use stubbed delivery and synthetic messages to verify draft, sending, failure, and review states. Verify provider delivery separately in an authorized environment. |

See the [Phase 4 review](UX-03-phase-4-review.md) for screenshots, route coverage and local acceptance evidence.

## Phase 5 · Staff pilot and release readiness

1. Walk through the end-to-end work with reception, tailoring, accounts and store staff on their usual devices. Use a synthetic family order that needs a fitting, material issue, partial payment, production handoff and collection. Review an ordinary order alongside it.
2. Close out the page register. For each route, record its phase, evidence, any remaining issue and decision. Recheck the seven prior redirects and 22 source-only routes in the states appropriate to them, including test accounts, feature flags, or seeded fixtures. Keep rows with unavailable evidence open with a named blocker.
3. Compare the pilot against Phase 0 and confirm fixes for any new workflow regressions. Package before-and-after screenshots, role and branch checks, test results, print samples, a short handover and the release and rollback steps. Follow the existing deployment runbook and any applicable Family Profiles release steps after release authorization. [Deployment runbook](DEPLOYMENT.md) · [FP-04 release](FP-04-family-profiles-release.md)

## How the Antigravity and Stitch skills fit

| Skill | When to use it | Deliverable |
| --- | --- | --- |
| [enhance-prompt](../.agents/skills/enhance-prompt/SKILL.md) | At the start of a work package with a design decision to prototype | Screen brief covering role, goal, source route, priority fields, actions, permissions, desktop and phone states, and how success is observed |
| [design-md](../.agents/skills/design-md/SKILL.md) | After the owner reviews representative designs and whenever an accepted pattern changes | One versioned `DESIGN.md` covering typography, spacing, page anatomy, token roles and component behavior. Map preview colors to configurable application variables. |
| [manage-design-system](../.agents/skills/manage-design-system/SKILL.md) | When a connected Stitch project is available and the design-system update is approved | Apply the accepted design system to prototype screens and record screen or version references in the handoff. Use synthetic fixtures for externally shared designs. |

Use Stitch for representative screens and ambiguous decisions, such as order entry, the phone board, the POS handoff and guest fittings. Use approved patterns directly for straightforward lists and forms. Translate approved designs into the existing Blade, Livewire, Flux and Studio components. The Blade implementation and normal application routes supply the acceptance evidence. Local design briefs and implementation can proceed while Stitch access is being set up. [Google design-to-code codelab](https://codelabs.developers.google.com/design-to-code-with-antigravity-stitch) · [Antigravity skills](https://antigravity.google/docs/skills/)

**Starter brief for the first Stitch prototype**

> Design the TailorPro order entry and order detail for a receptionist and fitter at 1366 px desktop and 390 px phone widths. Use the approved TailorPro navigation, page header and typography. Show the branch, billing customer, promised date and order total in the order summary. For each garment, show wearer, service, measurement source and revision, and an action to open the fitting. Provide an ordinary Self path and a family order with a named wearer. Include one garment with missing fit context and one with a saved revision. Show independent production, payment, deadline and urgency labels on order detail. Include a saving state, validation error, and restored draft after closing the fitting editor. Use synthetic examples and annotate where the Blade implementation reads theme tokens and existing action permissions.

## Verification for every work package

- **Behavior.** Exercise actual routes and server-side action permissions. Reopen records after save and compare wearer, measurement source, status, branch, balances or stock quantities where they apply. Include populated, empty, invalid, pending and denied states.
- **Responsive and accessibility.** Use 1920, 1366, 768 and 390 px for representative pages and check 320 CSS px component reflow. Verify keyboard focus, accessible names, usable touch targets, messages after asynchronous actions, light and dark modes, and supported custom theme colors. Test a board move without dragging and check dialogs for focus restoration. [WCAG 2.2](https://www.w3.org/TR/WCAG22/)
- **Regression.** Run the affected PHPUnit/Livewire tests against the repository's test configuration and build the frontend with `npm.cmd run build` on Windows. Run `npm.cmd run test:money-inputs` when changing money fields. Record before-and-after failures on the same scope and run a broader suite for release readiness. [PHPUnit configuration](../phpunit.xml) · [Frontend scripts](../package.json)
- **Task measures.** Use the same normal and edge cases before and after. Record first-attempt completion, elapsed time, steps, and errors. Require zero observed wrong-wearer, wrong-branch, wrong-amount or incorrect stock outcomes in acceptance scenarios. Compare the ordinary order's mandatory steps with the baseline and document any decision to add one.
- **Handoff.** Record route, role, viewport, fixture, result and issue for each check. Distinguish browser, automated test, physical print or device, and external provider evidence.
