<?php

return [
    'base_url' => env('OLLAMA_BASE_URL', 'http://host.docker.internal:11434'),
    'model' => env('OLLAMA_MODEL', 'qwen3.5:4b'),
    'timeout' => (int) env('OLLAMA_TIMEOUT', 30),
    'num_ctx' => (int) env('OLLAMA_NUM_CTX', 4096),
];
