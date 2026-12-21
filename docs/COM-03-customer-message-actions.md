# COM-03 · Customer message actions

The template builder can attach one approved Twilio URL button to a message. The preview shows the action label and opens a public sample page with no customer data. The scheduled and manual approval workflow continues to govern which version is active. Routing rejects an action that does not match the notification event. [Twilio call-to-action templates](https://www.twilio.com/docs/content/twilio-call-to-action)

| Action | Application behavior |
| --- | --- |
| View Invoice | Opens the invoice for the billed order and serves its canonical PDF inline or as a download. |
| View Receipt | Shows the exact recorded payment and offers a PDF. Voided payments and superseded correction versions invalidate the old link. |
| Pay Now | Opens the existing signed-in customer order page for eligible unpaid orders with the online Pesapal method and portal enabled. The existing gateway and settlement flow handles the payment. The storefront module is disabled in the current release configuration. |
| Manage Fitting | Confirms attendance for the scheduled slot, or checks availability and files a reschedule request. Staff review the request and approve it through the existing appointment service. The old slot stays reserved while the request is pending. |
| Confirm Collection and Get Directions | Records customer collection intent and offers directions from the branch address. Staff retain the actual handover action. |
| Leave Feedback | Stores one rating and optional comment for the completed order. Staff can see the response on the order. |

The action links are bearer links with a seven-day document lifetime and a three-day lifetime for other actions. The application stores a digest for lookup and encrypts the queued token until submission. An authenticated session must belong to the billed customer. An anonymous recipient authenticates by possession of the link. Each request rechecks record identity, branch, current phone, consent and the action’s eligibility. Consent withdrawal or a phone change revokes the customer's links. Authorized staff can revoke links from an order. Postbacks for collection, feedback and fitting responses lock the subject record and preserve an existing response if the recipient retries or opens a second link.

## Release status

The additive migration creates the action link and response records. Apply it with the COM-03 code during an authorized deployment. For Twilio approval, the configured HTTPS origin must serve the public sample. A controlled pilot is needed to confirm approval, delivery and actual device rendering.

The WhatsApp and order workspace regression run passed 89 tests with 552 assertions on guarded SQLite. The final focused run passed five tests with 50 assertions and includes the template preview, Swahili button label, and HTTPS sample route. The runs overlap. Coverage includes signed Twilio callbacks from COM-02, the COM-03 URL payload, invoice and receipt download, expired and revoked access, repeated responses, and staff approval of a fitting change. Provider calls used simulated HTTP.

**Open scope.** View Quote requires a verified customer-facing quotation record. Balance-reminder automation and automatic SMS fallback still depend on COM-02. Receipt PDF access uses the link and download flow. Provider-side interactive-template import and recovery remain limited to the text-only COM-02 workflow. Test evidence is local.
