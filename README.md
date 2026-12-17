# Dailies

Laravel API in `backend/`, Vue SPA in `frontend/`. Everything runs in Docker.

```
dailies/
├── backend/            Laravel 13 API (Passport auth), served by php-fpm + nginx
├── frontend/           Vue 3 + Vite + Tailwind, vue-router, pinia, axios, vue-i18n
├── docker/
│   ├── Dockerfile      multi-stage: backend images + frontend build/prod image
│   ├── nginx/          backend.conf (Laravel), frontend.conf (production SPA)
│   ├── php/php.ini
│   └── scripts/        setup-backend, frontend-dev
└── docker-compose.yml
```

## First run

```sh
cp .env.example .env                              # ports, domain, database passwords
docker compose --profile setup run --rm setup     # composer install, .env, key, Passport, migrations
docker compose up -d --build
```

| Service      | URL                          |
|--------------|------------------------------|
| Frontend     | http://localhost:5173        |
| Backend API  | http://localhost:8081/api    |
| MySQL        | `127.0.0.1:3306`             |

All ports are bound to `127.0.0.1` and set in `.env` (`FRONTEND_PORT`, `API_PORT`, `DB_PORT_HOST`). The frontend container runs `npm install` on its first start, which can take a minute. `setup` can be run again at any time: each step skips what is already done.

Redis (cache for the goal lists) runs on the internal network only.

## How the two apps talk

The SPA calls `/api/...` on its own origin. In development, Vite proxies those requests to the
backend nginx (`frontend/vite.config.js`); in production, `docker/nginx/frontend.conf` does the
same. The browser never makes a cross-origin request, so no CORS setup is needed.

## Running on a server

Same commands as above. The stack listens on `127.0.0.1` only, so publish it with the host's web server:

1. In `.env`, set `APP_URL=https://your-domain`, `VITE_ALLOWED_HOSTS=your-domain`, strong `DB_PASSWORD` / `DB_ROOT_PASSWORD`, and ports that don't clash with other stacks on the server.
2. Point the domain at the frontend port. The SPA, `/api` and Vite's WebSocket all go through it. With Caddy (`/etc/caddy/Caddyfile`), which also gets the HTTPS certificate:

   ```caddy
   your-domain.com {
       reverse_proxy 127.0.0.1:5173
   }
   ```

   With nginx instead, proxy `location /` to `http://127.0.0.1:5173` with the `Upgrade`/`Connection` headers and `client_max_body_size 20M`. Don't add a separate `location /api`: Vite forwards it.

3. Update later with `git pull && docker compose up -d --build` (plus `docker compose exec app php artisan migrate --force` when there are new migrations).

If your host user's id is not 1000, build with `--build-arg UID=$(id -u) --build-arg GID=$(id -g)` so files written by PHP stay editable on the host.

MySQL keeps the passwords its volume was **first** created with. Changing `DB_PASSWORD` in `.env` later does not change them.

### App version

The version at the bottom of the menu and on the sign-in screen comes from `frontend/package.json`, so you can check which release a browser is running. Bump it before committing each update:

```sh
docker compose exec frontend npm version patch --no-git-tag-version   # 1.0.0 -> 1.0.1
```

## Production frontend and mobile app (PWA)

The frontend is a Progressive Web App: on a phone, open the site and choose **Add to Home Screen** (iOS Safari: Share → Add to Home Screen; Android Chrome: the install prompt or ⋮ → Install app). It then opens full-screen like a native app, with a bottom tab bar.

The service worker only exists in the **production build**, and installing requires HTTPS (Caddy above provides it). Serve the built app instead of the Vite dev server:

```sh
docker compose stop frontend
docker compose --profile prod up -d --build frontend-prod
```

`frontend-prod` listens on the same `FRONTEND_PORT`, so the host proxy needs no change. It serves the built SPA and forwards `/api` and `/oauth` to the `nginx` service. Re-run the second command after each `git pull` to ship a new version; open apps show a "new version ready — Reload" message.

