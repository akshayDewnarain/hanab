# WF-05 — Vervolgbezoeken / meerdere monteurs

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.2 | **Updated:** 2026-12-18  
**Implementation status:** Manual follow-up visits implemented. Dispatch, calendar planning and automatic allocation remain proposed.

## Purpose and trigger
The existing assignment requires more than one service visit or several employees.

## Actors (proposed, verify with Hanab)
Customer/contact or reporter as appropriate; service coordinator/desk; planner/contract manager; assigned technician(s). Not every actor applies to every step.

## Happy path now supported
1. A Work Order is created, with zero or more visits.
2. Visit 1 is planned; one or more Employees are assigned.
3. The technician performs the visit and records a finding or completion note.
4. Completing Visit 1 leaves the Work Order independently controlled.
5. An authorized user schedules Visit 2 on the same Work Order, assigns different Employees and records material used during that visit.
6. Completing Visit 2 still does not complete the Work Order.
7. Work Order completion remains a separate explicit action, with a resolution.

## Exceptions and alternative paths
- Assigned employee becomes unavailable and can be removed or reassigned while the visit and Work Order are open.
- After a visit is completed or cancelled, the detail page hides assignment changes for that visit. The API still allows assignment removal while the Work Order itself is open. No extra restriction was added.
- A visit can be cancelled or rescheduled; history is kept.
- A Work Order can still be completed while a later visit remains scheduled (D-09). No warning or automatic cancellation was added.
- Missing User→Employee linkage still prevents self-acceptance. Acceptance is not required before a visit starts (D-15).

## Data and entities
WorkOrder, ServiceVisit, VisitAssignment, Employee, WorkOrderTask, WorkOrderMaterial, WorkOrderFinding. No new scheduling model was added.

## Current implementation
- One Work Order can have zero, one or many Service Visits. Visits are listed chronologically by planned start.
- The first visit uses the existing **Servicebezoek plannen** form. Once a visit exists, the same form is opened with **Vervolgbezoek plannen**.
- Each visit shows its sequence, status, planned and actual times, notes, completion notes, assigned employees, findings, and any tasks or materials linked to that visit.
- Completing a visit does not complete the Work Order. A completed Work Order or cancelled Work Order cannot receive another visit.
- Visit management and employee assignment remain separate permissions. Inactive employees and duplicate active assignments are rejected.
- Findings, tasks and materials keep the optional visit they were recorded against. They are not copied to a later visit.
- Service Request create-and-link was already one transaction and was left unchanged.

## Open decisions / blockers
D-09, D-10, D-12, D-15, D-16 remain open. No completion suggestion, assigned-only technician view, acceptance requirement or vocabulary change was implemented.

## Acceptance scenarios verified
- Normal case: an authorized user schedules, assigns, executes and completes two visits, then completes the Work Order explicitly.
- Exception: a later scheduled visit can remain scheduled when the Work Order is completed.
- Security: a user without visit permission cannot create a follow-up visit. A user without assignment permission cannot assign an employee.
- History: visit, assignment, finding, material and completion events stay on the Work Order activity log. Completed visit notes are not rewritten by the later visit.

## Implementation increment
**This increment:** usability and verification of the existing manual follow-up workflow. No dispatch board, calendar, automatic allocation or automatic Work Order was added.

## Implementation log
- **Status:** Manual follow-up visits implemented and demonstrated on isolated record WO-2026-000010.
- **Decision references:** D-09, D-10, D-12, D-15 and D-16 remain unresolved in `../open-decisions.md`.
- **PR/commit:** —
- **Tests:** `FollowUpVisitTest` plus the existing Work Order, finding, emergency, Service Request and planned-maintenance suites: 33 passed, 744 assertions. Field Service 1.6 re-ran the Field Service suite: 42 passed, 1046 assertions. Follow-up visit behavior was not changed.
- **Known limitations:** the material form can now optionally associate a material with a visit of the same Work Order. Existing materials stay where they were stored. Assignment removal after visit closure is hidden in the interface and still allowed by the API while the Work Order is open. That discrepancy is D-26 and was not changed. D-09 remains allowed.
