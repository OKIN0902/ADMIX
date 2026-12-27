<?php

return [
    'api_key' => env('DATABYTE_API_KEY'),
    'model' => env('DATABYTE_MODEL', 'anthropic/claude-haiku-5.5'),
    'timeout' => (int) env('DATABYTE_TIMEOUT', 45),
    'max_tokens' => (int) env('DATABYTE_MAX_TOKENS', 2048),
];
