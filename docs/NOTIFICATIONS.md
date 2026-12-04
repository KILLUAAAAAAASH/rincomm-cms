# Operational notification event map

| Trigger | Subscriber channels | Internal recipient |
| --- | --- | --- |
| Invoice issued | In-app, email, SMS | Available in billing records |
| Due in two days (catch-up one day before due) | In-app, email, SMS | Delivery log |
| First overdue reminder with outstanding balance | In-app, email, SMS | Delivery log |
| Disconnection notice becomes actionable | In-app, email, SMS | Delivery log; no router disconnection |
| Receipt issued | In-app, email | Existing payment ledger |
| Payment proof submitted/reviewed | In-app, email | Admin/staff inbox for new submissions |
| Ticket created/status changed | In-app and existing email workflow | Staff inbox for new tickets; assignee notified |
| Ticket reply | Subscriber in-app/email for employee replies | Admin/staff inbox for customer replies |
| Job assigned/rescheduled/status changed | In-app, email | Assigned lead and team members |
| Service job completed or ticket resolved | Customer SMS once per linked issue, plus existing in-app/email updates | No technician SMS |
| Job team changed | Existing customer visit workflow remains | Added/removed team members |
| Application submitted/reviewed | In-app, email | Admin/staff inbox for new applications |
| Plan request submitted/decision/applied | In-app and existing decision email workflow | Admin/staff inbox for new requests |
| Relocation/profile request submitted/reviewed | In-app, email | Admin/staff inbox for new requests |
| Subscriber/subscription status changed | In-app, email | Existing audit trail |
| Billing adjustment | In-app, email | Audited administrator action |
| Advisory published/resolved | In-app and email for global or explicitly assigned area | Advisory management |

Messages avoid copying private ticket replies, staff notes, document contents, credentials or payment evidence into SMS. Subscribers sign in for details. Unsupported or invalid contact information is recorded in the log rather than passed to the provider. See DEPLOYMENT.md for delivery status meanings and retry behavior.

The due-today update uses in-app and email. Operational SMS follows the event map above. The delivery worker suppresses previously queued routine texts. Verification-code SMS uses its separate flow.
