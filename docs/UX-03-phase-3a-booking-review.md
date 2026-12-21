# TailorPro Phase 3A · Fittings and public bookings

18 December 2026 · Local implementation review

| Workspace | Changes |
| --- | --- |
| Availability Settings | Weekly hours and closure inputs stack at narrow widths. Forms have visible field labels, weekly windows have a keyboard-scrollable list, and appointment type edits give save feedback. The preview shows the selected branch, office time zone, and why a slot is unavailable. [Weekly hours](ux-03-phase-3a-evidence/availability-weekly-390.png) · [Slot preview](ux-03-phase-3a-evidence/availability-preview-390.png) |
| Public booking | Guests can return to a previous step and keep their answers. Review shows the service, branch, date and time before submission. If the time becomes unavailable, the wizard refreshes the choices and keeps the other answers. The completion screen shows the saved booking reference and distinguishes a request awaiting review from a confirmed appointment. [Review](ux-03-phase-3a-evidence/booking-review-390.png) · [Slot recovery](ux-03-phase-3a-evidence/booking-recovery-390.png) · [Pending review](ux-03-phase-3a-evidence/booking-submitted-390.png) · [Confirmed](ux-03-phase-3a-evidence/booking-confirmed-390.png) |
| Reception | The queue shows request and appointment states. Staff can open an appointment from its request or Calendar, then return to the originating view with its day and filters. A rescheduled appointment occupies the new slot. [Appointment request](ux-03-phase-3a-evidence/appointment-request-390.png) · [Rescheduled fitting](ux-03-phase-3a-evidence/calendar-rescheduled-390.png) |

## Local acceptance

- In the guest flow, both verification codes passed through the existing verification service using a local SMS stub. Returning from review kept the selected time and notes. Reception then closed 10:00–10:30. The guest returned to the refreshed schedule, selected 10:30–11:00, and received a pending-review reference.
- Reception opened the appointment from the filtered booking queue, approved it, and returned to the same queue filters. Opening the confirmed appointment from Calendar and rescheduling it preserved the original Calendar day and filters on return. The new Calendar day showed the rescheduled time. The other branch received HTTP 404 for the direct appointment link.
- A second guest run used an appointment type configured for immediate confirmation. Both saved records showed Confirmed, and the guest saw the booked date and time. The first run’s appointment history stored Pending Approval, Confirmed and Rescheduled in order.
- All four Availability Settings tabs, the public entry page, booking queue, appointment list, and Calendar passed horizontal overflow checks at 320, 390, 768, 1366 and 1920 CSS px. The browser also saved an appointment type change and verified that the closure appeared in preview for the correct branch and date.

## Regression

The focused wizard, availability, permissions and Calendar run passed 18 tests with 84 assertions, including a new test for capacity at the rescheduled time. The Vite build, money-input checks and whitespace checks passed.

The broader booking and Calendar regression reproduced the same five failures as the pre-change `BookingWorkflowTest` run. Four use the older wizard component and exercise legacy contact or slot validation. The fifth expects the older public heading on the current premium route. The current-route browser workflow and premium wizard suite passed.

Verification used synthetic records and a local SMS stub. Live SMS delivery, staff acceptance and production deployment remain pending.
