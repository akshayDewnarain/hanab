# Hanab workspaces

**Status:** provisional navigation layer. It does not change Field Service or Smoelenboek business workflows.

## Registry

Workspaces are defined once in `app/src/modules/workspaces/registry.ts`.

| ID | Permission | Landing | Navigation |
|---|---|---|---|
| `smoelenboek` | `access smoelenboek` | `/admin/employees` | Existing employee, organisation, skills, certificates and messages pages |
| `field-service` | `access field service` | `/admin/field-service/dashboard` | Personal or general dashboard, work orders, service requests, planned maintenance, customers and service sites |

AI Insights stays the existing `/admin/insights` destination for super-admins. It is an extra card on the module overview, not a third workspace.

## Module access and resource permissions

Module access decides whether a user may enter a workspace. Resource permissions still decide what they can do inside it. A user can have `access field service` and `view work_orders` without `create work_orders`.

`access smoelenboek` does not grant Field Service. `access field service` does not grant the employee directory. `GET /api/v1/employees` remains available to a Field Service user who also has `view employees`, so visit assignment can list names. Employee profiles, the organogram, expertise search and organisation administration require `access smoelenboek`.

Super-admin keeps the existing Gate bypass and receives both module IDs.

## Landing

- Portal-only users still land on `/portal`.
- One workspace lands directly in that workspace.
- Two workspaces land on `/modules`.
- No workspace lands on `/access-denied`.

`/modules` redirects away when the user has fewer than two workspaces. Existing URLs are unchanged. The active sidebar comes from the current path, including refresh and browser history.

## Switching and global features

Users with both workspaces see a switcher under the Hanab logo and an **Alle modules** item. One workspace shows a static label and no switcher. Switching only changes the route. Help, settings and logout stay in the sidebar footer. Colleague search is shown only with Smoelenboek access.

Recent pages are stored in the browser per user id as route paths. Quick actions link to existing list pages and only appear with the matching create permission.

After login, a safe internal `redirect` query is restored when the user may open that path. Unauthorized destinations still fall through the workspace guard.

## Existing roles

Migration `2026_12_18_220000_backfill_workspace_permissions` grants `access smoelenboek` to roles and users that already have employee-directory permissions, and `access field service` to roles and users that already have Field Service permissions. Portal roles that only have `access customer portal` are left unchanged. Local demo admin access is refreshed by `DemoAccessSeeder`, which already syncs operational permissions.

## Adding a workspace

Add the permission, a registry entry with landing route and navigation items, path prefixes in `workspaceForPath`, and backend `workspace:{id}` middleware on that workspace's APIs. Do not rename existing URLs.

## Tests

`api/tests/Feature/Auth/WorkspaceAccessTest.php` covers module lists, cross-workspace API denial, the employee lookup exception, super-admin and portal users.
