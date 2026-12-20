# Hanab Field Service — Open Product Decisions

**Version:** 0.1 — unconfirmed; never infer approval from this document.  
**Updated:** 2026-12-19

| ID | Exact decision required | Affects | State |
|---|---|---|---|
| D-01 | Who can submit a service request: contractual customer contact, tenant, building user or others? | WF-01, customer portal | Open |
| D-02 | Who triages incoming requests: service desk, planner, contract manager? | WF-01, WF-03 | Open |
| D-03 | Must each request be linked to a contract or project, or only customer + site? | WF-01, WF-02, WF-04 | Open |
| D-04 | Is one request allowed to generate several work orders? Can multiple reports be merged? | WF-01 | Open |
| D-05 | What do customers see, and who can approve additional costs? | WF-01, WF-04, WF-06 | Open |
| D-06 | How are planned-maintenance schedules maintained and who triggers execution? | WF-02 | Open |
| D-07 | What are emergency priority and escalation criteria, particularly outside office hours? | WF-03 | Open |
| D-08 | When is extra work covered versus requiring approval, quotation or project? | WF-04 | Open |
| D-09 | May a work order close with future visits still scheduled? (Currently **yes**.) | WF-05, WF-06 | Open |
| D-10 | Should completion of final visit prompt (but never automatically perform) Work Order completion? | WF-06 | Open |
| D-11 | Who may mark a Work Order complete, and is customer approval/sign-off needed? | WF-06 | Open |
| D-12 | Should field technicians have access only to assigned work, or org-wide permissions? | All | Open |
| D-13 | Should service-site selection filter to customer? | All intake/create | Open |
| D-14 | Can open Work Orders be edited from detail, and which fields may change after planning? | All | Open |
| D-15 | Who may accept an assignment? Must it be accepted before visiting? | WF-05 | Open |
| D-16 | Are Work Order types, assignment roles and statuses the actual Hanab terms? | All | Open |
| D-17 | Who owns preventive maintenance planning at Hanab? | WF-02 | Open |
| D-18 | Does every planned activity belong to a maintenance contract? | WF-02 | Open |
| D-19 | Is maintenance planned per building, installation, contract or project? | WF-02 | Open |
| D-20 | What determines the maintenance interval? | WF-02 | Open |
| D-21 | Can one planned activity generate multiple Work Orders? | WF-02 | Open |
| D-22 | Who decides when a planned activity becomes a Work Order? | WF-02 | Open |
| D-23 | Does moving a planned date require notification or approval? | WF-02 | Open |
| D-24 | What happens when scheduled maintenance is not performed? | WF-02 | Open |
| D-25 | Which information must appear on Hanab's official customer-facing service report, and which recorded fields must stay internal? | WF-06 | Open |
| D-26 | May employee assignments be removed after a Service Visit is completed or cancelled? | WF-05 | Open |
| D-27 | Who may publish customer-facing updates, and must messages undergo review before publication? | WF-01, customer portal | Open |

## Implementation note — WF-01 internal intake

This is not a Hanab decision. The internal intake increment was built without closing the open items below.

- **Provisional behavior:** authenticated Hanab users register requests. Permissions gate review, resolution and linking. No contract, project, portal or job title is required. Status values `new`, `in_review` and `handled` are provisional. One create-and-link action is shown; the link table does not enforce one-to-one.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-01, D-02, D-03, D-04, D-05, D-12, D-13, and the other rows in the table above.

## Implementation note — WF-02 manual planning

This is not a Hanab decision. The manual planning increment was built without closing the open items below.

- **Provisional behavior:** authenticated Hanab users register one planned maintenance occurrence for a customer and required service site. No contract, project or asset is required. The planned date is stored on the planned record and copied to Work Order `due_date` when a Work Order is created from it. One create-and-link action is shown; the link table does not enforce one-to-one. Linking does not create a Service Visit.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-03, D-06, D-09, D-11, D-12, D-13, D-14, D-15, D-16, D-17, D-18, D-19, D-20, D-21, D-22, D-23, D-24, and the other rows in the table above.

## Implementation note — WF-03 manual emergency handling

This is not a Hanab decision. The manual emergency increment was built without closing the open items below.

