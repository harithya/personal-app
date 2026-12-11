<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Gateway (GOWA)
    |--------------------------------------------------------------------------
    |
    | Client configuration for go-whatsapp-web-multidevice. The base URL points
    | to the GOWA server, while basic auth must match APP_BASIC_AUTH there.
    |
    */

    'base_url' => rtrim((string) env('GOWA_BASE_URL', 'http://127.0.0.1:3000'), '/'),

    'basic_auth' => env('GOWA_BASIC_AUTH'),

    'device_id' => env('GOWA_DEVICE_ID'),

    'timeout' => (int) env('GOWA_TIMEOUT', 15),

    /*
    | Public URL of this app's webhook endpoint, as reachable from the GOWA
    | server. It cannot be derived from APP_URL because that host is internal
    | to the app container.
    */
    'webhook_url' => env('GOWA_WEBHOOK_URL'),

    'webhook_secret' => env('GOWA_WEBHOOK_SECRET'),

    'webhook_events' => env('GOWA_WEBHOOK_EVENTS', 'message,message.ack,device.logged_out,device.temporary_ban'),

];
