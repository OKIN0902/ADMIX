# ADMIX Stage 1 – Ollama prototype

Local configuration (Laravel Docker on Windows):
```dotenv
OLLAMA_BASE_URL=http://host.docker.internal:11434
OLLAMA_MODEL=qwen3.5:4b
OLLAMA_TIMEOUT=30
OLLAMA_NUM_CTX=4096
```

Run `php artisan config:clear` and `php artisan migrate`. Existing user tables are not changed.
All endpoints require Accept: application/json and Authorization: Bearer <Sanctum token>.
- POST /api/simulation/start (201; creates a new attempt)
- GET /api/simulation/{session}/status
- POST /api/simulation/{session}/chat (body: request_id UUID, message string max 600)
- POST /api/simulation/{session}/order (body: request_id UUID, code string max 64)

The client should serialize mutations, generate a new UUID for each distinct action, and reuse the same UUID and body when retrying a timed-out action. A completed duplicate returns its original result; status can be queried separately. A finished session rejects new mutations with HTTP 409. Starting again creates a new session, preserving previous attempts.

Response state: session_id, current_step (0–8 completed), total_steps, progress (1–5), mistakes (0–3), max_mistakes, order_found, order_details (null until found), status (active/passed/failed), stars, can_open_stage_2. Chat also returns evaluation, customer_reply, feedback. Status includes the initial message and chat history. AI failure/invalid output gives HTTP 503 and no state change. Order lookups are deterministic. The model selects from approved customer reply variants to prevent invented case facts; it does not directly modify state. This is a prototype; real model rubric and injection resistance require broader testing. Stage 2/3 enforcement and Godot integration are not part of this change. Per-session row locks serialize calls; concurrent load needs benchmarking. Never expose Ollama directly to the internet.

Tests: `php artisan test --filter=SimulationTest` with an isolated SQLite in-memory test DB. These fake AI responses; they test backend rules, not model accuracy. Verify test DB settings before running RefreshDatabase tests. No new Composer packages.
