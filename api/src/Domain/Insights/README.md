# Insights

Hanab's InteractiveDashboard. A question becomes a validated dashboard plan: named queries, registered components, and spans on a 12-column grid. The page renders that plan. Dataset values are filled by the query engine after validation.

`SemanticRegistry` lists employees, skills, certificates, roles, and locations, plus the words a question may use. Personal email, personal phone, and date of birth are not in the registry.

`QueryValidator` accepts only whitelisted resources, fields, operators, and relation filters. Several conditions on one relation apply to the same related record. `HanabQueryEngine` runs the query with parameter binding and the same active-employee rule as the directory. Counts use the full permitted set, not the current page.

When `INSIGHTS_MODEL_DRIVER=http` and a URL is configured, `DashboardPlanner` is the primary planner. It receives the question, the semantic registry, and the component catalog. It does not receive employee rows, credentials, or SQL access. The reply is a `DashboardPlan`: a title, named `QueryDefinition`s, and ordered components (`kpi`, `bar`, `table`) with spans from 1 to 12. One invalid reply can be repaired. `DashboardPlanValidator` rejects the plan before any query runs, and checks dataset bindings again after execution. `QueryRunner` executes each distinct query once. Components may share a query. A follow-up receives the current plan and may revise it. A layout-only revision reuses the previous result for that user. An explicit unsupported or unavailable reply is returned as-is. If the model cannot be reached, the deterministic interpreters answer and the response is marked `PLANNER_UNAVAILABLE`.

The HTTP driver uses the OpenAI Chat Completions shape. Set `INSIGHTS_MODEL_URL` to `https://api.openai.com/v1/chat/completions`, `INSIGHTS_MODEL_NAME` to the model (for example `gpt-4.1-mini`), and `INSIGHTS_MODEL_TIMEOUT` in seconds. The key is sent only as an `Authorization: Bearer` header. A configured model name adds `model`, `messages`, and `response_format` set to a JSON object. The reply is read from `choices[0].message.content`. `DashboardPlanValidator` and `QueryValidator` still accept or reject that reply. An HTTP error from the provider is `MODEL_PROVIDER_ERROR` and is not treated as an unsupported question. The key is not included in the dashboard response or the insight log.

`DutchQuestionInterpreter` and `SemanticQuestionInterpreter` remain the path when the model is off, and the fallback when the planner cannot be reached. `DashboardComposer` then keeps its fixed KPI, bar, and table composition. A follow-up such as "Alleen uit Utrecht" revises that single query. An unrecognized follow-up leaves the previous result in place.

A planned dashboard stores the plan. A fallback dashboard stores the single query. Opening the page runs the saved definition again under the current permissions. Reset deletes the stored dashboard.

Every ask and follow-up also writes a `dashboard_runs` row: the prompt, interpreter, status, duration, and the validated query or plan. Employee rows are not stored. A follow-up keeps `parent_run_id` and the same `session_id`. Feedback and saved dashboards point at that run. Reopening a saved dashboard validates the stored definition and executes it again under the current permissions.

`INSIGHTS_DIAGNOSTICS=true` also stores a sanitized model exchange in `dashboard_ai_traces` until `INSIGHTS_TRACE_RETENTION_DAYS` (14 by default). The trace keeps the question, the plan, and the reply text. It does not keep the API key, the provider error body, or the semantic registry. With the flag off, those rows are not written and the diagnostics API does not return them. Both the history API and the diagnostics API require the super-admin role. History returns only the signed-in user's runs.

Insights is experimental. Every endpoint requires the super-admin role. Inactive employees still require `update employees`. Endpoints: `POST /api/v1/insights/ask`, `POST /api/v1/insights/follow-up`, and `POST /api/v1/insights/query`, limited to 20 requests a minute. The application log stores the request id, user id, status, operation, duration, and result count.

`INSIGHTS_PLAN_REPAIR=true` allows one correction when a model plan fails schema validation. The repaired plan is validated and authorized again. Authorization failures and execution failures are not sent back to the model. The run stores whether repair was attempted, whether it succeeded, the extra duration, and the first validation tokens.

Prompt history is kept for `INSIGHTS_HISTORY_RETENTION_DAYS` (90 by default). `0` disables deletion. The daily scheduler runs `insights:prune-history` at 03:10. Deleted runs are counted into `dashboard_run_daily_stats` without the prompt text. Feedback and diagnostic traces cascade with the run. A saved dashboard stores its own validated definition, and its link to the run is cleared rather than deleting the dashboard. Diagnostic traces still expire after `INSIGHTS_TRACE_RETENTION_DAYS` (14).

## Production migration

Do not run this from a development machine against production. In the deployment environment, after the release is on the server:

```bash
php artisan migrate:status
php artisan migrate --force
```

The insights migrations are additive:

- `2026_12_14_120000_add_datasets_to_insight_states_table` adds a nullable JSON column.
- `2026_12_16_120000_create_dashboard_observability_tables` creates the run, trace, feedback, and saved-dashboard tables. Saved dashboards reference a run with `nullOnDelete`.
- `2026_12_16_180000_add_dashboard_run_quality_columns` adds repair columns with defaults and creates the daily counts table.

Existing dashboard rows stay in place. Rolling back the quality migration drops the repair columns and the daily counts. Rolling back the observability migration deletes prompt history and saved dashboards, so leave that migration applied once it has data.

The scheduler must be running (`php artisan schedule:run` every minute) before the 90-day cleanup deletes anything. Set `INSIGHTS_HISTORY_RETENTION_DAYS=0` to keep raw prompts. Leave `INSIGHTS_DIAGNOSTICS=false` unless a super-admin needs sanitized traces.

After deployment, check:

- A successful dashboard question creates a `dashboard_runs` row.
- An invalid question is stored with its error code and no employee rows.
- A follow-up stores `parent_run_id`.
- Saving a dashboard still opens after the source run is outside the retention window.
- AI Insights shows the stored executions, repair outcome, and refinement changes.
- A colleague receives 403 on the diagnostics endpoints.
- With diagnostics off, the detail view does not include a model trace.
