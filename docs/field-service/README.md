# Hanab Field Service — Workflow Blueprint

**Version:** 0.1 (proposed / not approved by Hanab)  
**Updated:** 2026-12-18  
**Owner:** C’est ça + Hanab (to confirm)  
**Purpose:** Versioned product discovery and implementation source of truth for Field Service.

## Status legend
- **Implemented** — supported in existing Hanab Field Service 1.0/1.1 (check current code before changing status).
- **Proposed** — suggested future flow; not yet approved or implemented.
- **Needs validation** — business policy, role, or wording requires confirmation with Hanab.
- **Blocked** — cannot implement without an explicit decision.

## Core principles
- A **Service Request (`Servicemelding`)** is a proposed intake record: customer-reported issue/question; it may be resolved without field work or lead to one or more work orders. **It does not exist in the described MVP yet.**
- A **Work Order (`Werkopdracht`)** is the lasting assignment. It may originate from a request, planned maintenance, internal observation, or optional project. It **must not** require a service request or project.
- A **Service Visit (`Servicebezoek`)** is a scheduled/performed execution of a work order: zero or many per work order.
- Many **Employees** may be assigned to one visit. `User` is for authentication, `Employee` for assignments.
- `Customer` (contractual client) and the human `Reporter` (melder) may differ; `ServiceSite` differs from employee office `Location`.
- Contract, project, asset register, customer portal, approvals, scheduling board and financial processing are **not implemented** just because they appear in these proposed workflows.
- Preserve existing Laravel Domain\FieldService, Application\API\FieldService and Vue/vue-ui architecture. No second workflow engine.

## Workflow index

| ID | Workflow | Trigger | State | Implementation dependency |
|---|---|---|---|---|
| WF-01 | Corrective maintenance / fault report | Customer or building user submits problem | Proposed intake, existing work-order execution | Service Request + internal intake; portal optional later |
| WF-02 | Preventive maintenance | Scheduled maintenance due | Demonstrable manually; scheduling trigger proposed | Eventually maintenance plans/contracts |
| WF-03 | Emergency breakdown | Critical fault by phone/emergency desk | Existing urgent-priority work order; escalation proposed | Confirm emergency policy and dispatch |
| WF-04 | Additional work / variation | Technician finding or customer request | Record notes/tasks possible; approval proposed | Confirm contract/quotation authority |
| WF-05 | Follow-up visits | First visit identifies unresolved work | **Core execution implemented** | None for manual additional visit |
| WF-06 | Completion, reporting and customer feedback | Visit/work completed | Core completion & attachments implemented; customer feedback proposed | Confirm approval/report publication rules |

## What exists today (based on Field Service 1.1 report)
- Customer, ServiceSite, WorkOrder (WO-YYYY sequence) and CRUD/list/detail/drawer.
- WorkOrder with distinct statuses, type, priority, source, requested/due dates, resolution, completion snapshot and activity log.
- Multiple visits per order; distinct planned and actual datetimes; visits with separate statuses.
- Multiple employee assignments per visit (lead, technician, inspector, assistant); assignment acceptance API exists, no button.
- Work-order tasks, planned/used materials, private attachments (10 MB allowlist), and activity history.
- Open decisions: who can edit; site dropdown filtering; technician assigned-only access; completion with later scheduled visits; acceptance requirement; terminology. Never silently change behavior.
- No Service Request, Customer Portal, contracts, projects, planning board, inventory, SLA engine or automated maintenance generation yet.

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
