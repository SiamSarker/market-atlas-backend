# market-atlas-backend

Laravel 11 REST API for **market-atlas** — its own git repo.

Showcases:
- **Idempotent market-data sync engine** — per-metric scheduled syncs, sequence/idempotency guard,
  request/response audit log, rolling-window RVol. Synthetic data provider (no external keys).
- **GIS spatial subsystem** — KML/KMZ/Shapefile/GeoJSON upload → ogr2ogr → MySQL `GEOMETRY`,
  `ST_Union` polygon dissolve on save, spatial queries (`ST_Contains` / `ST_Intersects` / `ST_Overlaps`).

## Stack
Laravel 11 · PHP 8.3 · Laravel Sanctum · MySQL 8 (spatial) · GDAL/ogr2ogr · Docker Compose.

## Status
Not scaffolded yet — see `../COPY-CONTEXT.md` (Phase 0).