- **Provisional behavior:** authenticated Hanab users register a telephone Service Request and may explicitly create an urgent Work Order from it. Priority is not inferred from the channel. Existing permissions gate viewing, creating, visiting, assigning and completing. No SLA, notification, on-call roster or dispatch is applied. A Work Order can still be completed while a later visit remains scheduled, matching current behavior.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-02, D-07, D-09, D-11, D-12, and the other rows in the table above.

## Implementation note — WF-04 findings registration

This is not a Hanab decision. The findings increment was built without closing the open items below.

- **Provisional behavior:** authenticated Hanab users with `manage work order findings` can register a finding on an open Work Order, optionally linked to a visit of that order. The finding stays visible to users who can view the Work Order. No approval, quotation, price, contract coverage or follow-up Work Order is created. D-08 remains unanswered.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-03, D-05, D-08, D-11, D-12, D-14, and the other rows in the table above.

## Implementation note — WF-05 follow-up visits

This is not a Hanab decision. The follow-up visit increment was verified without closing the open items below.

- **Provisional behavior:** an authorized user can schedule another Service Visit on an open Work Order, assign different employees, and keep findings, tasks and materials on the visit where they were recorded. Completing a visit does not complete the Work Order. A Work Order can still be completed while a later visit remains scheduled. No completion prompt, assigned-only access or assignment acceptance was added.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-09, D-10, D-12, D-15, D-16, D-26, and the other rows in the table above.

## Implementation note — WF-06 internal service report

This is not a Hanab decision. The internal report increment was built without closing the open items below.

- **Provisional behavior:** a user who can view a Work Order can open a read-only service report and print it in the browser. The report uses data already stored on the Work Order. It distinguishes a draft, a completed order and a cancelled order. It does not approve, sign, publish or send the report. A Work Order can still be completed while a later visit remains scheduled.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-05, D-09, D-10, D-11, D-12, D-16, D-25, D-26, and the other rows in the table above.

## Implementation note — visit-specific materials

This is not a Hanab decision. The material form now exposes the existing optional visit association. Assignment history after visit closure was not changed.

- **Provisional behavior:** an authorized user can record a material on an open Work Order with no visit, or with a visit that belongs to that Work Order. The default remains no visit. The service report groups materials by the stored visit. Removing an employee assignment stays hidden in the interface after a visit is completed or cancelled, while the API still allows removal while the Work Order is open. D-26 records that discrepancy.
- **Demonstration check:** existing isolated records for WF-01 through WF-06 were opened without changing them. A new record, WO-2026-000012, recorded two visits, a visit finding, visit-specific materials and one general material, then was completed explicitly. The printed report kept those associations. Tests: `MaterialVisitTest` plus the existing Field Service suites, 37 passed, 884 assertions.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-05, D-09, D-11, D-12, D-15, D-25, D-26, and the other rows in the table above.

## Implementation note — provisional customer portal

This is not a Hanab decision. The portal prototype was built without closing the open items below.

- **Provisional behavior:** an external User can belong to one Customer through `customer_memberships`. Access level is `customer_manager` or `reporter`. Reporter sites are stored in `customer_membership_service_site` and must belong to that Customer. The portal reuses login, Service Request numbering and `CreateServiceRequestAction`. It does not publish Work Orders, reports or internal notes. D-01 and D-05 remain unanswered.
- **Demonstration check:** fictional users for Rivierenstad Vastgoed B.V. submitted SR-2026-000005. Internal review created WO-2026-000013 and a visit. The portal still showed intake status **In behandeling**. Tests: Field Service suite including `CustomerPortalTest`, 40 passed, 958 assertions.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-01, D-05, and the other rows in the table above.

## Implementation note — provisional customer updates

This is not a Hanab decision. Customer-visible updates were added without closing D-01, D-05 or D-27.

- **Provisional behavior:** an internal user with `publish service request updates` can publish a message on an existing Service Request. The message is stored in `service_request_customer_updates` and shown in the portal only for requests that user may already view. Portal responses include the message and publication time. They omit the author, internal notes, Work Orders and activity events. Publishing does not change request or Work Order status. Messages cannot be edited or deleted in this increment. Direct publication without review is a prototype choice.
- **Demonstration check:** the fictional reporter submitted SR-2026-000006. Internal review created WO-2026-000014 and a planned visit. Two updates were published: “Uw melding is in behandeling genomen.” and “Er is een bezoek gepland.” The reporter and the customer manager both saw those messages in that order. The request stayed **In behandeling**. SR-2026-000005 and the earlier Work Orders were left unchanged. Tests: Field Service suite including `CustomerUpdateTest`, 41 passed, 994 assertions.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-01, D-05, D-27, and the other rows in the table above.

