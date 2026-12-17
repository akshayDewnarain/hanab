# WF-06 — Afronding, rapportage & terugkoppeling

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.1 | **Updated:** 2026-12-18  
**Implementation status:** Mixed — see below.

## Purpose and trigger
A service visit has been performed and its work result must be reviewed and communicated.

## Actors (proposed, verify with Hanab)
Customer/contact or reporter as appropriate; service coordinator/desk; planner/contract manager; assigned technician(s). Not every actor applies to every step.

## Proposed happy path
1. Technician records visit outcome, completed tasks, consumed materials and attachments.
2. Mark Visit completed; Work Order remains independent.
3. Authorized Hanab staff reviews whether resolution and required evidence are sufficient.
4. **Decision:** Is work done, are further visits needed, is customer approval required?
5. Complete Work Order explicitly with non-empty resolution if permitted.
6. Maintain immutable business history and customer/site snapshot as already implemented.
7. Make appropriate completion summary/report available to approved customer contacts when portal/report policy exists.
8. Treat invoicing/financial finalization as separate future work.

## Exceptions and alternative paths
- Missing service report or incomplete tasks; technician has no linked Employee.
- Customer disputes completion or asks for follow-up.
- Scheduled future visits exist at Work Order completion (currently allowed).
- Customer sees only authorized public status and attachments, not internal notes by default.

## Data and entities
Existing WorkOrder, ServiceVisit, tasks, materials, Spatie activity, private attachments; future report publishing/customer view.

## Current implementation
Visit and Work Order completion, resolution, attachments, activity and snapshots **implemented**. Customer-facing reporting/approval **proposed**.

## Open decisions / blockers
D-05, D-09, D-10, D-11, D-12, D-16.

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
