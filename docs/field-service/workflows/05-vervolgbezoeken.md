# WF-05 — Vervolgbezoeken / meerdere monteurs

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.1 | **Updated:** 2026-12-18  
**Implementation status:** Mixed — see below.

## Purpose and trigger
The existing assignment requires more than one service visit or several employees.

## Actors (proposed, verify with Hanab)
Customer/contact or reporter as appropriate; service coordinator/desk; planner/contract manager; assigned technician(s). Not every actor applies to every step.

## Proposed happy path
1. A Work Order is created, with zero or more visits.
2. Visit 1 is planned; one or more Employees are assigned.
3. Technician performs the visit; identifies missing material or incomplete work.
4. Complete Visit 1 with findings while keeping Work Order open as appropriate.
5. Update material planned/used amounts and create Visit 2 under the same Work Order.
6. Assign appropriate Employees, perform Visit 2, record completion notes.
7. Work Order completion remains a separate explicit action.

## Exceptions and alternative paths
- Assigned employee becomes unavailable, must be removed/reassigned.
- Visit is cancelled vs rescheduled; do not erase history.
- Future visits remain scheduled while Work Order is completed (current allowed behavior, D-09).
- Missing User→Employee linkage prevents self-acceptance.

## Data and entities
WorkOrder, ServiceVisit, VisitAssignment, Employee, WorkOrderMaterial, tasks (already implemented).

## Current implementation
Multi-visit execution and multiple employees **implemented**. Acceptance endpoint exists without UI. Future-visit completion rule is unresolved.

## Open decisions / blockers
D-09, D-10, D-12, D-15.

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
