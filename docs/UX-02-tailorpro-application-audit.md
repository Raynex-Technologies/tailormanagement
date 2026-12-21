# TailorPro application UI/UX audit

18 December 2026 · Product owner review

**Prioritize the fitting-to-handoff workflow.** TailorPro already records who pays, who wears each garment, which measurements were used, what is due, and what has been paid. The next design phase should put those facts at the decision points where staff select measurements, assign work, accept payments, and release garments.

The [page-by-page review](UX-02-tailorpro-page-review.md) maps each user-facing route to a concrete design change and records its verification coverage. This audit builds on the [UX-01 design foundation](UX-01-design-foundation.md) and uses the current [application routes](../routes/web.php) and [account routes](../routes/settings.php).

The [phased implementation plan](UX-03-tailorpro-implementation-plan.md) translates these recommendations into work packages, dependencies, acceptance checks, and a Stitch prototype brief.

## Observed in the local application

| Surface | Evidence at the tested width | Design change |
| --- | --- | --- |
| Availability Settings | At 390 px, the Add Window form extends beyond the right edge. The main area was 113 px wider than its allocated width. [Mobile capture](ux-02-evidence/availability-390.png) | Stack start/end time and date pairs at narrow widths and let each field and parent grid track shrink. Keep labels, pickers and Save fully visible. |
| Storefront Shipping | At 390 px, the Create Shipping Zone panel and fields extend beyond the right edge. The main area exceeded its available width by 105 px. [Mobile capture](ux-02-evidence/shipping-390.png) | Stack the zone form above the zone list at phone widths. Let country, region and postal-pattern inputs wrap within the form. |
| Capital Audit and Inventory reports | The main content extended 12 px and 9 px respectively at 390 px. The filter reset controls and wide tables appeared among the elements extending past their containers. | Wrap the date and filter toolbar. Keep table overflow inside the existing named or newly labeled table region and keep Reset inside the toolbar. |
| Invoice template preview | Its rendered document exceeded the phone viewport by 98 px. | Use a fit-to-width or dedicated zoomable preview with a visible route back to template settings. Verify the canonical A4 output separately. |
| Orders Management navigation | With the local count visible, the expanded desktop label wrapped to two lines at 1366 px and the badge stayed clear of the text. The collapsed rail showed the indicator dot. At 390 px, the drawer label occupied one line and Escape returned focus to the menu toggle. | Keep the separation achieved in the current rail. Verify multi-digit counts, long translated labels, announced urgency and keyboard discovery in the collapsed state. |
| Public shop access | The local guest session reached sign-in from Shop, Products, Cart and Checkout. The storefront middleware can send a disabled storefront through Dashboard. | Give an unavailable shop its own public recovery screen with relevant shop or booking options. Verify enabled and catalog-only states with synthetic configuration before approving the storefront redesign. |

The audit reviewed 128 user-facing routes in source and rendered 99 at both 1366 × 900 and 390 × 844. Seven entry points redirected and 22 were reviewed in source with no browser specimen. Browser checks used standalone Chromium after browser attachment was unavailable. The normal demo sign-in, one local branch context, and a separate guest session supplied the data on screen. The evidence establishes layout and targeted navigation behavior. End-to-end submission, external delivery, physical print, and a full accessibility or role acceptance pass remain outside the verified coverage.

## Decisions for the owner

