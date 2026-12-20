# Hanab Field Service — Workflow Blueprint

**Version:** 0.1 (proposed / not approved by Hanab)  
**Updated:** 2026-12-19  
**Owner:** C’est ça + Hanab (to confirm)  
**Purpose:** Versioned product discovery and implementation source of truth for Field Service.

## Status legend
- **Implemented** — supported in existing Hanab Field Service 1.0/1.1 (check current code before changing status).
- **Proposed** — suggested future flow; not yet approved or implemented.
- **Needs validation** — business policy, role, or wording requires confirmation with Hanab.
- **Blocked** — cannot implement without an explicit decision.

## Core principles
- A **Service Request (`Servicemelding`)** is the intake record: an internal Hanab user can register a report, review it, resolve it without field work, or link one existing Work Order. A provisional portal can submit a request, choose a provisional request type, optionally indicate a preferred date, and show explicitly published customer updates. Merging and multi-order conversion remain proposed.
- A **Work Order (`Werkopdracht`)** is the lasting assignment. It may originate from a request, planned maintenance, internal observation, or optional project. It **must not** require a service request, planned maintenance record or project.
- A **Service Visit (`Servicebezoek`)** is a scheduled/performed execution of a work order: zero or many per work order.
- Many **Employees** may be assigned to one visit. `User` is for authentication, `Employee` for assignments.
- `Customer` (contractual client) and the human `Reporter` (melder) may differ; `ServiceSite` differs from employee office `Location`.
- Contract, project, asset register, approvals, scheduling board and financial processing are **not implemented** just because they appear in these proposed workflows. The customer portal is a provisional prototype for service-request intake and explicitly published customer updates.
- Preserve existing Laravel Domain\FieldService, Application\API\FieldService and Vue/vue-ui architecture. No second workflow engine.

## Workflow index

| ID | Workflow | Trigger | State | Implementation dependency |
|---|---|---|---|---|
| WF-01 | Corrective maintenance / fault report | Customer or building user submits problem | Internal intake implemented; provisional customer portal can submit a typed request, follow intake status and read published updates | Service Request queue, detail, optional Work Order link |
| WF-02 | Preventive maintenance | Scheduled maintenance due | Manual planning implemented; create-and-link is atomic; read-only visit calendar implemented; automatic generation proposed | Planned maintenance list, calendar, optional Work Order link |
| WF-03 | Emergency breakdown | Critical fault by phone/emergency desk | Manual emergency intake and execution implemented; escalation and dispatch proposed | Confirm emergency policy and dispatch |
| WF-04 | Additional work / variation | Technician finding or customer request | Findings registration implemented; approval and quotation proposed | Confirm contract/quotation authority |
| WF-05 | Follow-up visits | First visit identifies unresolved work | Manual follow-up visits implemented; completion with a future visit remains allowed | None for another manual visit |
| WF-06 | Completion, reporting and customer feedback | Visit/work completed | Internal service report and browser printing implemented; customer approval and publication proposed | Confirm official report content and publication rules |

