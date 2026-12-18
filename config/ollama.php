<?php

return [
    'base_url' => env('OLLAMA_BASE_URL', 'http://host.docker.internal:11434'),
    'model' => env('OLLAMA_MODEL', 'qwen3.5:4b'),
    'timeout' => (int) env('OLLAMA_TIMEOUT', 75),
    'keep_alive' => env('OLLAMA_KEEP_ALIVE', '30m'),
    'num_ctx' => (int) env('OLLAMA_NUM_CTX', 4096),
];
