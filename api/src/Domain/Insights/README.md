# Insights

Hanab's first InteractiveDashboard slice. A Dutch question becomes a validated query, a normalized dataset, and a dashboard description. The page renders that description. No model is called in this version.

`SemanticRegistry` lists employees, skills, certificates, roles, and locations, plus the words a question may use. Personal email, personal phone, and date of birth are not in the registry.

`QueryValidator` accepts only whitelisted resources, fields, operators, and relation filters. Several conditions on one relation apply to the same related record. `HanabQueryEngine` runs the query with parameter binding and the same active-employee rule as the directory. Counts use the full permitted set, not the current page.

`DutchQuestionInterpreter` is a fast path for a few exact Dutch sentences. `SemanticQuestionInterpreter` then reads the registry: an overview of colleagues needs no skill or location, and the same intent is recognized in Dutch or English. A named skill or certificate is still required when the question is about one. Expiry dates and hidden fields are not queried. A question that names neither a workforce concept nor a supported filter stays unsupported.

`INSIGHTS_MODEL_DRIVER=http` is a third step, only when a URL is configured. It receives the question and the registry, not employee rows, credentials, or SQL access. The driver stays `none` by default so workforce questions are not sent to an external provider. One invalid reply can be repaired. The validator still rejects the result before the query engine runs.

`DashboardComposer` chooses a KPI, a bar chart, and a table from registered types. `DashboardValidator` rejects unknown components. The Vue page only renders those types.

A follow-up such as "Alleen uit Utrecht", "Verdeel ze per functie", or "Toon dit als grafiek" revises the current query and runs it again. The model is not used for that revision. An unrecognized follow-up leaves the previous result in place.

The last validated query is stored for the signed-in user, without the result rows. Opening the page runs that query again under the current permissions. A follow-up that names an older revision is refused. Reset deletes the stored query.

Insights is experimental. Every endpoint requires the super-admin role. Inactive employees still require `update employees`. Endpoints: `POST /api/v1/insights/ask` and `POST /api/v1/insights/query`, limited to 20 requests a minute. Logs store the request id, user id, status, operation, duration, and result count.
