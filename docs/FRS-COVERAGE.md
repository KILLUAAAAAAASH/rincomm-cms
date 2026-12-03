# Rincomm FRS coverage

This maps the uploaded fourteen-module FRS to the release. Existing functionality is preserved and covered by the regression suite; passing tests do not constitute a complete live-system acceptance test. See DEPLOYMENT.md for integration and deployment limits.

| Module | Implementation in this release |
| --- | --- |
| 1 User management | Existing registration, authentication, roles, profiles, recovery, activation and activity logs retained. New operations routes enforce the same role and active-account boundaries. |
| 2 Subscriber management | Existing profiles, statuses, documents, plan changes and relocation retained. Adds explicit subscriber coverage assignments and notifications for decisions/status changes. |
| 3 Plans and subscriptions | Existing packages, contract/lock-in terms, discounts, custom plans and request processing retained. Subscription and plan-request SMS/in-app updates added. |
| 4 Billing and invoicing | Existing SOA and recurring invoice engine retained. Adds invoice email/SMS, due-soon/due/overdue reminders and actual disconnection-notice delivery. |
| 5 Payment processing | Existing cashier entry, PayMongo flow, receipts and account ledger retained. Receipt email/SMS and payment-proof decision notifications added. |
| 6 Service requests | Existing workflow and conversations retained. Adds SMS/in-app status updates, reply alerts and staff notifications, and records actual resolution/closure timestamps. Internal note contents are never sent to customers. |
| 7 Field technicians | Existing job types, schedule, proofs and completion reports retained. Adds multi-technician teams, team access to assigned jobs and exact-date/time conflict checks; schedule, assignment and status notifications added. Jobs do not yet have estimated durations, so checks do not infer overlapping visit lengths. |
| 8 Equipment and network | Existing serial/IP mapping, assets and retrieval logs retained. Existing live PPPoE status integration remains read-only. |
| 9 Customer portal | Existing registration, connection status, plan summary, billing, payment proof, profile requests and tickets retained. Adds notification inbox, area advisories and adjustment history. |
| 10 Outage and maintenance | Adds area-based outages, scheduled maintenance, severity, draft/publish/resolution workflow and portal banners. |
| 11 Communications | Adds persistent SMS/email outbox and in-app inbox, invoice/receipt mail, milestone reminders, delivery log and reviewed retries using the existing SMS provider. Retains existing ticket/plan email paths. Adds announcements through the advisory workflow. |
| 12 Reports | Adds financial totals, collections by payment method, outstanding billed cohort, ticket/job/subscriber breakdowns, recorded ticket resolution times and CSV export. Date definitions are shown on the report. |
| 13 Dashboards | Existing role dashboards retained. Administrator/staff dashboard adds collections, overdue invoices, delivery issues and current/upcoming advisory totals. Technician dashboards include team jobs; customer dashboards show area advisories and notification access. |
| 14 Administration | Existing accounts/security/master packages/audit log retained. Adds company and SOA text settings, billing policy editor, add-on pricing, audited credit/debit/add-on charges, notifications, reports and encrypted backup plus maintenance-mode CLI restore. |

## Additional requested feature

Coverage management supports adding/editing province, city/municipality, barangay, postal code, availability, optional map coordinates and internal notes. It uses the existing coverage-checking workflow. Areas are retained rather than deleted so historical applications and relocations remain linked.

## UI direction

The existing Blade/Tailwind layouts, teal accent, Lucide icons, role navigation, typography and theme behavior remain. New operational screens use consistent panels, labeled fields, validation feedback, keyboard focus rings, 44-pixel controls, responsive grids and scrollable tables. Planned sidebar entries now open implemented workflows. Mobile/browser visual acceptance remains a staging requirement.
