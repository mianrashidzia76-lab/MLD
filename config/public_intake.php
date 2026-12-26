<?php

return [
    // Intentionally off until production backup, staging QA and explicit release approval.
    'enabled' => env('PUBLIC_INTAKE_ENABLED', false),
    'sample_only' => env('PUBLIC_INTAKE_SAMPLE_ONLY', true),
    'send_mail' => env('PUBLIC_INTAKE_SEND_MAIL', false),
    // Exact externally reachable HTTPS origin (public website/reverse proxy), never a staff login URL.
    'origin' => env('PUBLIC_INTAKE_ORIGIN'),
    'website_origin' => env('PUBLIC_INTAKE_WEBSITE_ORIGIN'),
];
