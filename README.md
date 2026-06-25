# Folio CMS

Laravel 11 + Filament 3 CMS with typed relational content storage, registry-driven admin screens, and a read-only WordPress importer.

## Stack

- PHP 8.3
- Laravel 11
- Filament 3 / Livewire 3
- PostgreSQL 16
- Redis
- Meilisearch via Laravel Scout
- Spatie permissions/sluggable
- Kalnoy nested sets
- Intervention Image

## Docker

Build and start the full stack:

```bash
docker compose up --build -d
```

Run migrations and seed the starter content type registry:

```bash
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan db:seed --force
```

The app runs at:

```text
http://localhost:8000
```

## Verification

Run the PHP test suite:

```bash
docker run --rm -v "$PWD:/app" -w /app folio-cms-php php artisan test
```

Build frontend assets:

```bash
docker run --rm -v "$PWD:/app" -v /private/tmp/folio-cms-node-modules:/app/node_modules -w /app node:24-alpine sh -lc 'npm install && npm run build'
```

Check the typed field index in PostgreSQL:

```bash
docker compose exec -T postgres psql -U folio -d folio -c "SET enable_seqscan=off; EXPLAIN SELECT * FROM field_values WHERE field_key = 'price' AND value_decimal > 50 ORDER BY value_decimal;"
```

## Plugins and Themes

Manage extensions in `config/folio.php`.

Plugins implement `App\Folio\FolioPlugin` and can register block renderers, field types, and theme paths through the `App\Folio\Folio` registry.

Themes are ordered Blade view paths. The active theme is selected with `FOLIO_THEME`, and child themes may declare a `parent`. Content views resolve through `theme::content.{type}` with a fallback to `theme::content.default`; block rendering prefers `theme::blocks.{type}` before falling back to PHP renderers.

## WordPress Importer

The importer reads from the `wordpress` database connection only. Its write host is deliberately set to `127.0.0.1:1` so accidental writes to the source fail.

Dry run:

```bash
docker compose exec -T app php artisan folio:import-wp --source=db --map=/app/import-map.json --dry-run
```

Execute after reviewing the dry-run report:

```bash
docker compose exec -T app php artisan folio:import-wp --source=db --map=/app/import-map.json
```

Mapped SEO metadata is preserved when mapping entries use the `{"seo": "description"}` shape. Imported records are idempotent through `import_map`.

## API

Published routable content is exposed at:

```text
GET /api/{type}
GET /api/{type}/{uuid}
```

Filterable fields declared in `content_types.field_schema` can be queried by equality:

```text
/api/product?price=50
/api/product?filter[price][eq]=50
```

Supported indexed operators:

```text
filter[price][gt]=50
filter[price][gte]=50
filter[price][lt]=100
filter[price][lte]=100
filter[price][in]=10,20,30
```

Media uploads require Sanctum authentication:

```text
POST /api/media
```

The upload pipeline stores image metadata and generates WebP variants.

## Admin

Filament is mounted at `/admin`.

Create an admin user with:

```bash
docker compose exec -T app php artisan make:filament-user
```
