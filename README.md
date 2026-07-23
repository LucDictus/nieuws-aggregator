# nieuws-aggregator

Privacy-first nieuws-aggregator. Een Symfony REST API haalt artikelen uit
RSS/Atom-feeds, slaat ze op en serveert ze aan een Vue 3 + Vite + TypeScript +
Tailwind frontend. Lokaal nieuws wordt uitsluitend op **grof regio-niveau**
gefilterd — nooit op exacte locatie, en er worden nooit locatiegegevens van een
gebruiker opgeslagen.

```
backend/   Symfony 7.4 API (PHP 8.3, SQLite, Doctrine ORM, tag-aware cache)
frontend/  Vue 3 + Vite + TypeScript + Tailwind v4
```

## Techstack

- **Backend:** PHP 8.3, Symfony 7.4, Doctrine ORM + Migrations, Symfony
  Serializer, HttpClient, Symfony Cache (tag-aware), SQLite.
- **Frontend:** Vue 3 (`<script setup>`), Vite, TypeScript, Tailwind CSS v4.
- **Tests:** PHPUnit (RSS 2.0 + Atom parser, edge cases).

## Vereisten

- PHP 8.3 met extensies `pdo_sqlite`, `mbstring`, `intl`
  (`sudo apt-get install -y php8.3-sqlite3 php8.3-mbstring php8.3-intl`)
- Composer 2
- Node (LTS) + npm — bijv. via `nvm install --lts`

## Backend

```bash
cd backend
composer install
php bin/console doctrine:migrations:migrate --no-interaction   # maakt var/data.db
php bin/console doctrine:fixtures:load --no-interaction         # categorieën + bronnen + testdata
php bin/console app:feeds:refresh                              # haalt echte feeds op
php -S 127.0.0.1:8000 -t public                                # start de API
```

`app:feeds:refresh` is idempotent (dedup op artikel-URL), vangt fouten **per
bron** af (één kapotte feed stopt de rest niet) en invalideert de API-cache
zodra er nieuwe artikelen zijn. Draai het periodiek, bijv. via cron:

```cron
*/15 * * * * cd /pad/naar/backend && php bin/console app:feeds:refresh >/dev/null 2>&1
```

### API-endpoints

| Endpoint | Beschrijving |
|----------|--------------|
| `GET /api/articles?category=<slug>&source=<id>&page=1&limit=20` | Artikelen, gefilterd + gepagineerd (nieuwste eerst) |
| `GET /api/categories` | Categorieën met artikel-aantallen |
| `GET /api/articles/local?region=<slug>&includeNational=1` | Lokaal nieuws voor een NL-regio (+ optioneel landelijk) |
| `GET /api/articles/local?country=<CC>&lang=nl\|en` | Buitenlands nieuws van dat land, vertaald naar de gekozen taal |
| `GET /api/regions` | Beschikbare NL-regio's (voor de frontend-dropdown) |
| `GET /api/languages` | Ondersteunde weergavetalen (nl, en) |

Responses worden 5 minuten gecachet in een tag-aware pool (`app.articles.cache`)
en bij een refresh via tag `articles` geïnvalideerd.

### Tests

```bash
cd backend && php bin/phpunit
```

## Frontend

```bash
cd frontend
npm install
npm run dev      # http://localhost:5173
npm run build    # type-check (vue-tsc) + productie-build
```

## Configuratie (omgevingsvariabelen)

Niets gevoeligs staat hardcoded. Alles komt uit env-variabelen; lokaal via
`.env.local` (backend, git-ignored) resp. `.env` (frontend).

| Variabele | Waar | Doel |
|-----------|------|------|
| `DATABASE_URL` | backend | Doctrine-connectie (default: SQLite in `var/data.db`) |
| `APP_SECRET` | backend | Symfony-secret — **verplicht in productie** |
| `CORS_ALLOW_ORIGIN` | backend | Toegestane frontend-origins (regex) |
| `VITE_API_BASE_URL` | frontend | Base-URL van de API (default `http://localhost:8000`) |

De feed-lijst is geen env-variabele maar **data**: `Source`-records in de
database (beheerd via de fixtures), zodat bronnen zonder deploy toe te voegen zijn.

## Privacy

Lokaal nieuws vraagt om locatietoestemming (Geolocation API). De coördinaten
worden **in de browser** teruggebracht tot een provincie-slug; de ruwe locatie
verlaat het toestel niet en wordt niet verstuurd. Wie toestemming weigert, kiest
handmatig een regio via de dropdown. Server-side hoort `region` bij een **bron**
(`source.region`), komt alleen als request-parameter binnen en wordt nooit
opgeslagen — er is geen gebruiker- of locatietabel.

## Docker (fase 3 — deploy)

Zie `docker-compose.yml` + de `Dockerfile`s in `backend/` en `frontend/`. Deze
zijn voorbereid voor de containerisatie-fase en nog niet als images gebouwd.
