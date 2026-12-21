# TailorPro UX-01 design foundation

**Product owner review · 17 December 2026**

Open the implemented workspaces in the normal [TailorPro application](http://tailor.test/dashboard). The foundation covers the shell, Dashboard, My Tasks, Order Board, customer list and portfolio, and order creation, management and detail.

## Visual direction

Warm neutral surfaces and Inter for headings, subtitles, figures and body text give the workspace a consistent identity. The Vite build serves the Inter variable font locally. Hairline borders and a compact navigation rail leave more room for orders and measurements. The concept used plum and cream. The implementation uses the existing TailorPro brand assets and the application's configured colors, so the review screenshots reflect the palette saved at `tailor.test`. [Inter font and license](https://fontsource.org/fonts/inter/about)

| Workspace | Desktop · 1366 × 900 | Mobile · 390 × 844 |
| --- | --- | --- |
| Dashboard and shell | [Screenshot](ux-01-screenshots/dashboard-1366.png) | [Screenshot](ux-01-screenshots/dashboard-390.png) |
| My Tasks | [Screenshot](ux-01-screenshots/tasks-1366.png) | [Screenshot](ux-01-screenshots/tasks-390.png) |
| Order Board | [Screenshot](ux-01-screenshots/board-1366.png) | [Screenshot](ux-01-screenshots/board-390.png) |
| Customers | [Screenshot](ux-01-screenshots/customers-1366.png) | [Screenshot](ux-01-screenshots/customers-390.png) |
| Customer portfolio | [Screenshot](ux-01-screenshots/portfolio-1366.png) | [Screenshot](ux-01-screenshots/portfolio-390.png) |
| Order creation | [Screenshot](ux-01-screenshots/order-create-1366.png) | [Screenshot](ux-01-screenshots/order-create-390.png) |
| Orders Management | [Screenshot](ux-01-screenshots/orders-1366.png) | [Screenshot](ux-01-screenshots/orders-390.png) |
| Order detail | [Screenshot](ux-01-screenshots/order-detail-1366.png) | [Screenshot](ux-01-screenshots/order-detail-390.png) |

The screenshots contain existing local application records and are intended for internal review.

## Decisions by workspace

- **Navigation** uses a narrower persistent desktop rail, a compact header, a mobile drawer with a keyboard focus boundary, and a skip link. Global administrators can reach the branch picker with the desktop rail collapsed. The header scrolls with the page, which keeps headings, filters and dialogs clear.
- **Dashboard** places production progress, tasks, upcoming garment deadlines and the calendar ahead of the business ledger and reporting. It uses the existing branch-scoped data, comparison periods and permission gates. The restricted dashboard uses the links available to the current role.
- **My Tasks** keeps search, filters and a compact count strip above the personal queue. Staff assignments follow it. Completion has an accessible action name, while overdue and completed tasks have distinct visual cues.
- **Order Board** keeps New, In Progress and Ready as the existing lanes. Neutral cards lead with the customer and contain the reference, garment context, wearer, due date, priority and payment. The lanes stack on phones with links to each stage. The existing drag and drop actions and order detail remain available.
- **Customers** pairs initials with the full name and contact details, then places the measurement portfolio before customer details and order history. The profile picker, independent revision history and garment history continue to use the saved Family Profiles records.
- **Orders** places billing identity and wearer controls near setup. Garment entries retain their own measurement source and wearer, and the detail view pairs a compact financial summary with the existing invoice and payment history.

## Design system

| Pattern | Implementation |
| --- | --- |
| Brand and contrast | Use the canonical `--tm-sidebar`, `--tm-hero`, `--tm-primary-action` and `--tm-accent` tokens for their assigned roles. Neutral tinted chrome uses `--studio-*` variables from [studio.css](../resources/css/studio.css). Solid action colors use a foreground selected for 4.5:1 contrast, including mid-tone custom colors. |
| Typographic rhythm | Use `.studio-title` for page titles and the Inter sans-serif stack for text. Use tabular figures for aligned amounts. Permit long names to wrap. |
| Page structure | Use `.studio-page-heading` for neutral page introductions and the [order workspace header](../resources/views/components/orders/workspace-header.blade.php) for order context and actions. Use `.studio-panel` for a meaningful region and `x-studio.metrics` with `x-studio.metric` for summary figures. |
| Icons | Use `x-studio.icon` with a selected Hugeicons Stroke Rounded vector. Name icon-only actions and add a tooltip. The view fragments carry the upstream [MIT license](../resources/views/components/studio/icons/LICENSE.md) and come from version 4.5.0 of [Hugeicons Core Free Icons](https://hugeicons.com/free-icons). Each view renders only the icons it uses. |
| Status | Use text labels with status color. `x-studio.status` provides neutral, success, warning and danger treatments. Apply status to the value it describes. Production, payment, priority, due dates, tasks, appointments, stock and delivery states can coexist. |
| Responsive controls | Keep actions keyboard reachable. Give a wide data table a named, focusable scroll region. Let panels and toolbar groups wrap and respect reduced-motion preferences in shell transitions. |

## Verification

- The 18 December typography pass refreshed all 16 screenshots. Chromium confirmed locally served Inter glyphs in the Dashboard title, progress figure, date and supporting text. All eight routes fit at 1920, 1366, 768 and 390 pixels with Inter loaded.
- Chromium signed in to `tailor.test` through the local demo login. The in-app browser was unavailable and Chrome's existing-tab attachment was blocked by the desktop policy. The standalone Chromium session used its own temporary browser profile.
- The eight screenshot routes were checked at 1920, 1366, 768 and 390 pixels. The final pass measured no horizontal page or workspace overflow or clipped controls at those sizes. Wide tables scroll inside their own regions. No JavaScript errors or failed local requests were observed during that pass.
- The board rendered six active orders across three stages, including urgent and overdue work, partial and unpaid states, and values over one million shillings. Search produced a single matching result and an empty state. Mobile navigation opened and closed, desktop navigation collapsed and expanded, and the global administrator's branch picker remained visible with the rail collapsed.
- The order draft exercise selected an existing customer, showed the billing identity and opened and cancelled Add Profile. My Tasks opened and cancelled its Add Task dialog. A restricted tailor reached Dashboard and received HTTP 403 on the order creation route. A dark-mode spot check used reduced-motion preferences.
- The reviewed local branch had no named family profile to select and the local database had no task rows. Populated tasks and mixed-family measurement workflows were exercised through the existing PHPUnit fixtures. The browser exercise did not create tasks, profiles or orders.
- The Vite build and JavaScript money-input checks passed. Task assignment and Family Profiles passed 20 PHP tests with 227 assertions. The final navigation, theme, order-header and dashboard permission recheck passed five tests with 67 assertions.
- The initial 78-test run had 74 passes and four failures. Two assertions referenced previous shell styles and passed after their checks were updated to cover the new theme hooks and active navigation. The other failures still reproduce in the money-input source assertion and the Dashboard role-editor permission disclosure assertion. Both were recorded against baseline `1e36710` in the [FP-04 release runbook](FP-04-family-profiles-release.md).

The visual review compared the concept and browser renders for sidebar density, heading scale, action contrast, board hierarchy and the billing and fitting workflow. The implementation uses the actual order stages, configured palette and permission-gated actions. It stacks the lanes with stage links on mobile, keeps the existing measurement editor, and uses the operational activity that the current branch exposes.

## Remaining rollout after approval

Extend the foundation to invoices, payments, catalog and packages, inventory, procurement, goods receipt, POS, products and garment services, scheduling, public booking, storefront and customer account, expenses, capital and reports, SMS and WhatsApp, staff, branches, administration, settings and authentication. Some screens already receive the shared shell. Their workspace-specific layouts, icon migration, forms, status treatments and responsive validation belong to the next review phase.
