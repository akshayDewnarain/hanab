# WF-03 — Spoedmelding / calamiteit

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.1 | **Updated:** 2026-12-18  
**Implementation status:** Mixed — see below.

## Purpose and trigger
Urgent issue reported through telephone/service desk or approved emergency channel.

## Actors (proposed, verify with Hanab)
Customer/contact or reporter as appropriate; service coordinator/desk; planner/contract manager; assigned technician(s). Not every actor applies to every step.

## Proposed happy path
1. Incident reported, logged and assessed by authorized responder.
2. **Decision:** Does confirmed urgency require immediate deployment?
3. If yes, create urgent Work Order, record essential safety/location/contact context.
4. Dispatcher contacts appropriate available employee(s) and plans immediate visit.
5. Technician makes site safe, performs temporary or permanent remedy, records actions.
6. If not resolved, schedule follow-up under same Work Order or create related further work where justified.
7. Communicate status and close only through approved completion process.

## Exceptions and alternative paths
- After-hours reporting; customer cannot reach portal; safety risk; false alarm.
- Temporary safety intervention vs final repair.
- Technician unavailable; emergency coverage, contact escalation not yet defined.

## Data and entities
Existing WorkOrder type/priority/source, visits and assignments; future hotline/rotation/escalation rules.

## Current implementation
Urgent Work Order may be entered manually today. No duty roster, SLA response engine or escalation automation.

## Open decisions / blockers
D-01, D-02, D-07, D-11, D-12.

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