| Priority | Finding | Proposed decision |
| --- | --- | --- |
| High | The order form already carries billing customer, wearer, garment configuration, and measurement selection. Their relationship matters most on multi-garment and family orders. | Make the billing customer the order-level identity. Show each garment's wearer and saved measurement source beside that garment. Keep the ordinary self-wearer path available without extra steps. Put the full fitting editor behind a clearly labeled action. |
| High | Production, payment, urgency and deadlines can appear on the same order. A quick scan across screens currently depends on each view's layout and badge treatment. | Use a consistent reading order. Lead with work stage and promised date on production queues. Give balance and payment state their own line in customer-facing and financial views. Show urgency as an exception. |
| High | Board cards implement drag and drop and link to detail. The board template exposes lane navigation and paging, with no visible card-level move command in the reviewed source. | Provide a labeled Move to action for the same allowed transitions, with immediate feedback and an announcement. Keep the detail path and the existing drag interaction. [Board card](../resources/views/livewire/orders/partials/board-card.blade.php) |
| High | The POS, invoice, payment-history and delivery surfaces present different moments in the same transaction. Operators need to know whether they are collecting, recording, correcting, or handing over. | Give each document and payment screen one clear next action and a visible permanent reference. State what was recorded, the amount, the payment method, and the resulting balance. Keep refunds, voids and corrections visibly distinct and permission-gated. |
| High | Theme requirements and the UX-01 foundation conflict with legacy UI rules for fixed brand colors and mandatory duotone icons. The legacy icon rule even lists duotone as both required and prohibited. | Approve one component specification based on Studio and the canonical System UI settings. Reconcile the legacy guidance before making more page-level changes. [Project rules](../AGENTS.md) · [Legacy UI rules](../UI_RULES.md) · [Studio CSS](../resources/css/studio.css) |
| Medium | Older screens use layers of metric cards, decorative icons and panel borders. UX-01 already introduces quieter headings and summary strips on the busiest routes. | Extend that density model to queue pages. Use compact figures only where they guide a decision, put the work list near the top, and reserve cards for autonomous objects such as orders on the board, garments in a fitting, and products in the shop. |
| Medium | Settings, catalog setup and operational inboxes expose many sibling screens. Staff move among them for very different reasons. | Group navigation around work staff recognize. Keep production, appointments, materials, money, customer communication, and business setup easy to distinguish. Retain current authorization and make branch scope visible throughout. |

## Design around the work

| User and situation | What they need to see | What they need to do |
| --- | --- | --- |
| Reception takes an ordinary or family order | Billing customer, promised date and order total. Within each garment, wearer, service, fit source, and missing information. | Find a customer by name or phone, add garments, open a fitting only when needed, then save with a clear next step. |
| Fitter records or reuses measurements | Garment type, selected wearer, measured date, revision, units and the values the garment will use. | Compare the last revision, capture the new fit, see field-level errors, and retain history. Show the historical wearer or provenance only when the record establishes it. |
| Tailor picks up today's work | Stage, due date, garment, wearer, production notes and blockers for assigned work. | Find the next job, open its fit context, and advance it using the board action or detail page. Keep task completion distinct from garment completion. |
| Reception books or rearranges a fitting | Branch, service, date, time, appointment state and related order when available. | Move between calendar and appointment details without losing date or filters. Distinguish a booking request from a confirmed appointment. |
| Storekeeper or buyer handles fabric | Item and variant, quantity and unit, branch, request reference, and quantities requested, approved, received or issued. | Process only the relevant lines and see remaining quantities at every handoff. |
| Cashier handles payment and collection | Invoice or order reference, total, amount paid, balance, method and the garment's handoff state. | Record or reconcile the payment under existing rules, access the receipt, and open delivery information when eligible. |
| Customer books or orders from a phone | Branch or delivery details, price, variant availability, selected time or items, and the current confirmation status. | Correct selections without starting over, tell whether a booking or payment succeeded, and recover safely from pending or failed states. |
| Owner supervises a branch | Active branch and date range, exceptions requiring action, then reconciled reporting totals. | Jump from figures to scoped records and find business settings without interrupting daily workflows. |

## Component and placement standards

