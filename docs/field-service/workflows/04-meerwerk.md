# WF-04 — Meerwerk / aanvullende werkzaamheden

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.1 | **Updated:** 2026-12-18  
**Implementation status:** Mixed — see below.

## Purpose and trigger
A technician or customer identifies additional work beyond the original assignment.

## Actors (proposed, verify with Hanab)
Customer/contact or reporter as appropriate; service coordinator/desk; planner/contract manager; assigned technician(s). Not every actor applies to every step.

## Proposed happy path
1. During visit or via customer contact, record finding/request with description and evidence.
2. Hanab contract manager / relevant authority checks scope and agreement.
3. **Decision:** Covered by original Work Order/contract or requires separate approval?
4. If covered, update work under the existing open Work Order when permitted.
5. If not covered, request authorization/quotation through confirmed commercial process.
6. Once approved, create a related Work Order as needed; schedule and execute.
7. Preserve traceability to original report/visit.

## Exceptions and alternative paths
- Urgent safety correction should not wait for ordinary approval without validated policy.
- Customer rejects quote; partly approved additional work.
- Work Order terminal or already completed, so new work cannot be edited into it.

## Data and entities
WorkOrder, tasks, materials, visits and activity (existing); approval, quote, contract/project grouping (future).

## Current implementation
Can capture findings with notes, tasks and files. Separate approval and quotation workflows are **not implemented**.

## Open decisions / blockers
D-03, D-05, D-08, D-11, D-14.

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
