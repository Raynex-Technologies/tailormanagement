# TailorPro UI rules

Use these rules for new and revised TailorPro screens. [Project rules](AGENTS.md) govern configurable theme settings and implementation priorities. [DESIGN.md](DESIGN.md) shows which Studio and Flux patterns to use.

## Theme and typography

- Read colors from System UI Settings. Use the Navigation & Page Hero family for branded structural surfaces, Primary Action for the main action, and Application Accent for selection, navigation, breadcrumbs and focus. Use Studio neutral tokens for work surfaces, borders and text.
- Keep status colors semantic. Use the domain's status and label methods and its existing color mapping where the component supports it. Use named tones for Studio status badges. Keep order stage, payment, priority and deadline readable as separate labeled values.
- Use the application Inter stack and tabular numerals for amounts, counts and quantities that need to align. Right-align comparable numeric columns and show the relevant currency or unit.
- Verify light and dark mode with alternate configured colors. Use neutral surfaces and appropriate foreground tokens for legible controls and visual hierarchy.

## Surfaces and controls

- Use a shared page heading with a clear task name, branch or record context where it matters, and one primary action. Group related actions beside the record or form they affect.
- Put search, filters, reset and results context close to a list. Use rows for records with comparable fields, panels for meaningful regions, and cards for independently actionable content. Use a compact summary strip for related figures.
- Use Flux defaults for form semantics and build on existing Studio wrappers. Keep optional details near the fields or exact record they describe. Give short decisions a dialog and keep dense editing on a page.
- Place destructive controls in the context of the affected record or confirmation. Give submit actions specific labels, show the pending state during writes, and give corrections, voids and fulfillment actions clear outcomes.
- Prefer the existing Studio stroke icons in revised workspaces. Keep visible labels on consequential or unfamiliar actions. Give icon-only utilities accessible names and a discovery tooltip. Use decorative icons sparingly.

## Layout and feedback

- Let names, date controls, filters and action groups wrap. Apply `min-width: 0` to shrinkable flex or grid children. Give a dense table its own labeled overflow region and keep primary controls within the viewport.
- Maintain visible keyboard focus, sensible reading order, accessible status messages and focus return after modal dismissal. Provide an equivalent path for drag interactions. Keep frequent controls comfortable to use by touch.
- Show meaningful loading, filtered-empty, unavailable and validation states. Keep user input after recoverable errors and place the error beside the affected field. Surface the next eligible action after a successful operation.
- Verify at phone and desktop widths against real routes, with long names and amounts, saved theme variants, and authorized and restricted users. Compare screen and print or PDF output for documents.

## Tailoring workflows

- Keep the billing customer easy to identify. Show wearer and measurement source beside the garment. Keep an ordinary order's Self path direct and use the record's established measurement provenance and units.
- Put promised date and production stage together in work queues. Give payments, priority and deadlines independent labels. Use current branch scope and permissions for data and actions.
