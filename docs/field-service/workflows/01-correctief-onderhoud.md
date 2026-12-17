# WF-01 — Correctief onderhoud / storingsmelding

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.1 | **Updated:** 2026-12-18  
**Implementation status:** Mixed — see below.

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
Customer, ServiceSite, reporter/external identity (proposed), ServiceRequest (proposed), WorkOrder (existing), ServiceVisit and assignments (existing).

## Current implementation
Current WorkOrder/Visit execution exists. Service Request, intake queue, customer login/status view do **not** yet exist.

## Open decisions / blockers
D-01, D-02, D-03, D-04, D-05, D-12. Verify status vocabulary before building.

## Acceptance scenarios to define before building
- Normal case: input, authorized actor, expected records and externally visible state.
- Exception: cancellation, missing information, no site access, or multi-visit as relevant.
- Security: unauthorized reporter/technician/customer must not access another organization's records.
- Idempotency and history: avoid duplicate records, preserve existing Work Orders and activity as applicable.

## Implementation increment
**Next increment:** Not approved. Choose the smallest one after the listed decisions are answered; do not implement an entire future subsystem to complete the demo.

## Implementation log
- **Status:** Not started for proposed work; existing MVP functions documented above.
- **Decision references:** See `../open-decisions.md`.
- **PR/commit:** —
- **Tests:** —
- **Known limitations:** —
