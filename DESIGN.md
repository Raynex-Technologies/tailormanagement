# TailorPro design system

Phase 0 component reference for owner review. [UI rules](UI_RULES.md) govern new and revised views. The [UX-01 foundation](docs/UX-01-design-foundation.md) is the visual baseline.

## Visual direction

Use a compact, warm-neutral workspace for a tailor’s daily jobs. Keep the rail and page chrome quiet. In production queues, let order identity, promised date and stage establish the scanning pattern. In the fitting form, keep the wearer’s name, garment and measurement source together. Use color, an icon or a border when it helps the user understand state or find an action.

## Theme roles

| Role | Implementation | Where to use it |
| --- | --- | --- |
| Navigation and Page Hero | `--tm-sidebar`, `--tm-hero` and their foregrounds | Rail tint and structural branded treatment of a workspace header |
| Primary Action | `--tm-primary-action` plus foreground and hover tokens | Primary Flux button for the task, such as saving an order |
| Application Accent | `--tm-accent` plus foreground and hover tokens, `--studio-accent-tint` and `--studio-focus` | Active navigation, selected filters, tabs, breadcrumbs, links or focus as appropriate |
| Neutral | `--studio-canvas`, `--studio-surface`, `--studio-rule`, `--studio-text`, `--studio-muted` | Canvas, cards, borders, labels, supporting copy and controls |
| Semantic | Domain-specific state and the supported tones in `x-studio.status` | Urgency, overdue, readiness, payment and feedback. Preserve a stable label and a color appropriate to each state. |

Use saved System UI values through [SystemUiSettings](app/Support/SystemUiSettings.php). Treat any palette included in a local or Stitch prototype as a sample that maps back to these roles. The current Studio light neutral canvas is `#F7F5F1` and surface is `#FFFEFA`. The dark canvas is `#201D21` and surface is `#28252A`. [Studio CSS](resources/css/studio.css)

## Typography and spacing

- Use the application Inter family. `.studio-title` uses a fluid 1.75–2.4 rem heading at weight 600. Keep body copy readable and pair quieter text with concise labels.
- Use tabular numerals for aligned dates, counts, quantities and amounts. Allow customer and wearer names to wrap where identification matters.
- Use the Studio panel radius of .65 rem and responsive padding of .85–1.25 rem. Use borders and neutral hierarchy for panels, and reserve stronger emphasis for the active task or an exception.

## Components and placement

| Component | Use now | Expected behavior in the next implementation |
| --- | --- | --- |
| Shell and navigation | [Shared sidebar and header](resources/views/layouts/app/sidebar.blade.php) | Keep active location, reachable branch controls, and keyboard focus in expanded, collapsed and mobile states. Give urgent orders a readable indicator within the existing Orders Management link. |
| Header | `.studio-page-heading` for neutral headings and [order workspace header](resources/views/components/orders/workspace-header.blade.php) for record context | Title and relevant branch or order context lead. The primary action sits to the right when space permits and wraps under the heading on a phone. |
| Filter toolbar | Existing Flux inputs and buttons in one wrapping region | Keep search and active filters beside the results, make Clear easy to find, and restore context when returning from detail. Keep controls within the viewport. |
| Queue rows and tables | Studio order and customer lists with Flux or semantic tables | Give the record a named link, place status alongside the value it describes, and move secondary row actions into a named menu where needed. Use a labeled scroll area for especially wide tables. |
| Summary strip | [Metrics](resources/views/components/studio/metrics.blade.php) and [Metric](resources/views/components/studio/metric.blade.php) | Show a few comparable numbers and labels. Add a link when a figure takes the user to a meaningful work queue. |
| Panels and cards | `.studio-panel` and the [board card](resources/views/livewire/orders/partials/board-card.blade.php) | Use a panel for each meaningful work region. A board card leads with customer and reference, then garment context, deadline and separate exception/payment cues. |
| Status | [Studio status](resources/views/components/studio/status.blade.php) with a visible label | Show production stage, payment, urgency and deadlines independently. Give keyboard and touch users the same permitted work actions. |
| Forms and validation | Flux inputs, persistent labels and existing money input | Keep units beside values and errors beside fields. When a long form fails, put the error summary where the user will find it and reveal the affected fields. Preserve the draft on recovery. |
| Menus, dialogs and icons | Flux menu/modal primitives and [Studio icons](resources/views/components/studio/icon.blade.php) | Name the trigger and any icon-only utility. State the pending or confirmed outcome, preserve focus order and return focus when dismissing a dialog. Reserve text labels for meaningful actions. |

Review these patterns in the real application with long names, two-digit counts, multiple states and an alternate saved theme. Use synthetic data when a prototype leaves the workspace.