## What exists today (based on Field Service 1.1 report)
- Customer, ServiceSite, WorkOrder (WO-YYYY sequence) and CRUD/list/detail/drawer.
- WorkOrder with distinct statuses, type, priority, source, requested/due dates, resolution, completion snapshot and activity log.
- Multiple visits per order; distinct planned and actual datetimes; visits with separate statuses.
- Multiple employee assignments per visit (lead, technician, inspector, assistant); assignment acceptance API exists, no button.
- Work-order tasks, planned/used materials, private attachments (10 MB allowlist), and activity history.
- Open decisions: who can edit; site dropdown filtering; technician assigned-only access; completion with later scheduled visits; acceptance requirement; terminology. Never silently change behavior.
- Service Request internal intake: reference `SR-YYYY-000001`, provisional statuses `new`, `in_review`, `handled`, optional site, separate reporter, activity log, and an optional many-to-many link to Work Orders. The detail page exposes normal and urgent create-and-link actions. `POST /api/v1/service-requests/{id}/work-orders` creates and links the Work Order in one transaction when Work Order fields are submitted. Linking an existing Work Order by `work_order_id` remains available. Linking does not change the request status.
- Planned maintenance (`Onderhoudsplanning`): one occurrence with customer, required service site, title, description, planned date, optional notes and creator. List, create, edit and an optional many-to-many link to Work Orders. The detail page exposes one create-and-link action. `POST /api/v1/planned-maintenances/{id}/work-orders` creates and links the Work Order in one transaction when Work Order fields are submitted. Linking an existing Work Order by `work_order_id` remains available. Linking does not create a visit or change Work Order status transitions.
- Maintenance Calendar 1.0: `/admin/planned-maintenances` opens a read-only calendar of Service Visits whose Work Order is linked to Planned Maintenance. Week view groups those visits by assigned Employee. Visits without an active assignment appear under **Nog toe te wijzen**. Planned Maintenance without a scheduled, in-progress or completed visit stays in **Niet ingepland**. `GET /api/v1/planned-maintenances/calendar` filters by Amsterdam date range, customer, service site, employee and visit status. The calendar does not create visits, assign employees or change `planned_date`. The existing list remains available as **Lijst**.
- Maintenance Calendar 2.0 is a presentation increment on the same calendar. Week columns keep a shared minimum width and scroll horizontally instead of shrinking. The employee column stays visible while scrolling. Event cards, status colours, filters, date navigation and the unplanned panel follow the same read-only Service Visit data. No new planning status, drag-and-drop or assignment action was added.
- Mijn Werkdashboard 1.0 / Dashboard 1.1 / Dashboard 1.2: Field Service opens `/admin/field-service/dashboard`. `GET /api/v1/field-service/dashboard` resolves the authenticated User's linked Employee. A linked Employee keeps the personal **Mijn werk** dashboard. A User without an Employee sees **Algemeen overzicht**. Missing Employee linkage only changes presentation. It is not an authorization grant. The dashboard does not change organization-wide Work Order access. D-12 and D-15 stay open. Dashboard 1.2 is a presentation increment on the same endpoint.

### Dashboard modes
- **Mijn werk:** used when `users.employee_id` resolves to an Employee. The payload keeps the existing personal assignment queries, today's visits, related Work Orders, open tasks, personal KPIs and personal activity.
- **Algemeen overzicht:** used when the User has no linked Employee. The same endpoint returns organization-wide operational data that the User may already view. Personal assignment fields stay empty so another Employee's work is not presented as the User's own.
- A compact notice explains that personal assignments need an Employee link. The previous full-page empty state is no longer used.
- The general overview uses a three-column operational layout: upcoming visits, open Work Orders, and a right rail with quick actions plus a short **Nog toe te wijzen** preview. Recent assignments and recent activity sit underneath.
- If the User cannot view Work Orders, the API stays forbidden and the page shows a limited-access state.

### Personal dashboard metric definitions
- **Bezoeken vandaag:** distinct Service Visits with `planned_start` on the current Europe/Amsterdam day and an active assignment for the linked Employee.
- **Openstaande taken:** open tasks on Work Orders that the Employee is actively assigned to and that the User may view. Tasks are not personally assigned.
- **Actieve werkopdrachten:** distinct nonterminal Work Orders (`draft`, `planned`, `in_progress`, `on_hold`) with at least one active VisitAssignment for the Employee.
- **Afgeronde bezoeken deze week:** distinct completed Service Visits with an active assignment and a recorded `actual_end` in the current Amsterdam week (Monday–Sunday). Work Order completion is not used.

### General dashboard metric definitions
- **Openstaande werkopdrachten:** distinct Work Orders whose status is not `completed` or `cancelled`, filtered with the existing Work Order view policy.
- **Aankomende servicebezoeken:** distinct scheduled Service Visits with `planned_start` in the next seven Amsterdam calendar days, from today 00:00 up to but not including the seventh following midnight. Planned Maintenance `planned_date` is not used.
- **Nog toe te wijzen:** distinct scheduled Service Visits with no active VisitAssignment. Assignments with `removed_at` set are not active. This is not a count of Planned Maintenance records without a visit.
- **Afgerond deze week:** distinct completed Service Visits with a recorded `actual_end` in the current Amsterdam week (Monday–Sunday). Multi-employee visits count once.

