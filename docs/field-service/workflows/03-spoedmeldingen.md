# WF-03 — Spoedmelding / calamiteit

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.2 | **Updated:** 2026-12-18  
**Implementation status:** Manual emergency intake and execution implemented. Escalation, SLA and dispatch remain proposed.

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
Internal Hanab users can register a telephone Service Request, review it, and deliberately create a linked Work Order with priority `urgent`. The Service Request detail page keeps the normal **Werkopdracht aanmaken** action and adds **Spoedwerkopdracht aanmaken**. The urgent action opens the existing Work Order drawer with priority `urgent`, customer, site, title, description, reporter contact name and the request channel. The user can still change those values before save. Telephone requests are not classified as emergencies automatically.

Execution stays on the existing Work Order: schedule one or more visits, assign employees, start and complete visits, record tasks, materials and attachments, then complete the Work Order as a separate action. Completing a visit does not complete the Work Order. A follow-up visit can remain scheduled. Linking a Work Order does not change the Service Request status.

The Work Order list reuses backend `filter[priority]=urgent` and adds a compact **Spoed** control. Urgent priority is shown as a badge on the list and in the Work Order header. The detail page shows the problem description, site address and instructions, customer email and phone when recorded, contact name, assigned employees, planned and actual visit times, and the existing attachments tab. Reporter phone remains on the linked Service Request; the Work Order create form still has no phone field.

No duty roster, SLA response engine, automatic notification or escalation automation is implemented.

## Open decisions / blockers
D-01, D-02, D-07, D-09, D-11, D-12.

## Acceptance scenarios to define before building
- Normal case: input, authorized actor, expected records and externally visible state.
- Exception: cancellation, missing information, no site access, or multi-visit as relevant.
- Security: unauthorized reporter/technician/customer must not access another organization's records.
- Idempotency and history: avoid duplicate records, preserve existing Work Orders and activity as applicable.

## Implementation increment
**This increment:** Manual telephone intake, an explicit urgent Work Order shortcut, finding urgent orders in the existing list, and executing them with the existing visit, assignment, task, material and completion flows. Not automatic classification, SLA, on-call rotation or dispatch.

**Documentation note:** Version 0.1 said the next increment was not approved. This increment follows the implementation request for manual emergency handling. That request is not a confirmed Hanab decision on emergency criteria or escalation.

## Implementation log
- **Status:** Manual emergency intake and execution are available. Escalation, SLA and dispatch remain proposed.
- **Decision references:** D-02, D-07, D-09, D-11 and D-12 remain open. Priority is chosen by the user. Existing permission checks are unchanged. Current completion-with-future-visits behavior is unchanged.
- **PR/commit:** Uncommitted local increment.
- **Routes:** `/admin/service-requests/:id`, `/admin/work-orders`, `/admin/work-orders/:id`, existing Service Request and Work Order APIs, `GET /api/v1/work-orders?filter[priority]=urgent`.
- **Files:** `app/src/pages/admin/detail-views/ServiceRequestDetailPage.vue`, `app/src/pages/admin/list-views/WorkOrderListView.vue`, `app/src/pages/admin/detail-views/WorkOrderDetailPage.vue`, `app/src/components/list-views/ListView.vue`, `app/src/layouts/MobileLayout.vue`, `api/src/Application/API/FieldService/Resources/WorkOrderResource.php`, `app/src/i18n/locales/nl.json`, `app/src/i18n/locales/en.json`.
- **Tests:** `api/tests/Feature/FieldService/EmergencyIntakeTest.php`. Combined with `PlannedMaintenanceTest`, `ServiceRequestTest` and `WorkOrderTest`: 26 passed, 569 assertions. Field Service 1.6 re-ran the Field Service suite: 42 passed, 1046 assertions. Manual emergency handling was not changed.
- **Known limitations:** The interface offers the work-order action once. No automatic urgency, response deadline, emergency contact number or escalation instruction is shown. The list empty state still uses the existing `NO_RESULTS` key.
