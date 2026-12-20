# WF-01 — Correctief onderhoud / storingsmelding

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.3 | **Updated:** 2026-12-19  
**Implementation status:** Internal intake implemented. A provisional customer portal can submit a typed request, follow intake status and read explicitly published updates. Merging and repeat conversion remain proposed.

## Purpose and trigger
Customer, tenant or building user reports a fault; Hanab decides whether physical field work is necessary.

## Actors (proposed, verify with Hanab)
Customer/contact or reporter as appropriate; service coordinator/desk; planner/contract manager; assigned technician(s). Not every actor applies to every step.

## Proposed happy path
1. Reporter selects an authorized service site, describes issue, attaches evidence, submits Service Request.
2. Hanab intake queue receives the Service Request; service desk/coordinator verifies customer, site, severity and duplicate reports.
3. **Decision:** Can issue be answered, rejected, merged or resolved without field work?
4. If work is required, create and link a Work Order (potentially more than one, pending D-04).
5. Plan Service Visit, assign Employees, record tasks/materials, execute, conclude and update requester.

## Exceptions and alternative paths
- Duplicate reports for the same site; incorrect/missing building; not authorized to report.
- Reporter is not the contractual Customer or approved signatory.
- Fault resolved over phone; need no Work Order.
- Multiple trades need separate Work Orders.
- No assigned or available technician.

## Data and entities
Customer, ServiceSite, reporter/external identity, ServiceRequest, ServiceRequestCustomerUpdate, WorkOrder, ServiceVisit and assignments.

## Current implementation
Internal Hanab users with service-request permissions can register a `Servicemelding`, review it, resolve it without a Work Order, or create one Work Order through the existing drawer. Saving posts the Work Order fields to `POST /api/v1/service-requests/{id}/work-orders`, which creates and links the Work Order in one transaction. The association is a relation table, not a one-to-one column. Linking does not change the request status, and completing a visit or work order does not close the request.

A provisional portal lets an external User sign in with the existing authentication and submit a Service Request for an authorized site. The customer can choose a provisional request type and optionally indicate a preferred date. Those values are stored on the Service Request and shown in the internal intake detail. A preferred date is not a confirmed appointment. Successful submission opens the new request. The portal shows the existing intake status and any customer updates that Hanab has explicitly published. Those updates live in `service_request_customer_updates` and are published with `POST /api/v1/service-requests/{id}/customer-updates`. Publishing does not change the request status or the Work Order. Completing a linked Work Order also leaves the request status unchanged. Internal notes and the activity log are not shown. Report merging and a repeat multi-order conversion flow are not implemented.

## Open decisions / blockers
D-01, D-02, D-03, D-04, D-05, D-12, D-27. Verify status vocabulary before building.

## Acceptance scenarios to define before building
- Normal case: input, authorized actor, expected records and externally visible state.
- Exception: cancellation, missing information, no site access, or multi-visit as relevant.
- Security: unauthorized reporter/technician/customer must not access another organization's records.
- Idempotency and history: avoid duplicate records, preserve existing Work Orders and activity as applicable.

## Implementation increment
**This increment:** Internal registration, intake queue, review, resolution without field work, one create-and-link path, a provisional external portal for submitting and viewing permitted requests, and explicitly published customer updates.

## Implementation log
- **Status:** Internal intake, a provisional customer portal and explicitly published customer updates are available. The workflow as a whole is not complete.
- **Decision references:** D-01, D-02, D-03, D-04, D-05, D-12, D-13 and D-27 remain open. Provisional statuses are `new`, `in_review` and `handled`. Channels are `internal`, `phone`, `email`, `portal` and `other`. These labels are not confirmed Hanab vocabulary.
- **PR/commit:** Uncommitted local increment.
- **Tests:** `api/tests/Feature/FieldService/ServiceRequestTest.php`, `CustomerPortalTest.php` and `CustomerUpdateTest.php`. Field Service 1.6 verification: Field Service suite, 42 passed, 1046 assertions.
- **Known limitations:** External roles are a prototype, not approved Hanab policy. Request types `fault`, `maintenance` and `general`, plus preferred date and time window, are provisional prototype fields. The portal does not show Work Orders, reports or internal notes. Customer updates are published directly by a user with `publish service request updates`; review before publication is not implemented. The interface offers the work-order action once; the database does not enforce one work order per request. Resolving without field work is hidden in the interface after a work order is linked, while the API can still mark the request handled. Internal service-site choices are not filtered by customer. Portal site choices are. Customers cannot edit, cancel or reply to a request. Work Order source has no portal value.
