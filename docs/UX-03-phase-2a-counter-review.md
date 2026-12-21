# TailorPro Phase 2A · Counter, billing and handoff

18 December 2026 · Local implementation review

| Workspace | Changes to review |
| --- | --- |
| Invoices | Search stays visible. Staff can open date and row-count filters as needed. The invoice shows the eligible **Record Payment** action beside the balance and confirms the saved payment. **Payment History** opens the register with the order reference filled in. [Invoice list](ux-03-phase-2a-evidence/invoices-1366.png) · [Phone payment form](ux-03-phase-2a-evidence/invoice-payment-390.png) |
| Payments | Search accepts order numbers and payment references. An order-number match shows the current order total, paid amount, balance and state when the user has the corresponding permissions. The register still has date, branch and void filters. Corrected and voided entries use the existing audit trail. [Register](ux-03-phase-2a-evidence/payments-1366.png) · [Correction history](ux-03-phase-2a-evidence/payment-audit-390.png) |
| Point of Sale | The phone layout keeps shortcuts to item search, cart and checkout in view. The total sits beside completion and the selected payment method is visible. The latest receipt can reopen from the completion dialog and authorized staff can find older receipts through Sales & Receipts. [Checkout](ux-03-phase-2a-evidence/pos-checkout-390.png) · [Receipt](ux-03-phase-2a-evidence/receipt-390.png) |
| Installments | The remaining balance sits beside the next outstanding schedule amount and date. An eligible plan places **Record Payment** there too. The balance comes first at phone widths. [Phone plan](ux-03-phase-2a-evidence/installments-390.png) |
| Handoff and documents | Delivery notes show the handoff, recipient, branch and order, with a direct print action. Printed notes use the configured business name and show the branch. Narrow invoice previews fit within the phone viewport while retaining the existing template renderer. [Delivery note](ux-03-phase-2a-evidence/handoff-390.png) · [Template preview](ux-03-phase-2a-evidence/template-preview-dialog-390.png) |

## Local acceptance

| Check | Result |
| --- | --- |
| Partial payment and double-click | An East branch manager recorded Tsh 50,000 against an order for Tsh 88,000. Double-clicking Record Payment produced one payment entry. The reopened order, invoice and payment register each showed Tsh 38,000 due. The West branch manager could access neither the East invoice nor its payment details. |
| Correction and final payment | A fixture user with delegated correction permission changed the entry from Tsh 50,000 to Tsh 48,000. The audit displayed both amounts and the reason. The register showed Tsh 40,000 due. The final Tsh 40,000 payment brought the balance to zero. The two stored active payment amounts summed to Tsh 88,000. |
| Handoff | Before the final payment, the order had no eligible delivery-note action. After payment, staff created one note and reopened it with the saved recipient and branch. The print route produced a one-page A4 document. |
| POS and receipt | The exact SKU added one Tsh 2,500 item and returned focus to search. Completing the Mobile Money sale stored the selected method and reduced stock from 10 to 9. New Sale returned focus to item search. The saved receipt reopened and its 80 mm print sample kept the amount, payment method and receipt QR together. |
| Installment schedule | The fixture showed Tsh 80,000 remaining and Tsh 20,000 due on the next schedule date after an initial partial payment. The lower-width layout placed the balance and due amount above the other metrics. |
| Invoice preview and PDF | All six active standalone template previews fit at 390 CSS px. The Settings preview dialog fit the rendered page inside its preview frame, and a saved invoice print preview fit at the same width. The downloaded 88-line invoice produced four A4 pages with repeated table headers and a final total. |
| Responsive layouts | Invoice list, invoice detail, payment register, POS, plan detail, delivery note and receipt rendered without page-wide horizontal overflow at 320, 390, 768, 1366 and 1920 CSS px. Wide register tables remain scrollable inside named, keyboard-focusable regions. |

The browser checks used isolated synthetic records. The invoice, payment, POS, installment and order regression run passed 120 tests with 682 assertions. A focused run passed 64 tests with 333 assertions, including the new invoice payment confirmation regression. The later print and counter regression run passed 28 tests with 202 assertions. The production asset build, money-input checks and whitespace checks passed.

Physical scanners, thermal printers and staff acceptance were outside the local checks. The changes are available in the working copy for review.
