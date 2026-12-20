# Field Service 1.6 — Customer-to-execution demonstration

**Updated:** 2026-12-20  
**Purpose:** Repeatable local demonstration of the existing customer portal and Field Service flow.  
**Credentials:** Use the locally provisioned demo accounts. Do not store passwords in this document.  
**Portal sign-in:** On a demo environment, portal-only accounts can sign in with the password only while `PORTAL_TWO_FACTOR_BYPASS=true`. Internal accounts still need an authenticator, except for the localhost bypass. Production ignores the portal bypass.

This sequence uses fictional Rivierenstad records. Leave earlier demonstration records unchanged, including SR-2026-000005, SR-2026-000006, SR-2026-000007 and WO-2026-000013 / WO-2026-000014.

## Accounts

| Role | Account | What this account can see |
|---|---|---|
| Customer Manager | `klantbeheerder@rivierenstad.example.test` (Noor van Dijk) | Both Rivierenstad sites and the customer's portal requests |
| Reporter | `melder.westpoort@rivierenstad.example.test` (Lars Bakker) | Only Kantoorgebouw Westpoort and requests this user submitted |
| Reporter | `melder.rijnpark@rivierenstad.example.test` (Mila Hendriks) | Only Bedrijfsgebouw Rijnpark and requests this user submitted |
| Other customer manager | `klantbeheerder@havenstad.example.test` (Peter de Graaf) | Havenstad sites only; Rivierenstad requests stay hidden |
| Internal Hanab employee | `admin@hanab.test` (Sara de Vries) | Servicemeldingen, Work Orders, visits and the internal service report |

Sites: Kantoorgebouw Westpoort and Bedrijfsgebouw Rijnpark.

## Scenario A — Maintenance request through execution

Use a new request. Do not reuse SR-2026-000008 if that record is already completed.

1. Sign in as the Customer Manager and open `/portal`.
2. Choose **Onderhoud aanvragen** (`/portal/meldingen/nieuw?type=maintenance`).
3. Select Bedrijfsgebouw Rijnpark. Enter a title, description, preferred date and time window. Review and submit.
4. Confirm that the portal opens the confirmation page, shows the backend `SR-YYYY-000001` reference, and labels the preferred date as a request rather than a confirmed appointment. **Bekijk melding** opens the authorized request detail.
5. Open **Mijn meldingen** (`/portal/meldingen`) and confirm the request is listed.
6. Sign out. Sign in as the internal employee and open `/admin/service-requests`.
7. Open the new request. Confirm type **Onderhoud aanvragen**, preferred date and time window. Take it into review.
8. Create a linked Work Order with **Werkopdracht aanmaken**. The request status stays **In behandeling**. No visit is created.
9. Open the Work Order from the request. Confirm the Work Order links back to the originating request.
10. On **Planning**, schedule a Service Visit on a date chosen by Hanab, assign an employee, then set the Work Order to planned.
11. Return to the request and publish a customer update with **Klantupdate publiceren**.
12. Sign in again as the Customer Manager. Open the request and confirm the published update. Internal notes, employee details, Work Orders and attachments stay hidden.
13. Sign in as the internal employee. Start and complete the visit, then complete the Work Order explicitly with a resolution.
14. Open **Servicerapport** and use **Rapport afdrukken**. Completing the Work Order does not change the request status and does not publish a customer update.

Verified 1.6 records from this increment:

- SR-2026-000008 → WO-2026-000015, visit on 24 December 2026, published update, completed Work Order, request still **In behandeling**.
- SR-2026-000009 remains **Nieuw** and was used only to confirm that submission opens the new request.

## Scenario B — Reporter with one service site

1. Sign in as the Reporter and open `/portal`.
2. Confirm the dashboard shows one service site.
3. Open **Nieuwe aanvraag** and confirm that only Kantoorgebouw Westpoort is available.
4. Open `/portal/meldingen` and confirm that only this reporter's own requests are listed. SR-2026-000006 is visible. Manager requests such as SR-2026-000008 are not.
5. Opening `/portal/meldingen/8` shows that the request is not available.
6. Opening `/admin` returns the portal user to `/portal`.

## Direct routes

| Step | Route |
|---|---|
| Portal home | `/portal` |
| Request list | `/portal/meldingen` |
| New maintenance request | `/portal/meldingen/nieuw?type=maintenance` |
| New fault request | `/portal/meldingen/nieuw?type=fault` |
| Internal queue | `/admin/service-requests` |
| Work Orders | `/admin/work-orders` |

## Known limitations

- Demo memberships are created manually. There is no invitation or public registration flow.
- Request types, preferred date and time window are provisional. A preferred date is not a confirmed appointment and does not create a visit.
- Linking or completing a Work Order does not change Service Request status.
- Customer updates appear only after an internal user publishes them. Work Order events are not published automatically. There is no email or SMS.
- The portal does not show Work Orders, visits, reports, internal notes, employee contact details or attachments.
- Work Order source has no portal value. The operator chooses an existing source when creating the linked order.
- The internal service report is not published to the customer.
- D-01, D-05 and D-27 remain open.
