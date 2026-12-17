# WF-02 — Preventief onderhoud

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.1 | **Updated:** 2026-12-18  
**Implementation status:** Mixed — see below.

## Purpose and trigger
Scheduled periodic maintenance is due, not necessarily reported by a customer.

## Actors (proposed, verify with Hanab)
Customer/contact or reporter as appropriate; service coordinator/desk; planner/contract manager; assigned technician(s). Not every actor applies to every step.

## Proposed happy path
1. Contract manager/planner identifies planned maintenance obligation.
2. Confirm building, asset/installation if tracked, required activities and time window.
3. Create Work Order directly (no Service Request required), type maintenance; source internal where appropriate.
4. Plan one or more visits, assign technicians, add check tasks and required materials.
5. Execute work, record findings, complete visits and then complete Work Order explicitly.
6. Make service report/history available to the appropriate customer contact if approved.

## Exceptions and alternative paths
- Maintenance cannot be completed; no access, missed appointment or replacement part required.
- Inspection reveals extra work (handoff to WF-04).
- One contract spans multiple sites; scope must not be forced into one customer building if reality differs.

## Data and entities
Customer/ServiceSite, WorkOrder, visits, tasks, materials (existing); maintenance plan, contract, asset (future only).

## Current implementation
Manual maintenance Work Orders can be demonstrated today. Automated schedules, contract linkage and asset register are out of MVP scope.

## Open decisions / blockers
D-03, D-06, D-11, D-16.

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
