# Hanab demo data

Run the full demo seed with:

```bash
php artisan db:seed
```

This is safe to repeat. Existing demo records are reused. Production is skipped.

All demo accounts use the password `HanabDemo2026`.

| Role | Account | What to show |
|---|---|---|
| Field Service and Smoelenboek admin | `admin@hanab.test` | Dashboard, servicemeldingen, work orders, planning, employees |
| Technician | `medewerker@hanab.test` | Personal Field Service dashboard for Teun Smit |
| Planner | `planner@hanab.test` | Operational Field Service access |
| Super-admin | `agent@hanab.test` | Module overview, including AI Insights |
| Customer manager | `klantbeheerder@rivierenstad.example.test` | Portal for Rivierenstad Vastgoed B.V., both sites |
| Reporter | `melder.westpoort@rivierenstad.example.test` | Portal limited to Kantoorgebouw Westpoort and own requests |
| Reporter | `melder.rijnpark@rivierenstad.example.test` | Portal limited to Bedrijfsgebouw Rijnpark and own requests |
| Customer manager | `klantbeheerder@havenstad.example.test` | Portal for Havenstad Beheer B.V., used to check customer isolation |
| Reporter | `melder.maasvlakte@havenstad.example.test` | Portal limited to Magazijn Maasvlakte and own requests |

The seed includes employees, customers, service sites, service requests, work orders, visits, planned maintenance, portal updates, knowledge articles, help guides and messages.
