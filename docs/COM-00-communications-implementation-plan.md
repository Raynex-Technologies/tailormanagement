# TailorManagement communications implementation plan

Twilio WhatsApp and Beem SMS support the communications work agreed in the [Family Measurement Profiles conversation](https://chatgpt.com/share/6b24bea5-3398-83e9-9a69-419850ef7698). The program starts with delivery reliability, then adds customer actions, an order-aware WhatsApp Business Inbox, in-chat forms, campaigns, and optional catalogue messaging.

**Current state** — The owner directed work to continue with the read-only COM-01 assessment. Findings and the COM-02 handoff are in the [COM-01 assessment](COM-01-communications-assessment.md). The pilot still requires live provider and worker evidence. Family Profiles acceptance and release are tracked in the [FP-04 runbook](FP-04-family-profiles-release.md#verification-and-release-status).

## How work advances

1. At the start of a work session, read this plan, the last phase report, and the current checkout. Select the earliest phase whose entry conditions are satisfied. Resolve drift against current code and evidence before applying an older decision.
2. Implement and verify the selected scope. Make routine choices within the product rules below. Record decisions, dependencies, commands, results, and unresolved findings in the phase report. Work on independent items when an individual capability is blocked.
3. Move to the next eligible phase when the current phase's exit evidence is complete. A capability with an unmet prerequisite stays blocked with its affected scope and next check recorded. Advance independent work only when its own dependencies and exit conditions remain testable. Routine engineering decisions and successful technical checks require no additional owner approval.
4. Pause affected work for an unresolved material change to product scope, payment rules, notification policy, or customer data access. Production deployments, live outbound sends, provider changes with external effects, and campaign activation follow the applicable authorization. Prepare the runbook and continue safe, authorized work while access or approval is pending.
5. Record local completion, pilot verification, and production activation separately. A missing live test blocks a live-readiness claim. The phase can still complete local engineering if its downstream work needs only verified local contracts. If a deployed defect affects recipients, consent, balances, or duplicate delivery, pause the affected branch or feature, reconcile provider and local state, and resume after the affected checks pass.

Use `Queued`, `In progress`, `Blocked`, `Locally verified`, `Pilot verified`, and `Live` in the progress register. Record optional capabilities as `Optional` until selected. Each phase report records its entry evidence, code and schema changes, automated and browser results, provider evidence, open items, authorization boundary, and the next eligible work. Record known failures with their exact reproduction and phase impact. A regression affecting the phase must be resolved for that phase to pass.

## Product rules across phases

- **Recipient and consent.** The billing customer owns order, invoice, payment, and family-order communications. Wearer profiles supply garment and fitting context. Resolve one intended account for each order notification, even for multi-wearer orders. Preserve service and marketing consent independently. Check the applicable channel, recipient, branch and consent when queued work is dispatched. Process opt-outs before pending sends can proceed.
- **Channels and fallback.** Preserve existing notification settings during rollout. The proposed routing choices are WhatsApp only, SMS only, WhatsApp preferred with eligible SMS fallback, and explicitly enabled dual delivery. Treat fallback as a branch and event choice. Require an eligible transactional event, an eligible terminal WhatsApp failure, an eligible SMS recipient, and a durable record that prevents a second fallback for the same event. Unknown delivery, a pending callback, a message left unread, an opt-out, and marketing restrictions cannot trigger automatic fallback. Keep provider acceptance, delivery, read, failure, and delivery unknown distinct in staff logs.
- **Payment reminders.** Reference a specific tailoring order or invoice and use current outstanding amounts from the existing payment source of truth. Recheck balance and order state when sending, suppress paid or cancelled orders, deduplicate reminders, and let staff suspend disputed reminders. Keep promotional copy in Marketing templates. Show a concise acceptable-use notice in WhatsApp settings and the template editor that limits reminders to tailoring transactions and warns against use for lending or debt collection. Treat the frequency and timing of new reminders as a COM-01 decision based on current behavior and business policy. Meta determines template classification and approval. [WhatsApp Business Messaging Policy](https://whatsappbusiness.com/policy/) · [Twilio template approval guidance](https://www.twilio.com/docs/whatsapp/tutorial/message-template-approvals-statuses#guidance-on-template-categorization)
- **Authorization and records.** Enforce permissions and branch boundaries at routes, commands, jobs, and callbacks. Bind each action to its recipient and specific document, appointment or order. Preserve the existing account, billing, and measurement relationships, message history, configured theme, production data, and credentials. Use the current Laravel application, data model, and provider abstraction where they meet the new requirements.
- **Scope.** The Business Inbox is core work. Design-reference management and customer design approvals are deferred. Facebook and Instagram advertising integrations are excluded. Catalogue messaging is optional. Payment links depend on a suitable existing or explicitly authorized gateway and the established settlement workflow.

## Progress register

| Phase | Current status | Entry dependency | Expected evidence |
| --- | --- | --- | --- |
| COM-01 · Communications assessment | Locally verified | Owner directed the read-only assessment to proceed | [Event inventory, provider and consent findings, delivery evidence and COM-02 handoff](COM-01-communications-assessment.md) |
| COM-02 · Templates and reliable delivery | In progress | COM-01 assessment complete for the affected slice | [Implemented delivery controls, verification and remaining work](COM-02-communications-delivery.md) |
| COM-03 · Interactive messages and documents | In progress | Owner directed COM-03 to start using the locally implemented COM-02 contracts | [Customer actions, verification and open pilot items](COM-03-customer-message-actions.md) |
| COM-04 · WhatsApp Business Inbox | Queued | COM-02 delivery and inbound contracts locally verified, with COM-03 dependencies satisfied for any document shortcuts | Staff workflow from inbound message to an authorized reply and linked customer context |
| COM-05 · WhatsApp Flows | Queued | COM-03 action contracts and COM-04 inbound handling locally verified | A fitting reschedule and feedback submission persist and are visible to staff |
| COM-06 · Consent-based campaigns | Queued | COM-02 marketing template, consent and delivery controls locally verified | A scheduled campaign respects audience and opt-out rules and reconciles delivery totals |
| COM-07 · WhatsApp catalogue | Optional | Business elects catalogue use and its sender capabilities are confirmed | An authorized branch publishes or links eligible products and receives an enquiry |

## COM-01 · Communications assessment

Conduct a read-only assessment. Inventory every customer-facing SMS and WhatsApp event, including order creation, progress, due-date changes and reminders, payments, booking verification and confirmations, and appointment events. For each event record the exact trigger, source record, current recipient and phone resolution, consent checks, channel settings, template and language, send timing, retry rules, delivery status and operator view. Flag duplicate sends, missing notifications, historical Meta references, and messages that become stale before dispatch.

Trace the provider path through the deployed configuration where access is available. Inspect branch sender identifiers with secrets masked, associated content and approval states, recent aggregate delivery and errors, queue and callback health, Beem delivery-report availability, and staff visibility. Separate source findings, simulated results, deployed read-only evidence and real message evidence. Record unavailable evidence and its consequence for a pilot. Use synthetic fixtures for replay and never infer live delivery from an API acceptance or an existing approval.

Inventory public document access, invoice/PDF and payment receipt generation, customer-facing quotations, appointment scheduling and customer response paths, collection handover, and feedback storage. Identify which functions are reusable and which require their own enabling work. Inspect enough provider configuration to determine the correct sender ownership and onboarding model for the branches and businesses involved.

**Exit evidence.** Publish `COM-01-communications-assessment.md` with the event matrix, current provider and consent map, source and operational evidence, ranked defects, proposed fallback eligibility and reminder cadence, and the minimum first pilot. Identify which existing workflows and languages are eligible, the first branch and controlled recipient profile, and which open decisions block only their own slice. Close the assessment with an actionable COM-02 scope. Record any missing live evidence for the pilot prerequisite.

## COM-02 · Templates and reliable delivery

Extend the existing branch-scoped template editor and Twilio Content API integration. Support preview, variables and approval samples, appropriate event bindings, language variants where needed, and approved content versions. Show Draft, Pending, Approved and Declined, including rejection details, plus Paused and Disabled. Preserve the provider's raw status and approved category, surface category changes, and keep the current approved version active while a proposed replacement is reviewed. Add branch-scoped import of existing Twilio templates and scheduled approval reconciliation with on-demand refresh. Preserve local drafts and mappings when reconciling. Expand the template definition and validation for the action and media types delivered in COM-03. [Twilio approval statuses](https://www.twilio.com/docs/whatsapp/tutorial/message-template-approvals-statuses) · [Twilio Content API](https://www.twilio.com/docs/content/content-api-resources)

Implement event-level channel preferences, classified terminal failures, duplicate suppression and eligible fallback from the COM-01 findings. Reuse the existing durable send jobs, message logs and webhook processing. Distinguish transient provider failures from terminal or ambiguous results. Reconcile uncertain sends before any resend. Record each event's WhatsApp and SMS attempts in a way staff can trace and monitor. Add the payment reminder guidance and enforce stale-balance, cancellation and consent rules for the approved reminder scope.

**Exit evidence.** Demonstrate version replacement with one approved template active throughout, correct status and rejection reason display, and import with isolation between branches. Exercise signed, repeated and out-of-order callbacks, a callback arriving before local SID persistence, timeout reconciliation, queue replay, rate-limit handling, consent change, and exactly one eligible fallback across retries. Prove ordinary and family orders resolve the same intended billing contact per event. On the authorized pilot, exercise one approved WhatsApp send and reply and one safe Beem test where relevant. Verify provider status against both local logs and the controlled recipient's device.

## COM-03 · Interactive messages and documents

Let administrators select relevant actions when composing a template. Store the approved action configuration with the template version. Use provider-supported button combinations and approval samples. Treat sensitive links as scoped customer access with expiration and revocation where appropriate. Reuse canonical document generation and existing business actions. Keep repeated replies and callbacks from applying the same change twice. [Twilio URL buttons](https://www.twilio.com/docs/content/twilio-call-to-action) · [Twilio quick replies](https://www.twilio.com/docs/content/twilio-quick-reply) · [Twilio media templates](https://www.twilio.com/docs/content/twilio-media)

| Notification | Available customer action | Application result |
| --- | --- | --- |
| Order confirmation or invoice issued | View Invoice | Opens the intended invoice and offers PDF download |
| Balance reminder | View Invoice, Pay Now | Opens the relevant invoice or an eligible gateway checkout. Only the existing trusted settlement path can record payment |
| Payment received | View Receipt or send a receipt PDF | Presents the correct receipt for the payment using the canonical payment record |
| Fitting scheduled or due | Confirm Fitting, Reschedule | Records the response against the appointment. The reschedule path uses standard availability and approval rules and shows the result to staff |
| Order ready | Confirm Collection, Get Directions | Records the customer's collection intent and opens their branch's directions. Staff still confirm physical handover |
| Quote issued | View Quote | Opens the actual customer-facing quote. A verified quotation source is a prerequisite for this action |
| Order completed | Leave Feedback | Stores feedback against the order through a customer page. COM-05 can add an in-chat option |

**Exit evidence.** Check links and buttons from an actual template preview and the normal application paths. Exercise expired and reused links, tampered identifiers, unauthorized recipients, branch boundaries, duplicate replies, stale appointments, and payment or collection status integrity. For a pilot, verify the authorized WhatsApp recipient opens the correct document or action and staff see the expected durable outcome. Leave an unavailable gateway or quotation capability blocked without substituting a different commercial workflow.

## COM-04 · WhatsApp Business Inbox

Create a branch-scoped inbox for inbound and outgoing messages with unread state, staff assignment, resolution, and customer context. Show orders, invoices, balances and upcoming fittings to staff with the underlying permissions. Add replies, approved template selection, received media, and relevant document and appointment shortcuts. Extend the signed Twilio webhook path to persist supported inbound events, media references and structured action payloads. Use the last qualifying inbound message for the registered sender and customer to govern free-form replies. Check the service window again when sending. Keep unknown contacts visible to authorized staff and require a valid account association before exposing customer records. [Twilio WhatsApp service windows](https://www.twilio.com/docs/whatsapp/key-concepts)

**Exit evidence.** Exercise a conversation from inbound alert and assignment through reply and resolution. Cover unknown customers, restricted roles, sender and branch isolation, media access, replay and ordering, and sending inside and outside the customer service window. Verify the staff experience in a browser on desktop and phone. Report observed inbound and outbound latency on the hosting worker before treating the inbox as operational.

## COM-05 · WhatsApp Flows

Start with feedback and fitting rescheduling. Use a simple Twilio Flow for a questionnaire and an endpoint-enabled Meta Flow sent through Twilio for real-time availability. Publish only registered and approved Flow templates. Bind submissions to the customer, branch and source record using the interaction context. Reuse the appointment availability and rescheduling services. Show the current or replacement time and whether the change is confirmed or awaiting staff approval. Consider new fitting and quote-request Flows after the first two work and the receiving workflows are ready. [Twilio simple Flows](https://www.twilio.com/docs/content/flows) · [Endpoint-enabled WhatsApp Flows](https://www.twilio.com/docs/content/whatsapp-flows)

**Exit evidence.** On a controlled device, complete both Flows and confirm the records are visible to staff. Test an expired interaction, repeated submission and a slot taken during submission. The system must apply at most one valid appointment change and surface an unavailable slot without overwriting the appointment. If Flow support is unavailable for a sender, retain an eligible COM-03 customer action and record the affected Flow as blocked.

## COM-06 · Consent-based campaigns

Give authorized admins a campaign draft, approved Marketing template picker, branch-scoped audience selection, preview, schedule, pause and cancellation controls, and delivery reporting. Resolve segments from existing customer and order data. Estimate cost using the applicable provider rates and eligible audience. Record intended recipients and current suppression, deduplicate per campaign and recheck marketing consent immediately before each send. Keep bulk jobs bounded so transactional messages retain worker capacity. Expose counts for queued, sent, delivered, read, failed and suppressed, with replies and opt-outs where attributable. [Twilio marketing delivery limits](https://www.twilio.com/docs/whatsapp/tutorial/message-template-approvals-statuses#guidance-for-marketing-templates)

**Exit evidence.** Prove audience preview and actual dispatch reconcile, including an opt-out between scheduling and send, duplicate jobs, cancellation, restricted templates, cross-branch access, and provider failures. Verify an authorized small pilot and its logs before any wider campaign activation.

## COM-07 · Optional WhatsApp catalogue

Confirm sender and catalogue eligibility, business ownership and published-product permissions before enabling the connection. Use approved retail items and fixed-price services from the existing catalogue. Route custom garment enquiries through the applicable enquiry or quotation workflow. Keep catalogue publishing and synchronisation separate from core notification and inbox delivery.

**Exit evidence.** Demonstrate branch-authorized catalogue configuration, inclusion of eligible products, update or removal of unpublished items, and a customer enquiry traceable to the correct branch. Verify failure recovery without duplicate publication.

## Verification and rollout

| Level | Evidence |
| --- | --- |
| Local | Normal Laravel and Livewire entry points, provider request tests with synthetic data, focused regressions, rendered desktop and phone workflows where applicable, and database and queue tests against production-compatible MySQL for new persistence or concurrency behavior |
| Controlled pilot | Eligible sender and template, exact public HTTPS webhook URL, working worker and scheduler, controlled opted-in recipient, correct delivery or action on the device, and matching staff logs. Use the [Hostinger queue runbook](HOSTINGER-CLOUD-STARTUP.md) for the deployed profile |
| Production | Authorized branch or feature activation with scoped migrations, backup and recovery procedures where applicable, and a recorded pilot result. Check delivery and failure rates, queue lag, retries, duplicates, opt-outs and action outcomes before expanding |

When recovering, pause the affected feature or branch, preserve the message and action history, and reconcile provider IDs and unknown sends before resuming. Prefer a forward fix when valid customer records were created after activation. Keep test results, live evidence, and the decision to widen rollout in the phase report.

## Starting references

- Twilio is bound as the WhatsApp provider in [AppServiceProvider](../app/Providers/AppServiceProvider.php). Branch settings, submission, delivery and known gaps are documented in the [Twilio runbook](TAILOR-TWILIO-WHATSAPP.md).
- [SmsService](../app/Services/Sms/SmsService.php), [Beem retry operations](SMS-RETRY-HOSTING.md), and the [Twilio webhook controller](../app/Http/Controllers/TwilioWhatsappWebhookController.php) are the starting points for delivery and inbound evidence.
- [Public and staff routes](../routes/web.php), the [canonical invoice PDF](../app/Support/CanonicalInvoicePdf.php), the [appointment reschedule action](../app/Actions/Appointments/RescheduleAppointmentAction.php), and the [existing storefront payment service](../app/Services/Storefront/Payments/PaymentTransactionService.php) are implementation candidates to verify in COM-01.
