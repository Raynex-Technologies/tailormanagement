# TailorPro Phase 2B · Fabric, stock and purchasing

18 December 2026 · Local implementation review

| Workspace | Changes to review |
| --- | --- |
| Inventory catalog, stock and sales | The catalog and stock overview can find an item by its exact variant SKU. Staff can open stock by variation from the product row. Variants show their SKU, branch and unit, while stock and sales display decimal quantities with the applicable unit. Labels, filters and keyboard-accessible tables follow the shared inventory pattern. [Variant stock](ux-03-phase-2b-evidence/variant-stock-1366.png) |
| Order materials and store requests | Each request keeps its own reference and variant lines. The order’s materials panel and the store request link to one another. Both show requested, approved, issued and remaining quantities. The issue form limits its suggested quantities to available stock and identifies lines that cannot be issued. [Order materials](ux-03-phase-2b-evidence/order-materials-390.png) · [Store request](ux-03-phase-2b-evidence/store-request-390.png) · [Issue form](ux-03-phase-2b-evidence/partial-issue-390.png) |
| Purchase requests, purchase orders and receiving | Purchase requests and purchase orders keep their source references. The PO and receiving form show ordered, received and pending quantities for each item. The receiving inbox counts lines so metres and pieces stay distinct. The form identifies a partial receipt before submission, and the saved receipt lists its exact items and links to their stock movements. [Receiving inbox](ux-03-phase-2b-evidence/receiving-inbox-390.png) · [Partial receipt form](ux-03-phase-2b-evidence/partial-receipt-390.png) · [Purchase order](ux-03-phase-2b-evidence/purchase-order-390.png) |
| Stock movements | Each movement shows its quantity, exact stock-unit SKU when recorded, branch, and source reference. A receipt link opens the matching ledger entries, which link back to the receipt on the PO. The summary counts movements, and the ledger shows the quantities by line. [Receiving ledger](ux-03-phase-2b-evidence/receipt-ledger-1366.png) |

## Local acceptance

| Check | Result |
| --- | --- |
| Partial issue | The storekeeper issued 4.25 m of Indigo twill from 6.5 m approved and 7.5 m requested. Both the store request and the order showed 2.25 m remaining. A separate Stone request retained its own quantities. The unavailable thread line stayed open with zero issued. |
| Partial supplier receipt | Reception followed a purchase request to its PO and received 2.75 m against an 8 m line, leaving 5.25 m pending. A second line for five spools remained untouched. A double-click produced one goods receipt. The stored receipt and movement both recorded 2.75 m for the Indigo stock unit in Studio East. |
| Stock reconciliation | After the issue and receipt, Indigo moved from 10 m to 8.5 m. Stone stayed at 2 m and thread stayed at zero. Searching the stock overview by Indigo’s exact SKU opened the correct product’s variation stock page. |
| Branch access | The West branch manager could not open the East stock request, purchase order or receiving form. Searching the West ledger by the East receipt reference returned no movement for that SKU. |
| Responsive layout and theme | Eighteen inventory, order request and procurement routes stayed within the viewport at 320, 390, 768, 1366 and 1920 CSS px. The receiving page used the alternate saved Studio palette in dark mode. [Dark mode](ux-03-phase-2b-evidence/receiving-theme-dark-390.png) |
| Request constraints | A focused regression confirms that a second variant of the same product on one stock request produces a clear validation message. Staff use a second request for that variant under the existing record constraint. |

The inventory, procurement, order and POS regression run passed 131 tests with 678 assertions. The subsequent procurement run passed 20 tests with 93 assertions, including transaction retry, invalid identity, and the same-product request validation. The production asset build, money-input checks and whitespace checks passed.

Verification used synthetic records through the app and a read-back of the isolated database. Historical lines use the linked item’s current unit when available. The interface leaves the unit blank when the source no longer supplies one. Production deployment and staff acceptance remain pending.