Only the app shell (HTML, JS, CSS, icons, fonts) is cached on the device. API data and bill pictures are never cached and always come from the server; without a connection the app shows an offline notice.

Icons are generated from `frontend/public/favicon.svg`: `docker compose exec frontend npm run generate-pwa-assets`.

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
| Diary | `GET/POST /api/diary-entries`, `GET/PUT/DELETE /api/diary-entries/{id}` | Fields: `title`, `body`, `entry_date`. `tags: ["work", "ideas"]` on create/update: existing tags are reused, new ones created. Filters: `search` (title + text), `tags[]=<id>` (entry must have **all**), `from`, `to`, `page`. |
| Tags | `GET/POST /api/tags`, `PUT/DELETE /api/tags/{id}` | Names are lower-cased and unique per user; `diary_entries_count` included. Deleting a tag keeps the diary entries. |
| Goals | `GET/POST /api/goals`, `GET/PATCH/DELETE /api/goals/{id}`, `PUT /api/goals/{id}/progress` | Recurring `frequency` (`daily`/`weekly`/`monthly`, weeks run Sunday–Saturday) with `min_target`, optional `max_target` (stretch target; null = no cap) and optional `unit`. Progress is an absolute count per period (`{value, date}`), capped at the max if there is one; reaching the min = accomplished. Each goal returns `current` + 7-period `history`. Send `date=YYYY-MM-DD` (client's local day) so periods roll over at the user's midnight. Changing `frequency` clears history. Lists are cached in Redis per user and invalidated on every write. |
| Tasks | `GET/POST /api/tasks`, `PATCH/DELETE /api/tasks/{id}` | A `title` and a `due_date` (`Y-m-d`, not before the client's `date`). `PATCH {completed: true}` checks a task off: it leaves the open list but is kept (`GET ?status=completed`, paginated); `completed: false` reopens it. Listing open tasks first carries every unfinished task from earlier days over to today (`carried_over_from` shows the original day). |
| Summary | `GET /api/summary?range=week|month|30d&tz=<IANA zone>` | Goals + tasks over the range in the user's timezone (weeks Sun–Sat). Tasks: completed total, per-day series (bucketed by local day), average, best day, open today/upcoming, carried over. Goals: hit rate = accomplished ÷ evaluated periods (finished periods, plus the current one once it's done), per-goal streaks, by-frequency rates and daily-goals-met per day. |
| Bills | `GET/POST /api/bills`, `GET/PUT/DELETE /api/bills/{id}`, `GET /api/bills/{id}/image` | Multipart upload with a required `image` (jpg/png/webp, max 5 MB). Pictures live on the private disk (`storage/app/private/bills/{user}`) and are only served to their owner. List includes `summary.total_amount` for the current filters. Filters: `search`, `from`, `to`. |

## Languages (English / Arabic)

The UI is available in English and Arabic (right-to-left); switch from the sidebar or the sign-in screen. The choice is stored per browser (`localStorage.locale`).

- **Frontend:** [vue-i18n](https://vue-i18n.intlify.dev/) with messages in `frontend/src/i18n/locales/{en,ar}.js` — keep the keys of both files in sync. Arabic plurals use its six forms (`zero | one | two | few | many | other`). Layout uses Tailwind's logical utilities (`ms-*`, `ps-*`, `start-*`, `text-start`, `border-e`…) so it mirrors automatically; use `rtl:` only for transforms such as flipping arrow icons. Dates and numbers are formatted with `Intl` in the active language (Arabic month names, Western digits).
- **Backend:** the SPA sends `Accept-Language`; the `SetLocale` middleware picks `en` or `ar` (falls back to `en`), so validation and auth messages come back translated (`backend/lang/{en,ar}/`). Other errors (401/403/404/5xx) are worded by the frontend.

## Everyday commands

```sh
docker compose exec app php artisan migrate
docker compose exec app php artisan test
docker compose run --rm --no-deps --entrypoint composer setup require vendor/package
docker compose exec frontend npm install some-package
docker compose exec frontend npm run lint
docker compose logs -f frontend
```