| Pattern | TailorPro specification |
| --- | --- |
| Shell and navigation | Keep the configured brand, compact desktop rail, mobile drawer and skip link. Put branch context in the persistent chrome and reinforce it beside branch-sensitive transactions and reports. Provide readable, named navigation in expanded, collapsed and mobile states. Test long labels and multi-digit order counts together. |
| Page header | A page title, optional branch or record context, and one primary action in the same horizontal band on desktop. On mobile, wrap the action below the title before compressing its label. Reserve the workspace below for the current task. |
| Lists and tables | Use a single toolbar with named search, common filters, applied filters and Clear. Keep sorting, filters and pagination predictable on return from details. Make the record identity the main link, group secondary actions in a named menu, and right-align amounts and quantities. Use compact labeled rows on phones for queues with few fields. Keep ledger and reconciliation tables as tables with a named horizontal scroll region where necessary. |
| Cards and summaries | Use one slice of data per independently actionable card. Use a compact summary strip for comparable figures and reserve the strongest visual weight for an exception or next action. Reduce nested borders and illustration-like icon containers on utility pages. |
| Actions and menus | Put the dominant verb in the header, beside the relevant record, or at the end of the form it affects. Keep repeat row actions quiet. Use a verb and object for money, fulfillment, and destructive actions. Show a pending state during Livewire requests, retain entries after validation errors, and return focus to the trigger after a dialog closes. |
| Icons | Use Studio stroke icons as the preferred shared staff-app vocabulary. Give frequent and high-consequence actions text labels. Name icon-only utilities with an accessible label and use a tooltip for sighted discovery. Hide decorative vectors from assistive technology. |
| Status and color | Pair semantic color with a text label and use the domain's existing status value. Keep separate slots for production, payment, priority, deadline, and appointment status. Reserve Navigation & Page Hero, Primary Action, Application Accent, semantic, and neutral tokens for their configured roles in light and dark mode. |
| Data-entry forms | Group fields by the decisions staff make. Keep units next to measurement and quantity values, use persistent labels, show inline errors with an error summary for long forms, and keep edits available during recovery. Use dialogs for short decisions and full pages for dense fitting, order, and purchasing edits. |
| Phone and tablet use | Design for one-handed actions at a fitting or counter. Aim for 44 CSS pixel touch controls for frequent actions. Verify 320 CSS pixel reflow, the WCAG minimum target-size rule and its exceptions, visible and unobscured keyboard focus, meaningful announcements, and board operation without dragging. [WCAG 2.2](https://www.w3.org/TR/WCAG22/) |
| Print and shared documents | Match the authoritative order and finance values in the screen, A4/PDF invoice, delivery note and receipt. Give reference, branch, amount, outstanding balance and payment instructions appropriate weight. Test long descriptions, multipage documents, monochrome print and narrow receipt widths. |
| Feedback and recovery | Design first-load, loading, empty, filtered-empty, unavailable, validation and submission states. Guide the user back to a safe next action and distinguish successful submission from external confirmation. |

## Rollout and acceptance

| Wave | Scope | Owner review |
| --- | --- | --- |
| 1 · Fitting and production | Shared header, filter toolbar, actions, statuses and app navigation. Apply them to Orders, Customers and Measurements, My Tasks, Board and Calendar. | Run a simple repeat order, a multi-wearer order with separate measurement revisions, and a tailor's shift on phone and desktop. Confirm which stage and next action each role sees. |
| 2 · Counter and materials | POS, invoices, payments and corrections, installments, delivery, inventory, transfers through existing request flows, procurement, and receiving. | Run synthetic examples of partial payment, receipt reprint, order collection, missing/partial material issue and partial PO receipt. Check quantities, amounts and histories against existing records and rules. |
| 3 · Customer access and business setup | Public bookings, shop and account, catalog setup, storefront management, communications, reporting, staff, business settings and authentication. | Review a guest booking, abandoned or pending checkout, address editing, provider status, a branch report and permission assignment. Review print independently of the browser layout. |

Use the existing Blade, Livewire, Flux and Studio foundation for implementation. Review the core screens at 1920, 1366, 768 and 390 pixels, the component reflow at 320 CSS pixels, keyboard-only and dark mode, and populated, empty and error states. Include long names, large currency amounts, custom themes and representative staff permissions. Measure the same before-and-after tasks for first-attempt completion, number of steps, time and errors. Record field mistakes involving the wrong wearer, branch, deadline or amount as separate outcomes. This audit provides design recommendations and local review evidence. The next design pass should use synthetic orders when testing actions that change business records.

## Google Antigravity design skills

Three Google Labs Stitch skills were downloaded to the TailorPro workspace's `.agents/skills/` directory from commit `10b1e077b1f59054af29a3bce87988741f4784e3`.

| Skill | TailorPro use |
| --- | --- |
| [design-md](../.agents/skills/design-md/SKILL.md) | Document the accepted typography, spacing, theme roles, page anatomy, action hierarchy, and component guidance from a Stitch design project. |
| [enhance-prompt](../.agents/skills/enhance-prompt/SKILL.md) | Turn a workflow brief into a precise design prompt including the jobs, controls, responsive behavior and states to prototype. |
| [manage-design-system](../.agents/skills/manage-design-system/SKILL.md) | Maintain the approved visual system in Stitch when a connected design project is available. |

Antigravity discovers workspace skills in this directory. Live Stitch project operations require a configured Stitch MCP connection. This task downloaded the skills locally. [Google Labs Stitch Skills](https://github.com/google-labs-code/stitch-skills/tree/10b1e077b1f59054af29a3bce87988741f4784e3) · [Antigravity skill locations](https://antigravity.google/docs/skills/) · [Stitch and Antigravity workflow](https://codelabs.developers.google.com/design-to-code-with-antigravity-stitch)
