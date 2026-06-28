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
| GET | `/api/v1/board/{view}/columns` | ✓ | server-declared columns for a view (companies/assets) |
| POST | `/api/v1/board/{view}/list` | ✓ | paginated rows with a dynamic sort/filter payload |
| GET | `/api/v1/sync/sequences` | ✓ | recent sync runs (status / idempotency / failures) |
| GET | `/api/v1/sync/logs` | ✓ | provider call audit trail |
| GET | `/api/v1/parcels` | ✓ | parcels as GeoJSON |
| POST | `/api/v1/parcels/upload` | ✓ | upload GeoJSON / KML / KMZ / SHP → parcels |
| GET / PUT | `/api/v1/assets/{uuid}/parcels` | ✓ | view / set linked parcels (PUT triggers ST_Union dissolve) |
| GET | `/api/v1/assets/{uuid}/overlaps` | ✓ | assets that geometrically overlap (ST_Overlaps) |
| GET | `/api/v1/map/assets?bbox=…` | ✓ | asset extents intersecting the viewport (GeoJSON) |
| GET | `/api/v1/map/at?lat=&lng=` | ✓ | asset(s) at a clicked point (ST_Contains) |

## GIS subsystem (Phase 4)
Upload boundary files → store polygons → dissolve per asset → query spatially:
- **Ingest:** GeoJSON parsed directly; **KML / KMZ / Shapefile(zip) via `ogr2ogr` (GDAL)** when
  installed. Per-source attribute schemas resolved to a common `{ref, label}` from candidate keys.
- **Store:** MySQL/MariaDB `GEOMETRY` (SRID 4326) with a spatial index.
- **Dissolve:** linking parcels to an asset recomputes its extent via **`ST_Union`, precomputed on
  save** (nested fold, since `ST_Union` is binary).
- **Query:** viewport `ST_Intersects`, click-to-identify `ST_Contains` (returns all assets at a
  point), and `ST_Overlaps` between assets.
- Demo data: `database/seeders/data/sample-parcels.geojson` (also a valid upload fixture).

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
- **Phase 3 — config-driven board (done):** `board_columns` declares per-view columns; list endpoint
  takes a dynamic sort/filter payload and rejects sort/filter on non-configured columns.
- **Phase 4 — GIS (done):** GeoJSON/KML/KMZ/Shapefile upload → ogr2ogr → MySQL `GEOMETRY`, `ST_Union`
  polygon dissolve on save, spatial queries (`ST_Contains` / `ST_Intersects` / `ST_Overlaps`).

## Config-driven board (Phase 3)
Columns are **data, not code** (`board_columns` table, seeded per view). The frontend renders
whatever `GET /board/{view}/columns` declares; `POST /board/{view}/list` accepts a per-field payload
`{ "<key>": { "sort": "asc|desc", "contains": "…", "min": n, "max": n } }`. The engine
(`app/Board/BoardQuery.php`) maps keys → whitelisted SQL sources and **422s any sort/filter on a
column not configured as such** — so the config governs the API surface.