## Implementation note — provisional customer portal 2.0

This is not a Hanab decision. The portal presentation and intake fields were added without closing D-01 or D-05.

- **Provisional behavior:** the existing `/portal` experience was restyled. Customers can choose provisional request types `fault`, `maintenance` or `general` and optionally record `preferred_service_date` and `preferred_time_window`. Those values stay on the Service Request. They do not create a Work Order, Planned Maintenance record or Service Visit. `GET /api/v1/portal/summary` returns only records the membership may already view. Demo accounts remain manually provisioned. There is no invitation, registration or live scheduling flow.
- **Demonstration check:** the fictional customer manager submitted SR-2026-000007 as a maintenance request with preferred date 22 December 2026 and morning window. The internal intake showed those values, channel `portal` and status **Nieuw**. No Work Order was created. The reporter still saw only SR-2026-000006 and Westpoort. Tests: Field Service suite including `CustomerPortalTest`, 42 passed, 1046 assertions.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-01, D-05, D-27, and the other rows in the table above.

## Implementation note — customer portal shell and dashboard

This is not a Hanab decision. The customer portal presentation was aligned with the shared Hanab shell without changing customer isolation or intake rules. D-01 and D-05 stay open.

- **Provisional behavior:** The portal reuses the shared Hanab sidebar, including collapse and the decorative wave, with a blue theme. Internal workspaces keep the red sidebar. Navigation only includes implemented portal routes. `GET /api/v1/portal/me` returns the customer's recorded email and phone when present. Planned visits, a customer maintenance calendar, documents and portal messages are omitted because those records are not customer-visible in the current portal API. Request creation uses the existing `fault`, `maintenance` and `general` types. Attachments, urgency and technical trade categories are omitted because the portal create API does not accept them.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-01, D-05, D-27, and the other rows in the table above.

## Implementation note — Field Service 1.6 customer-to-execution demonstration

This is not a Hanab decision. The existing portal and Field Service screens were verified and only confirmed navigation or labelling gaps were corrected. D-01 and D-05 stay open.

- **Provisional behavior:** successful portal submission opens the new request and shows the generated reference. Preferred dates remain requests, not confirmed appointments, and are labelled that way in the portal and internal intake. Linking a Work Order, planning a visit, publishing an update and completing the Work Order do not change request status. Customer updates stay explicitly published. No visit, appointment, email, SMS or report publication is created automatically.
- **Demonstration check:** the fictional customer manager submitted SR-2026-000008 for Bedrijfsgebouw Rijnpark. Internal review created WO-2026-000015, planned a visit on 24 December 2026, assigned Milan de Boer, published one customer update and completed the Work Order. The portal showed the update and hid the internal note. The reporter still saw only Westpoort and SR-2026-000006. SR-2026-000009 confirmed that submission opens the new request. Earlier records SR-2026-000005 through SR-2026-000007 were left unchanged. Tests: Field Service suite, 42 passed, 1046 assertions. Sequence: `demo-customer-to-execution.md`.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-01, D-05, D-27, and the other rows in the table above. Additional unresolved points from this demonstration: whether completing a Work Order should later prompt request handling; whether Work Order source should include the customer portal; whether a preferred date should be copied onto the Work Order.

## Implementation note — Maintenance Calendar 1.0

This is not a Hanab decision. The calendar is a read-only overview of existing Service Visits. D-06, D-12, D-13, D-17, D-19, D-20, D-21, D-23 and D-24 stay open.

