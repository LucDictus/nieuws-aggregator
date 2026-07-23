# CLAUDE.md

Guidance for working in this repo. Read this first.

## What this is
A **privacy-first news aggregator**. A Symfony REST API ingests RSS/Atom feeds,
stores articles, and serves them to a Vue 3 frontend — grouped by category, with
a local-news section. Foreign locations show that country's news, translated.

```
backend/    Symfony 7.4 API (PHP 8.3, SQLite, Doctrine ORM, tag-aware cache)
frontend/   Vue 3 + Vite + TypeScript + Tailwind v4
docker-compose.yml   deploy scaffolding (backend, frontend, libretranslate)
```

## Environment (important — these bite)
- **Node is NOT on PATH.** Use nvm first in every shell:
  `export PATH="$HOME/.nvm/versions/node/$(nvm version --lts 2>/dev/null || echo default)/bin:$PATH"`
  or simply `nvm use --lts`. (`nvm.sh` does not persist across tool calls.)
- **PHP needs `pdo_sqlite`, `mbstring`, `intl`** (installed via
  `sudo apt-get install php8.3-sqlite3 php8.3-mbstring php8.3-intl`). Without
  `pdo_sqlite` nothing DB-related runs; PHPUnit won't boot without `mbstring`.
- **Translation uses a local LibreTranslate Docker container** (free, no key):
  `docker start libretranslate` (already created) or `docker compose up libretranslate`.
  Backend reaches it via `TRANSLATE_URL` (default `http://localhost:5000`).
- Docker works without sudo here.
- `backend/.env.local` holds the real `APP_SECRET` and is git-ignored — never commit it.

## Common commands
Backend (`cd backend`):
```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction   # categories + sources + test data
php bin/console app:feeds:refresh                         # fetch feeds + translate foreign ones
php -S 127.0.0.1:8000 -t public                           # serve API
php bin/phpunit                                            # tests
php bin/console dbal:run-sql "SELECT ..."                 # quick DB inspection
```
Frontend (`cd frontend`, after `nvm use --lts`):
```bash
npm run dev      # http://localhost:5173 (reads VITE_API_BASE_URL, default :8000)
npm run build    # vue-tsc type-check + production build (run this to verify TS)
```

## Gotchas (things we already hit)
- **Run only ONE `app:feeds:refresh` at a time.** Two concurrent runs hit SQLite
  simultaneously and fail with `Userland callback cannot use the client nor the
  response`. If a refresh seems stuck, check `pgrep -f feeds:refresh` before starting another.
- **First import is slow** because foreign articles are translated at import
  (title + summary → nl/en). Subsequent refreshes are incremental (URL de-dup).
  Items per feed are capped at 50 (`FeedImporter::MAX_ITEMS_PER_RUN`).
- **Frontend enables `erasableSyntaxOnly`** — no TS constructor parameter
  properties; declare fields explicitly.
- Some regional/foreign feeds serve invalid XML and fail gracefully (logged, per
  source). Verify a feed parses before adding it; replace broken ones.

## Architecture notes
- **Entities** (`backend/src/Entity/`): `Article` (has `language` + `translations`),
  `Category`, `Source` (`region`, `country`, `language`), `ArticleTranslation`
  (`locale` nl|en, unique per article+locale).
- **Feed pipeline**: `Service/Feed/FeedParser` (RSS 2.0 + Atom, tolerant of stray
  `&`) → `FeedImporter` (de-dup on URL, translates foreign articles via
  `Service/Translation/Translator`) → `Command/RefreshFeedsCommand` (per-source
  try/catch, invalidates cache tag `articles`).
- **API** (`backend/src/Controller/`): `/api/articles`, `/api/categories`,
  `/api/regions`, `/api/languages`, and `/api/articles/local?region=<nl>` or
  `?country=<CC>&lang=nl|en`. Locale-aware output built by
  `Serializer/ArticlePresenter` (translation if present, else original).
- **Caching**: tag-aware pool `app.articles.cache` (see `config/packages/cache.yaml`),
  5-min TTL, invalidated on refresh. Cache keys include `lang`.
- **Privacy**: local news filters by a coarse region (NL) or country (foreign),
  passed only as a request parameter. There is NO user/location table; the browser
  coarsens GPS to a province client-side (`frontend/src/composables/useGeolocation.ts`,
  `data/regions.ts`). Foreign sources have no category, so they surface only via the
  local endpoint, never in the Dutch category feeds.

## Frontend design system (keep it quiet)
Editorial, "art-book" feel. Exact palette only — Bone `#E8E4DB`, Ink `#1B1A17`,
Stone `#8C8579`, Hairline `#D3CDC1`, Signal `#3F4A3D` (accent, used sparingly:
active tab + hover). One typeface: **Instrument Sans**; hierarchy via weight/size/
tracking. Hairline rules between items — no cards/shadows/gradients/extra icons.
UI copy is in Dutch. Theme lives in `frontend/src/style.css` (Tailwind v4 `@theme`).

## Conventions
- Match surrounding style; comments explain *why*, not *what*.
- Verify feeds/endpoints before trusting them; prefer real end-to-end checks
  (curl the API, `npm run build`, run the command) over assuming.
- Commit only when asked; never commit `vendor/`, `node_modules/`, `var/`,
  `data.db`, `dist/`, or `.env.local`.
