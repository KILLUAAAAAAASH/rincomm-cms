# Local release verification

| Checked | Result |
| --- | --- |
| Billing calendar | Checked the implemented 2/3/2 day constants against December 1–8, a year boundary, and leap day. This was a date arithmetic check outside Laravel. |
| Active equipment IP | Executed the migration's generated-column expression with a unique index in SQLite. A second active assignment was rejected. Releasing the first made the address available again and kept history. |
| Registration | Executed the registration view's checkbox listener in Node with both field controls. Both toggled together, returned to masked mode, and retained their values. |
| Screen guide | Every navigation entry has a matching screen target. Wireframes show source templates and components, including ones embedded in other pages. |
| Frontend assets | Verified that manifest entries reference packaged files. The original compiled bundle is supplied with the release's additional interface stylesheet. |
| Delivery | No live SMS or email was sent. Provider acceptance and receipt still require a controlled test. A channel with uncertain delivery requires review before retry. |
| PHP and browser | PHP and a usable local Chromium executable were unavailable. Laravel tests, migrations against MySQL, complete rendered screens, and browser accessibility were not executed. |

Before deployment, run the Laravel test suite in an isolated test database with development dependencies installed. Check the new active-IP constraint and notification dismissal migration against a backed-up staging copy. Test staff assignment, retrieval and reassignment; administrator retirement and deletion restrictions; customer inbox delete and restore; and the two billing channels using test recipients. Inspect the delivery log after payment to confirm suppression.

Billing cutoff dates identify accounts for staff review. The release does not issue live router disable commands. Production secrets, customer records, and private uploads are excluded.
