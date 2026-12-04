# dailyProject

Laravel (Passport) API + Vue 3 SPA, run with Docker Compose.

| Service    | Container  | Purpose                                         |
|------------|------------|-------------------------------------------------|
| `app`      | `app`      | PHP 8.3-FPM running Laravel (`backend/`)         |
| `nginx`    | `nginx`    | Entry point at http://localhost:8080             |
| `frontend` | `frontend` | Vite dev server for Vue 3 (`frontend/`)          |
| `mysql`    | `mysql`    | MySQL 8.4 (host port 3307)                        |
| `redis`    | `redis`    | Redis 7 — Laravel cache store (goal lists)        |

nginx sends `/api/*` and `/oauth/*` to Laravel and everything else to the Vite dev server (HMR included), so the SPA and the API share one origin and need no CORS.

## First-time setup (fresh clone)

```bash
cp .env.example .env
cp backend/.env.example backend/.env          # then set DB_PASSWORD=secret
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan passport:keys
docker compose exec app php artisan passport:client --personal --name="SPA Personal Access Client" --provider=users
```

Open http://localhost:8080 and register an account.

## Auth (Laravel Passport)

Personal access tokens, sent as `Authorization: Bearer <token>`. Protected routes use the `auth:api` guard.

| Method | Endpoint             | Auth | Notes                              |
|--------|----------------------|------|------------------------------------|
| POST   | `/api/auth/register` | –    | returns `{ data: user, token }`    |
| POST   | `/api/auth/login`    | –    | returns `{ data: user, token }`    |
| GET    | `/api/auth/me`       | ✔    | current user                       |
| POST   | `/api/auth/logout`   | ✔    | revokes the current token          |

## Features & API

All routes below need `Authorization: Bearer <token>`.

| Feature | Endpoints | Notes |
|---|---|---|
| Daily notes | `GET/POST /api/notes`, `GET/PUT/DELETE /api/notes/{id}` | `tags: ["work", "ideas"]` on create/update: existing tags are reused, new ones created. Filters: `search` (title + text), `tags[]=<id>` (note must have **all**), `from`, `to`, `page`. |
| Tags | `GET/POST /api/tags`, `PUT/DELETE /api/tags/{id}` | Names are lower-cased and unique per user; `notes_count` included. Deleting a tag keeps the notes. |
| Goals | `GET/POST /api/goals`, `GET/PATCH/DELETE /api/goals/{id}`, `PUT /api/goals/{id}/progress` | Recurring `frequency` (`daily`/`weekly`/`monthly`, weeks run Sunday–Saturday) with `min_target`, optional `max_target` (stretch target; null = no cap) and optional `unit`. Progress is an absolute count per period (`{value, date}`), capped at the max if there is one; reaching the min = accomplished. Each goal returns `current` + 7-period `history`. Send `date=YYYY-MM-DD` (client's local day) so periods roll over at the user's midnight. Changing `frequency` clears history. Lists are cached in Redis per user and invalidated on every write. |
| Tasks | `GET/POST /api/tasks`, `PATCH/DELETE /api/tasks/{id}` | Just a `title`, planned with `due: today|tomorrow` (relative to the client's `date`). `PATCH {completed: true}` checks a task off: it leaves the open list but is kept (`GET ?status=completed`, paginated); `completed: false` reopens it. Listing open tasks first carries every unfinished task from earlier days over to today (`carried_over_from` shows the original day). |
| Summary | `GET /api/summary?range=week|month|30d&tz=<IANA zone>` | Goals + tasks over the range in the user's timezone (weeks Sun–Sat). Tasks: completed total, per-day series (bucketed by local day), average, best day, open today/tomorrow, carried over. Goals: hit rate = accomplished ÷ evaluated periods (finished periods, plus the current one once it's done), per-goal streaks, by-frequency rates and daily-goals-met per day. |
| Bills | `GET/POST /api/bills`, `GET/PUT/DELETE /api/bills/{id}`, `GET /api/bills/{id}/image` | Multipart upload with a required `image` (jpg/png/webp, max 5 MB). Pictures live on the private disk (`storage/app/private/bills/{user}`) and are only served to their owner. List includes `summary.total_amount` for the current filters. Filters: `search`, `from`, `to`. |

## Languages (English / Arabic)

The UI is available in English and Arabic (right-to-left); switch from the sidebar or the sign-in screen. The choice is stored per browser (`localStorage.locale`).

- **Frontend:** [vue-i18n](https://vue-i18n.intlify.dev/) with messages in `frontend/src/i18n/locales/{en,ar}.js` — keep the keys of both files in sync. Arabic plurals use its six forms (`zero | one | two | few | many | other`). Layout uses Tailwind's logical utilities (`ms-*`, `ps-*`, `start-*`, `text-start`, `border-e`…) so it mirrors automatically; use `rtl:` only for transforms such as flipping arrow icons. Dates and numbers are formatted with `Intl` in the active language (Arabic month names, Western digits).
- **Backend:** the SPA sends `Accept-Language`; the `SetLocale` middleware picks `en` or `ar` (falls back to `en`), so validation and auth messages come back translated (`backend/lang/{en,ar}/`). Other errors (401/403/404/5xx) are worded by the frontend.

## Everyday commands

```bash
docker compose exec app php artisan test
docker compose exec app php artisan <command>
docker compose exec frontend npm run lint
docker compose exec frontend npm run build
docker compose logs -f app nginx
```
