# WF-02 — Preventief onderhoud

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.2 | **Updated:** 2026-12-18  
**Implementation status:** Manual planning increment implemented, including atomic Work Order create-and-link. A read-only employee calendar shows existing Service Visits. Automatic generation, contracts, assets and dispatch remain proposed.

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
Customer/ServiceSite, PlannedMaintenance, WorkOrder, visits, tasks, materials. Contract and asset remain future only.

## Current implementation
Internal Hanab users with planned-maintenance permissions can register one upcoming maintenance occurrence for a customer and service site, change its planned date, and later open the existing Work Order drawer. The Work Order is reviewed before save. Saving posts the Work Order fields to `POST /api/v1/planned-maintenances/{id}/work-orders`. The backend creates the Work Order with the existing numbering sequence and links it through `planned_maintenance_work_order` in one transaction. If linking fails, the Work Order is rolled back. The same route still accepts `work_order_id` to link an existing Work Order. Creating the Work Order does not create a Service Visit or assign employees. Direct Work Order creation and WF-01 intake remain available.

The planned date is copied into the Work Order `due_date`. Planned maintenance and Work Order execution stay independent: changing or completing the Work Order does not rewrite the planned date.

A Work Order still does not require a Service Request or a planned maintenance record.

The Onderhoudsplanning overview now includes a read-only calendar. Calendar appointments come from Service Visits on Work Orders linked to Planned Maintenance. `planned_date` is not treated as a confirmed appointment. Employees stay assigned through VisitAssignment. Unassigned visits remain visible. Maintenance without a relevant visit stays in the unplanned panel. Planning mutations still use the existing Planned Maintenance and Work Order screens. The calendar does not assign employees, create visits or rewrite planned dates. Customer and service-site filters on this calendar are contextual to each other; D-13 remains open for the rest of the application. Calendar 2.0 keeps that behaviour and restyles the week grid, event cards, filters and unplanned panel. Week columns no longer shrink below a shared minimum width.

## Open decisions / blockers
D-03, D-06, D-11, D-13, D-16, D-17, D-18, D-19, D-20, D-21, D-22, D-23, D-24.

## Acceptance scenarios to define before building
- Normal case: input, authorized actor, expected records and externally visible state.
- Exception: cancellation, missing information, no site access, or multi-visit as relevant.
- Security: unauthorized reporter/technician/customer must not access another organization's records.
- Idempotency and history: avoid duplicate records, preserve existing Work Orders and activity as applicable.

## Implementation increment
**This increment:** Manual registration of one planned maintenance occurrence, an Onderhoudsplanning list, create/edit drawer, one create-and-link path into the existing Work Order, and a later read-only maintenance calendar. A reliability increment made create-and-link atomic. Not automatic generation, contracts, assets or dispatch.

**Documentation note:** Version 0.1 said manual maintenance Work Orders could already be demonstrated and that the next increment was not approved. This increment follows the implementation request for a planned-maintenance record first. That request is not a confirmed Hanab decision.

## Implementation log
- **Status:** Manual planning is available. The workflow as a whole is not complete. Automatic maintenance generation remains proposed.
- **Decision references:** D-03, D-06, D-11, D-12, D-13, D-14, D-15, D-16 and D-17 through D-24 remain open. The interface offers the work-order action once; the database does not enforce one work order per planned activity.
- **PR/commit:** Uncommitted local increment.
- **Routes:** `/admin/planned-maintenances`, `/admin/planned-maintenances?view=list`, `/admin/planned-maintenances/:id`, `GET|POST /api/v1/planned-maintenances`, `GET /api/v1/planned-maintenances/calendar`, `GET|PUT|DELETE /api/v1/planned-maintenances/{id}`, `POST /api/v1/planned-maintenances/{id}/work-orders`.
- **Entities:** `PlannedMaintenance` (`planned_maintenances`), pivot `planned_maintenance_work_order`. Calendar reads `ServiceVisit` and `VisitAssignment`.
- **Files:** `api/src/Domain/FieldService/Models/PlannedMaintenance.php`, `api/src/Domain/FieldService/Actions/CreateAndLinkPlannedMaintenanceWorkOrderAction.php`, `api/src/Domain/FieldService/Queries/PlannedMaintenanceCalendarQuery.php`, `api/src/Application/API/FieldService/Controllers/PlannedMaintenancesController.php`, `app/src/pages/admin/PlannedMaintenanceOverviewPage.vue`, `app/src/components/field-service/MaintenanceCalendarWorkspace.vue`, `app/src/pages/admin/list-views/PlannedMaintenanceListView.vue`, `app/src/pages/admin/detail-views/PlannedMaintenanceDetailPage.vue`, `app/src/models/field-service/PlannedMaintenance.ts`.
- **Tests:** `api/tests/Feature/FieldService/PlannedMaintenanceTest.php` and `PlannedMaintenanceCalendarTest.php`. Field Service suite after the calendar increment: 50 passed, 1198 assertions. Manual planning behavior was not changed.
- **Known limitations:** No recurrence, contract, project or asset. Service-site choices outside this calendar are not filtered by customer. After a link, customer and site cannot change. A linked planned activity cannot be deleted. Completing the Work Order does not close or archive the planned activity. No readable sequence number and no activity log on the planned record. Duplicate submission is blocked in the drawer; the API still allows a second Work Order for the same planned activity. The calendar is read-only and does not dispatch technicians.