- **Provisional behavior:** Onderhoudsplanning opens a week calendar grouped by Employee. Appointments come from Service Visits on Work Orders linked to Planned Maintenance. Unassigned visits appear under **Nog toe te wijzen**. Maintenance without a scheduled, in-progress or completed visit appears under **Niet ingepland**. Creating Planned Maintenance, linking a Work Order, scheduling a visit and assigning employees still use the existing screens. The calendar does not drag visits, match technicians or generate recurrence. On this calendar only, the service-site filter follows the selected customer.
- **Demonstration check:** existing Rivierenstad and WF records were left unchanged. The week of 21 December 2026 showed WO-2026-000008 as an unassigned in-progress visit. WF03 remained in the unplanned panel because its Work Order has no visit. Tests: Field Service suite including `PlannedMaintenanceCalendarTest`, 50 passed, 1198 assertions.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-06, D-12, D-13, D-17, D-19, D-20, D-21, D-23, D-24, and the other rows in the table above.

## Implementation note — Maintenance Calendar 2.0

This is not a Hanab decision. Calendar 2.0 changes layout and presentation only. The calendar remains a read-only overview of existing Service Visits. D-06, D-12, D-13, D-17, D-19, D-20, D-21, D-23 and D-24 stay open.

- **Provisional behavior:** Week columns keep an equal minimum width and the grid scrolls horizontally when the viewport is too narrow. The employee column stays visible. Status colours follow recorded Service Visit statuses: scheduled, in progress, completed and cancelled. Unassigned visits stay under **Nog toe te wijzen**. Unplanned maintenance stays in **Niet ingepland**. The calendar still does not drag visits, assign employees or rewrite planned dates.
- **Demonstration check:** dummy Field Service visits remained visible on the week of 14 December 2026. Filtering to Fleur Brouwer reduced the grid to that employee. **Plannen** opened the existing Work Order planning tab. Tests: Field Service suite, 50 passed, 1198 assertions.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-06, D-12, D-13, D-17, D-19, D-20, D-21, D-23, D-24, and the other rows in the table above.

## Implementation note — Mijn Werkdashboard 1.0

This is not a Hanab decision. The personal dashboard was added without closing D-12 or D-15.

- **Provisional behavior:** Field Service landing is `/admin/field-service/dashboard`. A linked Employee keeps the personal dashboard. A User without an Employee sees the permission-scoped general overview. Assignments with `removed_at` are excluded. Organization-wide Work Order list access is unchanged. Missing Employee linkage is not treated as coordinator access. Tasks remain Work Order tasks, not personal assignments. Quick actions open existing Work Order tabs or list pages. The attention panel uses only recorded visits and open tasks.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-12, D-15, and the other rows in the table above.

## Implementation note — Dashboard 1.1

This is not a Hanab decision. The Field Service dashboard now chooses a personal or general presentation from Employee linkage. D-12 and D-15 stay open.

- **Provisional behavior:** A User with a linked Employee still sees **Mijn werk**. A User without an Employee sees **Algemeen overzicht** for Work Orders, visits, assignments and activity they may already view. Missing Employee linkage does not grant coordinator access. General KPIs count open Work Orders, scheduled visits in the next seven Amsterdam days, scheduled visits without an active assignment, and visits completed this Amsterdam week by `actual_end`. Planned Maintenance dates are not used as confirmed appointments.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-12, D-15, and the other rows in the table above.

## Implementation note — Dashboard 1.2

This is not a Hanab decision. The Field Service dashboard presentation was tightened without changing authorization or KPI definitions. D-12 and D-15 stay open.

- **Provisional behavior:** The general overview keeps the existing greeting hero and adds a compact missing-Employee notice, stronger KPI cards, a three-column main grid, and a right-rail unassigned-visit preview from existing scheduled visits without an active assignment. Preview limits are three upcoming visits, four open Work Orders, three unassigned visits, four recent assignments and four recent activity events. Work Order chips keep planned and in-progress records available to the preview. Unassigned preview prefers upcoming visits. Assignment rows show `assigned_at`. There is still no standalone activity or reports list.
- **Confirmed by:** not confirmed.
- **Confirmed on:** —
- **Still open:** D-12, D-15, and the other rows in the table above.

## Decision log template


### D-XX — Decision title
- **Decision:** Pending / Approved / Rejected / Superseded
- **Agreed behavior:**
- **Confirmed by (role):**
- **Confirmed on:**
- **Impacts workflows:**
- **Implementation notes / linked issue:**

Do not treat examples from demonstrations or public product pages as established internal Hanab procedures.
