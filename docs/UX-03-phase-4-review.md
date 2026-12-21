# TailorPro Phase 4 · Catalog, administration, reports and communications

18 December 2026 · Local implementation review

| Workspace | Implementation |
| --- | --- |
| Internal order catalog | Item previews show quantity behavior, price, garment type, measurements and branch availability. Package previews show default price and component quantity bounds. Garment and measurement previews show active fields, units, required settings and available choices. [Item preview](ux-03-phase-4-evidence/catalog-preview-phone.png) |
| Reports and registers | Capital Audit and Inventory filters fit at phone width. Related results have named, keyboard-focusable scroll areas. Expense references lead to the source expense or order when the viewer has permission. Capital uses the selected accountant, status and period consistently in the transaction totals, results and export. Inventory exports the current stock or movement view and links movements to the ledger with the same item, date and search filters. [Capital Audit](ux-03-phase-4-evidence/capital-audit-phone.png) · [Inventory movement](ux-03-phase-4-evidence/inventory-movement-phone.png) |
| Staff and settings | Staff and branch registers show their effective scope. Phone staff cards show every assigned role, and the Roles page identifies where role permissions apply. Business and order, billing, and appearance and email settings have named groups. Sign-in uses the same labeled fields as recovery, and personal settings reflow for small screens. [Settings](ux-03-phase-4-evidence/settings-phone.png) |
| Communications | Staff conversations identify the recipient and branch. The composer reports sending and retains a draft after errors. SMS history and detail show the recipient, branch and result. The Beem marketing screen keeps the message and recipients available for draft review. WhatsApp configuration and template editing identify their branch. [Staff conversation](ux-03-phase-4-evidence/staff-message-phone.png) |

## Local acceptance

- Chromium exercised 28 TailorPro routes at 390 CSS px. Inventory Movement, Capital Audit and Settings were checked at 320, 390, 768, 1366 and 1920 CSS px. At 320 CSS px both report date filters reset using the keyboard.
- The synthetic fabric fixture exported 96.25 m on hand. Its movement export and on-screen totals showed 9.5 m received and 2.25 m issued. The ledger link carried the same SKU and date filters.
- Capital Audit exported the synthetic allocation and its 12,500 TZS transaction with the workshop note. The regression fixture separately reconciled branch, accountant, status and date scope across visible rows, totals and CSV.
- The catalog preview refreshed after a name edit. The order composition suite saved synthetic garment and package orders, verified measurement and component snapshots, and reopened an order after its package was archived.
- The browser sent an internal staff message, reopened it as sender and recipient, and confirmed a denial from another branch. The composer test simulated a failed send, verified that the draft survived, and retried it successfully. Existing WhatsApp and SMS tests exercised provider and template states with isolated test doubles.
- Sign-in and password recovery rendered in the browser. The authentication and settings suites exercised sign-in, password reset, two-factor challenges, theme persistence and permission-gated navigation. The inventory report also rendered in dark mode with the configured studio theme. [Dark mode](ux-03-phase-4-evidence/inventory-movement-dark-phone.png)

## Regression

- The combined catalog, stock, reports, staff, settings, communications and Storefront release-scope run passed 234 tests with 1,265 assertions. The final focused rerun passed 8 tests with 47 assertions, including draft preservation and cross-branch customer exclusion in the Beem marketing review.
- The Vite build, money-input checks and whitespace checks passed. Package total assertions compare amounts to two decimal places across database drivers. The semantic theme test checks the invoice list's shared workspace header.

## Release review

Storefront is outside this release. Phase 5 covers staff workflows on their normal devices and final release readiness. Production deployment, staff acceptance, physical-device checks and live provider delivery remain open.
