# WF-06 — Afronding, rapportage & terugkoppeling

**Specification status:** Proposed workflow; operational details not confirmed by Hanab.  
**Version:** 0.2 | **Updated:** 2026-12-18  
**Implementation status:** Internal service report implemented. Customer publication, approval and signatures remain proposed.

## Purpose and trigger
A service visit has been performed and its work result must be reviewed and communicated.

## Actors (proposed, verify with Hanab)
Customer/contact or reporter as appropriate; service coordinator/desk; planner/contract manager; assigned technician(s). Not every actor applies to every step.

## Happy path now supported
1. Technician records visit outcome, completed tasks, consumed materials, findings and attachments on the existing Work Order.
2. Completing a visit leaves the Work Order independently controlled.
3. An authorized Hanab user opens **Servicerapport** on the Work Order detail page.
4. The report presents the recorded customer and site snapshot, visits, employees, tasks, materials, findings, attachments and resolution.
5. The user can print or save that view with the browser print dialog.
6. Completing the Work Order remains a separate explicit action. The report then shows **Werkopdracht afgerond**.

## Exceptions and alternative paths
- An open Work Order shows **Concept**. A cancelled Work Order shows **Geannuleerd**. Neither state invents a resolution.
- A scheduled visit stays visible after Work Order completion and is not described as performed (D-09).
- A task without a recorded completing Employee does not show an employee name.
- Materials without a visit stay in a separate group. The report does not guess which visit used them.
- Customer approval, signatures and external publication are not part of this report (D-05, D-11, D-25).

## Data and entities
Existing WorkOrder, ServiceVisit, VisitAssignment, WorkOrderTask, WorkOrderMaterial, WorkOrderFinding and private attachments. No report table, approval state or PDF file was added.

## Current implementation
- The report reads `GET /api/v1/work-orders/{id}`, which already requires `view work_orders`.
- The page is `app/src/pages/admin/detail-views/WorkOrderDetailPage.vue`, tab **Servicerapport**.
- **Rapport afdrukken** uses `window.print()` and print CSS. Sidebar, top bar, tabs and buttons are hidden. Attachment names are references; downloads stay on the existing authorized route.
- Completed orders use the stored customer and site snapshot. Planned and actual visit times stay separate. No prices, durations or signatures are calculated.
- Customer-facing reporting, approval and delivery remain proposed.

## Open decisions / blockers
D-05, D-09, D-10, D-11, D-12, D-16 and D-25 remain open.

## Acceptance scenarios verified
- Normal case: a completed two-visit repair shows both visits, their employees, a visit finding, a visit task, a visit material, an unassigned material and the Work Order resolution.
- Exception: a draft report says Concept and shows empty sections without inventing values. A cancelled report has no resolution or completion time. A completed order can still show a later scheduled visit.
- Security: a user with `view work_orders` can read the order and download an attachment. A colleague without that permission cannot. No public attachment URL is returned.
- History: completing a visit does not complete the Work Order. The existing activity events and Work Order number stay unchanged.

## Implementation increment
**This increment:** internal, read-only service report and browser printing. No customer portal, email, PDF service or approval workflow.

## Implementation log
- **Status:** Internal service-report presentation implemented and demonstrated on isolated record WO-2026-000011.
- **Decision references:** D-05, D-09, D-10, D-11, D-12, D-16 and D-25 remain unresolved in `../open-decisions.md`.
- **PR/commit:** —
- **Tests:** `ServiceReportTest` plus the existing Field Service suites: 35 passed, 835 assertions. Field Service 1.6 reopened the report on WO-2026-000015 after explicit completion; printing still uses the browser dialog. The linked request SR-2026-000008 stayed **In behandeling**.
- **Known limitations:** the material form can associate a new material with a visit. The report uses that stored association and does not infer a visit. The printed report is an internal overview, not an approved customer document. Official mandatory fields and disclosure rules are D-25.
