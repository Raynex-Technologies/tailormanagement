# TailorPro Phase 1 · Customer fitting and production

18 December 2026 · Local implementation review

Phase 1 builds on the [approved foundation](UX-03-phase-0-foundation-review.md) and covers the fitting and production work in the [implementation plan](UX-03-tailorpro-implementation-plan.md). Review was conducted against isolated synthetic data.

| Workspace | Changes to review |
| --- | --- |
| Order entry and detail | Billing customer, branch, production and due date stay visible. Each fitting shows its wearer, recorded values and units, and saved revision when available. The form gives feedback when a revision has no matching fields. The save confirmation explains the destination. Older fittings retain their original values and any missing provenance. |
| Customer portfolio | The selected wearer is available as wrapping text beside the fitting. Revision views link to adjacent saved revisions for that same wearer and measurement lineage. The measurement form retains wearer and billing customer context. |
| Orders Management | Search stays visible, filters have labels, and authorized financial figures use a compact summary. Overdue belongs with the due date, urgency retains its own label, and payment and balance have separate positions. Order detail can return to the filtered list and its page. |
| Order Board | Authorized users can move eligible cards by button, keyboard or drag. The button announces the result and returns focus to the order after it changes lanes. The view-only tailor can open assigned orders. The board follows the same financial visibility policy as order detail. [Desktop](ux-03-phase-1-evidence/board-1366.png) · [Phone](ux-03-phase-1-evidence/board-390.png) |
| Calendar, Dashboard and My Tasks | The phone calendar leads with a day agenda and separate labels for due orders and bookings. The calendar includes active fittings from the existing appointments schedule for authorized staff in the selected branch. A due-order link keeps the current calendar date and filters on the way back. Desktop retains the calendar grid. The Dashboard gives authorized users a direct path to the board. Task rows lead with the task title and make deadline cues and actions available on touch and keyboard. [Phone agenda](ux-03-phase-1-evidence/calendar-390.png) |

## Workflow verification

| Check | Result |
| --- | --- |
| Ordinary order on a phone | 6 interactions and 8.0 seconds in the synthetic browser run. The order reopened with the personal wearer selected through the normal save path. Phase 0 took 6 interactions and 8.1 seconds. |
| Family order on a phone | 24 interactions and 24.7 seconds. This run deliberately applied a revision before adding any matching fields and verified the new recovery message. After adding Waist, the saved coat kept the customer’s 88 cm reading and the trousers kept Riley’s earlier 70 cm reading. The two snapshot sources and original billing customer were confirmed in the stored records. [Saved order](ux-03-phase-1-evidence/family-order-390.png) |
| Board permissions and saved state | An East branch manager moved orders by keyboard and touch. Each order reopened in its new stage with its existing payment and priority. The default tailor could open assigned work with no movement or financial controls, and order creation returned HTTP 403. The West manager could not find or move the East fixture. |
| Calendar navigation | A due order and a confirmed fitting appeared in the phone agenda for the selected date. Order detail returned to that date with booking slots switched off. The desktop grid rendered events. The due-date query includes the full last day of the requested range. |
| Responsive routes | Dashboard, Orders Management, Order Board, My Tasks, Calendar, order entry, customers and the customer portfolio rendered at 320, 390, 768, 1366 and 1920 CSS px without document overflow. The filtered Orders Management search and page-size setting survived a visit to order detail. |
| Personal tasks | On a touch viewport, a synthetic task was created, its edit and delete controls were visible, and completing it moved it to the completed list after reload. [Phone task row](ux-03-phase-1-evidence/tasks-390.png) |
| Theme | The board rendered in dark mode and read the alternate saved primary action and accent colors from the isolated settings. |

Automated timings reflect the local browser and fixture, including request and rendering time. Staff timing, device testing and production acceptance belong to the later pilot.

## Regression results

- The 96-test regression run passed 95 tests. Its one failure identified a guard that prevents a copied fitting from being attributed to another wearer after switching the editor to manual entry. The correction keeps that guard and hides the copied-revision message when the editor clears the selected source. All 35 affected tests passed on the final code, with 376 assertions. [Family Profiles tests](../tests/Feature/Orders/FamilyOrderWearersTest.php) · [Production workspace tests](../tests/Feature/Orders/ProductionWorkspaceTest.php)
- The Vite build, JavaScript money-input checks, PHP lint, and whitespace checks passed. The two unrelated assertions recorded in Phase 0 were outside this regression run. [Phase 0 technical baseline](UX-03-phase-0-foundation-review.md#technical-baseline)
