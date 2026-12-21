<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Sandbox Database Driver
    |--------------------------------------------------------------------------
    | 'sqlite' creates isolated per-student, per-mission SQLite database files
    | in storage/app/sandboxes. Future 'mysql' or 'pgsql' drivers can be
    | configured here when connecting to external DB servers.
    */
    'sandbox_driver' => env('DB_QUEST_SANDBOX_DRIVER', 'sqlite'),
    'sandbox_path' => env('DB_QUEST_SANDBOX_PATH'),

    'max_rows' => (int) env('DB_QUEST_MAX_ROWS', 500),
    'timeout_seconds' => (int) env('DB_QUEST_TIMEOUT_SECONDS', 5),
];
