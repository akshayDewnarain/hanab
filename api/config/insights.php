<?php

return [

    /*
    | The planner stays off until the driver is http and a URL is set.
    | OpenAI Chat Completions uses
    | https://api.openai.com/v1/chat/completions and a model name such as
    | gpt-4.1-mini. The key is a bearer token. It is not sent to the browser
    | and it is not written to the insight log. The model receives the
    | question and the semantic registry, not employee rows or SQL access.
    */
    'model' => [
        'enabled' => env('INSIGHTS_MODEL_DRIVER', 'none') === 'http',
        'driver' => env('INSIGHTS_MODEL_DRIVER', 'none'),
        'url' => env('INSIGHTS_MODEL_URL'),
        'key' => env('INSIGHTS_MODEL_KEY'),
        'name' => env('INSIGHTS_MODEL_NAME', ''),
        'timeout' => (int) env('INSIGHTS_MODEL_TIMEOUT', 8),
    ],

    'interpreter_version' => 'insights-1',

    /*
    | Diagnostic mode stores a sanitized model exchange for a short time.
    | It stays off unless this flag is true. Traces are visible only to a
    | super-admin, and they are removed after the retention window.
    */
    'diagnostics' => filter_var(env('INSIGHTS_DIAGNOSTICS', false), FILTER_VALIDATE_BOOL),
    'trace_retention_days' => max(1, (int) env('INSIGHTS_TRACE_RETENTION_DAYS', 14)),

    /*
    | One schema repair of an invalid model plan. Authorization and execution
    | failures are never sent back to the model. Set this to false to stop
    | the extra call.
    */
    'plan_repair' => filter_var(env('INSIGHTS_PLAN_REPAIR', true), FILTER_VALIDATE_BOOL),

    /*
    | Ordinary prompt history. Saved dashboards keep their own definition and
    | are not deleted with these rows. 0 keeps history until it is removed
    | by hand. Diagnostic traces keep their own, shorter retention.
    */
    'history_retention_days' => max(0, (int) env('INSIGHTS_HISTORY_RETENTION_DAYS', 90)),

];
