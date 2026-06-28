# market-atlas-backend

Laravel 11 REST API for **market-atlas** — a clean-room portfolio project. MIT licensed.

> **Companion repo:** [market-atlas-frontend](https://github.com/SiamSarker/market-atlas-frontend) (Vue 3 SPA).
> This API is consumed by that frontend over REST + Sanctum token auth.

Showcases (incrementally):
- **Idempotent market-data sync engine** — per-metric scheduled syncs, sequence/idempotency guard,
  request/response audit log, rolling-window RVol. Synthetic data provider (no external keys). *(Phase 2)*
- **GIS spatial subsystem** — KML/KMZ/Shapefile/GeoJSON upload → ogr2ogr → MySQL `GEOMETRY`,
  `ST_Union` polygon dissolve on save, spatial queries (`ST_Contains` / `ST_Intersects` / `ST_Overlaps`). *(Phase 4)*

## Stack
Laravel 11 · PHP 8.2+ · Laravel Sanctum (token auth) · MySQL 8 / MariaDB 10.4+ (native spatial) · GDAL/ogr2ogr.

## Run locally
**Prerequisites:** PHP 8.2+, Composer, and a MySQL 8 / MariaDB 10.4+ server.
```bash
git clone https://github.com/SiamSarker/market-atlas-backend.git
cd market-atlas-backend
cp .env.example .env
# edit DB_* if needed (defaults: mysql @ 127.0.0.1:3306, db "market_atlas", root / no password)
composer install
php artisan key:generate
# create the database first:  CREATE DATABASE market_atlas;
php artisan migrate --seed
php artisan serve --port=8001
```
Requires a MySQL 8 / MariaDB 10.4+ server (the GIS module uses native `GEOMETRY` + `ST_*`).

## Demo login
`demo@market-atlas.test` / `password`

## API (v1)
| Method | Path | Auth | Notes |
|---|---|---|---|
| POST | `/api/v1/auth/login` | – | returns a Sanctum bearer token |
| GET | `/api/v1/health` | – | liveness |
| GET | `/api/v1/auth/me` | ✓ | current user |
| POST | `/api/v1/auth/logout` | ✓ | revokes current token |
| GET | `/api/v1/companies` | ✓ | paginated, with live (synced) metrics |
| GET | `/api/v1/companies/{uuid}` | ✓ | with assets |
| GET | `/api/v1/companies/{uuid}/assets` | ✓ | |
| GET | `/api/v1/assets` / `/assets/{uuid}` | ✓ | |
| GET | `/api/v1/sync/sequences` | ✓ | recent sync runs (status / idempotency / failures) |
| GET | `/api/v1/sync/logs` | ✓ | provider call audit trail |
| GET | `/api/v1/map/assets` | ✓ | GeoJSON (empty stub until Phase 4) |

## Sync engine (Phase 2)
Idempotent, sequenced, audited market-data sync. Metric-per-command, each advancing independently:
```bash
php artisan sync:quotes        # price / volume / VWAP / market cap
php artisan sync:cash-debt     # cash, debt → enterprise value, net cash
php artisan sync:performance   # day/week/month/year/YTD %
php artisan sync:rvol          # relative volume from the rolling baseline
php artisan sync:backfill --days=70   # seed volume history so RVol is meaningful

# options: --ticker=ACME  --date=YYYY-MM-DD  --force
php artisan schedule:work      # run all feeds on their schedules
```
Guarantees per `(company, metric, business_date)`: **idempotent** (re-run = no-op), **sequenced**
(per-company lock blocks concurrent clobber), **audited** (`api_call_logs`), **replayable** (failed
runs are flagged and retried). Data source is swappable behind `MarketDataProvider` (default:
deterministic synthetic generator, no keys/network).

## Roadmap
- **Phase 0 — scaffold (done):** Sanctum token auth, companies/assets domain, seeders, map stub.
- **Phase 2 — sync engine (done):** `MarketDataProvider` + synthetic generator, per-metric scheduled
  commands, sequence/idempotency guard, request/response audit log, rolling-window RVol.
- **Phase 3 — config-driven board (deferred, low priority):** server-declared columns + sort/filter
  list API. Out of the lean MVP; documented for completeness.
- **Phase 4 — GIS (next):** KML/KMZ/Shapefile/GeoJSON upload → ogr2ogr → MySQL `GEOMETRY`, `ST_Union`
  polygon dissolve on save, spatial queries (`ST_Contains` / `ST_Intersects` / `ST_Overlaps`).