### Dashboard permissions and actions
- The API requires `access field service` and `view work_orders`. Portal users cannot call it.
- Work Orders are filtered with the existing Work Order view policy. The existing Work Order list remains organization-wide for users who can view work orders.
- General KPI cards, upcoming visits, open Work Orders, recent assignments and recent activity are omitted or empty when the User cannot view the underlying Work Orders.
- Task completion uses `POST /api/v1/work-orders/{id}/tasks/{task}/complete` and `manage work order tasks`. Closed Work Orders stay blocked.
- Personal quick actions open the existing Work Order tabs for findings, tasks, attachments and the read-only service report. They do not create a finding, upload or report without that Work Order context.
- General quick actions only navigate to existing pages: create Work Order on the Work Order list, service requests, maintenance planning and the Work Order list. They appear only with the matching permission and do not mutate visits. There is no standalone service-report list, so that shortcut is omitted.
- Recent activity reuses the Spatie Work Order log. Personal mode scopes it to the Employee's relevant Work Orders. General mode scopes it to Work Orders the User may view. There is no standalone activity list, so the general dashboard does not offer an **Alle activiteit** destination.
- Recent assignments use active `VisitAssignment` rows and `assigned_at`. The general dashboard labels that timestamp as the assignment time. Employee summaries contain only id and name.
- Upcoming general visits link to the existing Work Order Planning tab. The preview shows three visits and groups visits that share an Amsterdam date. Visit cards keep the recorded Service Visit status colour. An unassigned visit is labelled separately.
- Open Work Order chips filter the existing statuses. **Alle actieve** is the inclusive nonterminal set. **Gepland** and **In uitvoering** are subsets. The preview shows four records and keeps planned and in-progress Work Orders available even when newer drafts would otherwise fill the recent list.
- The right-rail **Nog toe te wijzen** panel lists up to three scheduled Service Visits with no active assignment. Upcoming visits are shown before older still-scheduled visits. The count still includes every such authorized visit, including visits outside the seven-day upcoming window. The panel does not assign employees.
- The attention panel only shows recorded in-progress visits, upcoming assigned visits and open tasks. It does not invent material, SLA or availability alerts.
- Known limitations: not every User has an Employee; the demo technician account may lack Field Service permissions; there is no personal task ownership, scheduling engine or assigned-only Work Order list. D-12 remains open.
- Manual emergency handling uses the existing Service Request and Work Order flows. A telephone request can be reviewed, then converted with the explicit **Spoedwerkopdracht aanmaken** action, which prefills priority `urgent` for review. The Work Order list has a compact **Spoed** filter on `filter[priority]=urgent`. There is no automatic classification, SLA, on-call roster or dispatch.
- Work Order findings (`Bevindingen`) record extra work or an observation against a Work Order and optional Service Visit. They are visible internally and logged on the Work Order timeline. A finding is not approved additional work, a quotation or a new assignment.
- Follow-up visits stay on the same Work Order. The planning section keeps **Servicebezoek plannen** for the first visit and shows **Vervolgbezoek plannen** once a visit exists. Completing a visit does not complete the Work Order. A completed or cancelled Work Order cannot receive another visit. A Work Order can still be completed while a later visit remains scheduled.
- The Work Order detail page has a read-only **Servicerapport** tab. It presents the existing order, visits, employees, tasks, materials, findings, attachment names and resolution. **Rapport afdrukken** uses the browser print dialog. An open order is marked **Concept**. The report is internal and does not record customer approval.
- Materials can be recorded on the Work Order or against one of its Service Visits. The material form defaults to no visit. The report keeps visit materials and general materials in separate groups. Existing unassigned materials are not moved.
- A provisional customer portal at `/portal` uses the existing User login. Access is a `customer_memberships` row, not a JSON list and not a global role alone. A **Klantbeheerder** sees the customer's active service sites and its service requests. A **Melder** sees only explicitly linked sites and requests that user submitted. Portal responses omit internal notes, work orders, assignments, materials and attachments. Submitted requests use the existing `SR-YYYY-000001` numbering and channel `portal`, and appear in the internal Servicemeldingen queue. Linking a Work Order does not change the request status.
- Portal 2.0 is a presentation and intake increment on the same portal. Routes remain `/portal`, `/portal/meldingen`, `/portal/meldingen/nieuw` and `/portal/meldingen/:id`. `GET /api/v1/portal/summary` returns scoped counts, recent requests and published updates. Customers can choose provisional request types `fault`, `maintenance` or `general`. Optional `preferred_service_date` and `preferred_time_window` (`morning`, `afternoon`, `evening`, `flexible`) record a preference only. Hanab still confirms planning. A maintenance request remains a Service Request, not a Planned Maintenance record, and does not create a Work Order or Service Visit. Demo memberships stay manual. D-01 and D-05 remain open.
- The customer portal shell reuses the shared Hanab sidebar, including collapse and the decorative wave, with a blue portal theme. Internal Field Service and Smoelenboek keep the existing red sidebar. Portal navigation only lists implemented routes: Overzicht, Mijn meldingen, Mijn locaties, and Help & ondersteuning. Nieuwe aanvraag is a primary action, not a sidebar item. `GET /api/v1/portal/me` also returns the customer's recorded email and phone when those fields exist. The portal still does not show Work Orders, visits, planned maintenance, documents, internal messages, employee contacts or attachments. A planned-visit KPI and a customer maintenance calendar are therefore omitted until a customer-visible visit API exists.
- Customer request creation is a three-step wizard at `/portal/meldingen/nieuw`. Successful submission opens `/portal/meldingen/:id/ingediend` with the backend reference. Portal request attachments, urgency and technical trade categories are not supported by the current portal API and are therefore omitted from the form.
- Field Service 1.6 verified the existing customer-to-execution path without adding a new subsystem. Successful portal submission opens the new request and shows the generated reference. The internal request shows type, preferred date and time window, plus the note that Hanab confirms actual planning. Linking a Work Order, scheduling a visit and completing the Work Order do not change request status and do not publish a customer update. The Work Order links back to the originating request. Published updates appear in the portal in chronological order. The repeatable demonstration sequence is in `demo-customer-to-execution.md`.
- Customer-visible updates are stored in `service_request_customer_updates`, separate from internal notes and the Spatie activity log. An authorized internal user publishes a message with `POST /api/v1/service-requests/{id}/customer-updates` and the permission `publish service request updates`. The portal shows only the message and publication time for requests the user may already view. Publishing does not change Service Request or Work Order status. Direct publication without review is a prototype choice, not confirmed Hanab policy.
- Contracts, projects, drag-and-drop dispatch, inventory, SLA engine, customer invitations and automated maintenance generation are not implemented.

