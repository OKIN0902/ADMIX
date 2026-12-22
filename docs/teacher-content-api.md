# ADMIX Teacher Content API

All endpoints below require a Sanctum bearer token. Teacher endpoints require `role=teacher`; student endpoints require `role=murid`.

## Material lifecycle

1. Teacher uploads a PDF or PPTX to `POST /api/teacher/materials` as multipart form data.
2. Laravel stores the original file on the private local disk and creates a draft with `conversion_status=pending`.
3. The `materials` queue worker converts PPTX to PDF with LibreOffice, renders each page with Poppler, then optimizes each page to WebP with cwebp.
4. Teacher polls `GET /api/teacher/materials/{id}` until `conversion_status=ready` or `failed`.
5. Teacher reviews the slide URLs and publishes using `POST /api/teacher/materials/{id}/publish`.
6. Students only receive materials with `status=published` and `conversion_status=ready`.

Limits: PDF/PPTX upload up to 50 MB; 1–100 pages per material; render resolution 120 DPI; WebP quality 88. Original files and generated slides stay on the private disk. Slide-image routes require an authenticated teacher or student token.

### Teacher endpoints

- `GET /api/teacher/materials?stage=2&status=draft&search=telepon`
- `POST /api/teacher/materials` (multipart: title, stage, optional sort_order/description/content/video_url, file)
- `GET /api/teacher/materials/{id}`
- `PUT /api/teacher/materials/{id}` (metadata only)
- `POST /api/teacher/materials/{id}/source` (multipart file replacement; re-converts and returns to draft)
- `POST /api/teacher/materials/{id}/publish`
- `POST /api/teacher/materials/{id}/unpublish`
- `DELETE /api/teacher/materials/{id}`
- `GET /api/teacher/materials/{id}/slides/{slide}/image` (teacher preview)

Upload response is HTTP 202. Poll the material detail endpoint; do not assume conversion is complete immediately.

### Student endpoints for tutorial.tscn

- `GET /api/materials?stage=1`
- `GET /api/materials/{id}`
- `GET /api/materials/{id}/slides/{slide}/image`

The list response also contains `thumbnail_url` (the first generated slide) for the three-card material picker. The detail response contains ordered slide numbers, dimensions, and authenticated image URLs. Godot should fetch each image with the user's Sanctum bearer token and display the returned WebP bytes. Do not embed private disk paths or expose the original upload path to clients.

## Quiz lifecycle

Teacher:
- `GET /api/teacher/quizzes?stage=2&status=draft`
- `POST /api/teacher/quizzes`
- `GET /api/teacher/quizzes/{id}`
- `PUT /api/teacher/quizzes/{id}`
- `PUT /api/teacher/quizzes/{id}/questions` (replaces the draft question set; exactly one correct option per question)
- `POST /api/teacher/quizzes/{id}/publish`
- `POST /api/teacher/quizzes/{id}/unpublish`
- `DELETE /api/teacher/quizzes/{id}` (blocked when attempts exist)
- `GET /api/teacher/quizzes/{id}/attempts` (paginated student attempts; optional status, student_id, search, per_page filters and summary)
- `GET /api/teacher/quizzes/{id}/attempts/{attempt_id}` (answer-by-answer review with selected and correct options)

Student:
- `GET /api/quizzes?stage=2&material_id=1`
- `GET /api/quizzes/{id}` (correct-answer flags are never returned)
- `POST /api/quizzes/{id}/attempts`
- `POST /api/quiz-attempts/{attempt}/submit`

Quiz scores are calculated by Laravel from stored correct options; the client cannot submit its own score. The server enforces the configured duration and expires late submissions. One attempt can be submitted only once. Question editing and quiz deletion are blocked after attempts exist to preserve assessment history.

## Teacher overview

- `GET /api/teacher/dashboard`
- `GET /api/teacher/students?search=nama&progress=stage_2&page=1`
- `GET /api/teacher/results?page=1`
- `GET /api/teacher/cases`
- `PUT /api/teacher/cases/{code}`

## Local Docker setup

Rebuild the PHP image so LibreOffice, Poppler, and WebP tools are installed, and start the new queue worker:

```bash
docker compose up -d --build app worker web
docker compose exec app php artisan migrate
docker compose ps
docker compose logs -f worker
```

The worker uses the database queue, listens to `materials,default`, and has a 360-second job timeout. The database queue retry-after is configured to 420 seconds so a long conversion is not reserved twice while still running.
