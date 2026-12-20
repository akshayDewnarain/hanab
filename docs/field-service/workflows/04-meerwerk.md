# WF-04 — Meerwerk / aanvullende werkzaamheden

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.2 | **Updated:** 2026-12-18  
**Implementation status:** Findings registration and internal visibility implemented. Approval, quotation and commercial handling remain proposed.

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
WorkOrder, WorkOrderFinding, tasks, materials, visits and activity. Approval, quote, contract/project grouping remain future only.

## Current implementation
Authorized internal users can register a finding on an open Work Order. A finding has a title, optional description, creator, timestamps, and an optional Service Visit that must belong to the same Work Order. Findings are listed on the Work Order **Bevindingen** tab and on the related visit. Creating a finding writes a `finding_added` event on the Work Order activity timeline.

A finding is not a task, material, visit or Work Order. Recording a finding does not create those records, does not change visit or Work Order status, and does not approve additional work.

Closed Work Orders reject new findings. Viewing findings requires `view work_orders`. Creating a finding requires `manage work order findings`.

## Open decisions / blockers
D-03, D-05, D-08, D-11, D-14.

## Acceptance scenarios to define before building
- Normal case: input, authorized actor, expected records and externally visible state.
- Exception: cancellation, missing information, no site access, or multi-visit as relevant.
- Security: unauthorized reporter/technician/customer must not access another organization's records.
- Idempotency and history: avoid duplicate records, preserve existing Work Orders and activity as applicable.

## Implementation increment
**This increment:** Register and review findings on the existing Work Order, including visit context and activity history. Not approval, quotation, contract coverage or automatic follow-up work.

**Documentation note:** Version 0.1 said the next increment was not approved. This increment follows the implementation request for findings registration. That request is not a confirmed Hanab decision on meerwerk or approval.

## Implementation log
- **Status:** Findings registration is available. Commercial approval and quotation processing remain proposed.
- **Decision references:** D-03, D-05, D-08, D-11 and D-14 remain open. No coverage, price, quotation or approval state is stored.
- **PR/commit:** Uncommitted local increment.
- **Routes:** `/admin/work-orders/:id`, `GET|POST /api/v1/work-orders/{id}/findings`.
- **Entities:** `WorkOrderFinding` (`work_order_findings`).
- **Files:** `api/database/migrations/2026_12_18_190000_create_work_order_findings.php`, `api/src/Domain/FieldService/Models/WorkOrderFinding.php`, `api/src/Domain/FieldService/Actions/CreateWorkOrderFindingAction.php`, `api/src/Application/API/FieldService/Controllers/WorkOrderExecutionController.php`, `app/src/pages/admin/detail-views/WorkOrderDetailPage.vue`, `app/src/models/field-service/WorkOrderFinding.ts`.
- **Tests:** `api/tests/Feature/FieldService/WorkOrderFindingTest.php`. Combined with `ServiceRequestTest`, `PlannedMaintenanceTest`, `EmergencyIntakeTest` and `WorkOrderTest`: 30 passed, 659 assertions. Field Service 1.6 re-ran the Field Service suite: 42 passed, 1046 assertions. Findings behavior was not changed.
- **Known limitations:** Findings cannot be edited or deleted in this increment. No attachments on the finding itself; existing Work Order attachments remain available. No customer visibility. No automatic follow-up Work Order, visit or task.
