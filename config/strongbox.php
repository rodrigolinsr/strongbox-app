<?php

return [
    'master_key' => env('STRONGBOX_MASTER_KEY'),
    'master_keys' => json_decode((string) env('STRONGBOX_MASTER_KEYS', '{}'), true),
    'key_version' => (int) env('STRONGBOX_MASTER_KEY_VERSION', 1),
];