## Recommended implementation sequence (subject to approval)
1. Confirm common vocabulary and real intake workflow with service coordinator and technician. Keep decisions in `open-decisions.md`.
2. Implement **Service Request + internal intake queue**, independent of a customer portal; ensure requests can be resolved without a Work Order and work orders can still be created directly.
3. Link Service Request to resulting Work Orders as needed; don't assume one-to-one until Hanab confirms cardinality.
4. Add minimal customer-facing intake and status view only once external roles, site-scoped authorization and reporter permissions are defined.
5. Expand preventive maintenance, emergency escalation, approvals and reporting in small separate increments after workflow validation.

## Working method
1. Choose a single workflow file. Mark the scope and outstanding decisions.
2. Confirm business rules with Hanab; record date, decision-maker and decision in `open-decisions.md`.
3. Write acceptance cases with normal, exception and permission paths.
4. Implement incrementally using existing domain and UI patterns.
5. Update the workflow status and link the code/test evidence in this document in the same commit.
6. In Cursor prompts, explicitly tell the agent to read `docs/field-service/README.md`, the selected workflow and `docs/field-service/open-decisions.md` **before** changing code.
7. In ChatGPT, attach the updated files to the Hanab Project or paste the relevant updated section for continuity. ChatGPT does not automatically see Git repository changes.

## Suggested Cursor prompt to begin any workflow
> Read `docs/field-service/README.md`, `docs/field-service/open-decisions.md`, and `docs/field-service/workflows/WF-FILE.md`. Inspect current Hanab code and implement only the smallest approved increment. Do not assume proposed business rules are approved. Preserve WorkOrder vs ServiceVisit separation and the existing Spatie/Laravel/Vue architecture. After implementation, update the workflow document and report remaining decisions, tests and status.
