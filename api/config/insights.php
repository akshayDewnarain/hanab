<?php

return [

    /*
    | The model is off until a driver and URL are configured. Recognized Dutch
    | questions never reach it. A configured model receives the question and the
    | semantic registry, not employee rows, credentials, or SQL access.
    */
    'model' => [
        'enabled' => env('INSIGHTS_MODEL_DRIVER', 'none') === 'http',
        'driver' => env('INSIGHTS_MODEL_DRIVER', 'none'),
        'url' => env('INSIGHTS_MODEL_URL'),
        'key' => env('INSIGHTS_MODEL_KEY'),
        'timeout' => (int) env('INSIGHTS_MODEL_TIMEOUT', 8),
    ],

];
