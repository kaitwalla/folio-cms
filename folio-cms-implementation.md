# Folio CMS — Implementation Guide (Agent Build Spec)

A Laravel 11 + Filament 3 CMS with a typed, relational content model and a read-only WordPress importer. This document is the build target. Follow it top to bottom. Code is illustrative-but-concrete: column names, types, indexes, and method signatures are normative.

**Stack:** Laravel 11, PHP 8.3, Filament 3 / Livewire 3, PostgreSQL 16 (MySQL 8 fallback), Redis, Meilisearch via Scout, `spatie/laravel-permission`, `spatie/laravel-sluggable`, `kalnoy/nestedset`, Flysystem (S3/local), `intervention/image`.

> **Hard rule for the importer:** read-only against the WordPress source. No `DELETE`, `DROP`, `TRUNCATE`, `UPDATE`, or `INSERT` against WP. All WP DB access goes through a connection configured `'read'` only. Never refresh or wipe any database without explicit human confirmation.

---

## 0. Bootstrap

```bash
composer create-project laravel/laravel folio-cms
cd folio-cms
composer require filament/filament:"^3.2" spatie/laravel-permission spatie/laravel-sluggable \
  kalnoy/nestedset laravel/scout meilisearch/meilisearch-php intervention/image-laravel
php artisan filament:install --panels
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
```

`.env` essentials:

```
DB_CONNECTION=pgsql
SCOUT_DRIVER=meilisearch
MEILISEARCH_HOST=http://localhost:7700
QUEUE_CONNECTION=redis
CACHE_STORE=redis
FILESYSTEM_DISK=s3

# read-only WP source (importer)
WP_DB_HOST=
WP_DB_DATABASE=
WP_DB_USERNAME=
WP_DB_PASSWORD=
WP_TABLE_PREFIX=wp_
WP_UPLOADS_BASE_URL=
```

`config/database.php` — add a **read-only** WP connection. The `write` array points at an unroutable host so an accidental write throws instead of mutating the source:

```php
'wordpress' => [
    'driver' => 'mysql',
    'read'  => ['host' => env('WP_DB_HOST')],
    'write' => ['host' => '127.0.0.1', 'port' => 1], // deliberately dead: writes must fail
    'database' => env('WP_DB_DATABASE'),
    'username' => env('WP_DB_USERNAME'),
    'password' => env('WP_DB_PASSWORD'),
    'prefix'   => env('WP_TABLE_PREFIX', 'wp_'),
    'charset'  => 'utf8mb4',
    'strict'   => true,
],
```

---

## 1. Data Model

Design intent: replace WP's single `wp_posts` + unindexed `wp_postmeta` EAV with typed entities and a registry. Each concept WP overloads gets its own table.

### 1.1 Migration order

```
content_types
content_entries
field_values
media  +  mediables (polymorphic pivot)
taxonomies  ->  terms  ->  termables (polymorphic pivot)
navigations  ->  nav_items (nested set)
revisions
redirects
blocks (reusable patterns)
(spatie) roles / permissions / model_has_*
```

### 1.2 `content_types` — the registry

```php
Schema::create('content_types', function (Blueprint $t) {
    $t->id();
    $t->string('key')->unique();              // 'article','page','product'
    $t->string('label');
    $t->string('label_plural');
    $t->boolean('is_routable')->default(true);
    $t->string('route_pattern')->nullable();  // '/blog/{slug}'
    $t->jsonb('supports')->default('[]');      // ['revisions','taxonomy','comments','seo']
    $t->jsonb('field_schema')->default('[]');  // see 1.3
    $t->boolean('is_hierarchical')->default(false); // pages need parent_id
    $t->timestamps();
});
```

### 1.3 `field_schema` shape (stored in registry, drives admin + storage + validation)

Each field definition is an object. `store` names the typed column the value lands in.

```json
{
  "key": "price",
  "label": "Price",
  "type": "decimal",
  "store": "value_decimal",
  "required": true,
  "rules": ["numeric", "min:0"],
  "filterable": true,
  "config": { "step": "0.01", "prefix": "$" }
}
```

Canonical `type -> store` map (enforced in code, see §2.3):

| type | store column | notes |
|---|---|---|
| `text`, `slug`, `email`, `url`, `select` | `value_string` | indexed |
| `integer`, `boolean`, `relation_id` | `value_int` | indexed; bool as 0/1 |
| `decimal` | `value_decimal` | |
| `date`, `datetime` | `value_date` | |
| `richtext`, `repeater`, `json`, `media_ref` | `value_json` | GIN-indexed |

### 1.4 `content_entries` — lean spine

```php
Schema::create('content_entries', function (Blueprint $t) {
    $t->id();
    $t->uuid('uuid')->unique();
    $t->foreignId('content_type_id')->constrained()->cascadeOnDelete();
    $t->string('slug');
    $t->string('title');
    $t->enum('status', ['draft','scheduled','published','archived'])->default('draft');
    $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
    $t->foreignId('parent_id')->nullable()->constrained('content_entries')->nullOnDelete();
    $t->jsonb('body_blocks')->default('[]');   // §3
    $t->jsonb('seo')->nullable();              // {title,description,canonical,og:{}}
    $t->timestamp('published_at')->nullable();
    $t->string('locale', 12)->default('en');
    $t->uuid('translation_group')->nullable(); // links translations
    $t->softDeletes();
    $t->timestamps();

    $t->unique(['content_type_id','slug','locale']);
    $t->index(['status','published_at']);
    $t->index('translation_group');
});
```

### 1.5 `field_values` — the `wp_postmeta` replacement (typed, indexed)

```php
Schema::create('field_values', function (Blueprint $t) {
    $t->id();
    $t->foreignId('content_entry_id')->constrained()->cascadeOnDelete();
    $t->string('field_key');
    $t->string('value_string')->nullable();
    $t->bigInteger('value_int')->nullable();
    $t->decimal('value_decimal', 16, 4)->nullable();
    $t->timestamp('value_date')->nullable();
    $t->jsonb('value_json')->nullable();

    $t->unique(['content_entry_id','field_key']);
    $t->index(['field_key','value_string']);
    $t->index(['field_key','value_int']);
    $t->index(['field_key','value_date']);
});
// Postgres only: GIN index for JSON queries
DB::statement('CREATE INDEX field_values_json_gin ON field_values USING gin (value_json)');
```

This is the whole point: writers query `WHERE field_key='price' AND value_decimal > 50` against an indexed column instead of WP's `meta_value LONGTEXT` scan.

### 1.6 Media (real assets, not posts)

```php
Schema::create('media', function (Blueprint $t) {
    $t->id();
    $t->uuid('uuid')->unique();
    $t->string('disk')->default('s3');
    $t->string('path');                 // original
    $t->string('mime');
    $t->unsignedBigInteger('size');
    $t->unsignedInteger('width')->nullable();
    $t->unsignedInteger('height')->nullable();
    $t->string('alt')->nullable();
    $t->jsonb('focal')->nullable();     // {x,y} 0..1
    $t->jsonb('variants')->default('[]'); // [{key:'thumb',path,w,h}]
    $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
    $t->timestamps();
});
Schema::create('mediables', function (Blueprint $t) {
    $t->foreignId('media_id')->constrained()->cascadeOnDelete();
    $t->morphs('mediable');             // mediable_id, mediable_type
    $t->string('role')->default('attachment'); // 'hero','gallery',...
    $t->unsignedInteger('position')->default(0);
    $t->primary(['media_id','mediable_id','mediable_type','role']);
});
```

### 1.7 Taxonomy (polymorphic, FK-backed)

```php
Schema::create('taxonomies', function (Blueprint $t) {
    $t->id(); $t->string('key')->unique(); $t->string('label');
    $t->boolean('hierarchical')->default(true); $t->timestamps();
});
Schema::create('terms', function (Blueprint $t) {
    $t->id();
    $t->foreignId('taxonomy_id')->constrained()->cascadeOnDelete();
    $t->foreignId('parent_id')->nullable()->constrained('terms')->nullOnDelete();
    $t->string('name'); $t->string('slug');
    $t->timestamps();
    $t->unique(['taxonomy_id','slug']);
});
Schema::create('termables', function (Blueprint $t) {
    $t->foreignId('term_id')->constrained()->cascadeOnDelete();
    $t->morphs('termable');
    $t->primary(['term_id','termable_id','termable_type']);
});
```

### 1.8 Navigation (nested set, not posts)

```php
Schema::create('navigations', function (Blueprint $t) {
    $t->id(); $t->string('key')->unique(); $t->string('label'); $t->timestamps();
});
Schema::create('nav_items', function (Blueprint $t) {
    $t->id();
    $t->foreignId('navigation_id')->constrained()->cascadeOnDelete();
    $t->string('label');
    $t->string('url')->nullable();
    $t->nullableMorphs('linkable');     // link to a content_entry or term
    $t->unsignedInteger('_lft')->default(0); // kalnoy/nestedset
    $t->unsignedInteger('_rgt')->default(0);
    $t->foreignId('parent_id')->nullable();
    $t->timestamps();
});
```

### 1.9 Revisions, redirects

```php
Schema::create('revisions', function (Blueprint $t) {
    $t->id();
    $t->foreignId('content_entry_id')->constrained()->cascadeOnDelete();
    $t->jsonb('snapshot');              // full entry + field_values + body_blocks
    $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    $t->timestamps();
    $t->index(['content_entry_id','created_at']);
});
Schema::create('redirects', function (Blueprint $t) {
    $t->id();
    $t->string('from')->unique();       // path, leading slash, no host
    $t->string('to');
    $t->unsignedSmallInteger('status')->default(301);
    $t->string('source')->default('manual'); // 'manual','wp-import'
    $t->timestamps();
});
```

---

## 2. Domain Layer

### 2.1 `ContentEntry` model

```php
class ContentEntry extends Model
{
    use SoftDeletes, HasUuids, Searchable;

    protected $casts = [
        'body_blocks' => 'array', 'seo' => 'array', 'published_at' => 'datetime',
    ];

    public function type(): BelongsTo { return $this->belongsTo(ContentType::class, 'content_type_id'); }
    public function fieldValues(): HasMany { return $this->hasMany(FieldValue::class); }
    public function revisions(): HasMany { return $this->hasMany(Revision::class); }
    public function terms(): MorphToMany { return $this->morphToMany(Term::class, 'termable'); }
    public function media(): MorphToMany {
        return $this->morphToMany(Media::class, 'mediable')->withPivot(['role','position'])->orderBy('position');
    }

    public function scopePublished($q) {
        return $q->where('status','published')->where('published_at','<=', now());
    }

    // typed accessor: reads the right column for a field key
    public function field(string $key): mixed {
        $def = $this->type->fieldDef($key);            // throws if unknown
        $fv  = $this->fieldValues->firstWhere('field_key', $key);
        return $fv?->{$def['store']};
    }

    public function toSearchableArray(): array {
        return array_merge(
            ['id'=>$this->id,'title'=>$this->title,'slug'=>$this->slug,
             'type'=>$this->type->key,'status'=>$this->status,
             'body'=>BlockRenderer::toPlainText($this->body_blocks)],
            $this->searchableFields()                  // filterable typed fields, flattened
        );
    }
}
```

### 2.2 `ContentType` model + registry helpers

```php
class ContentType extends Model
{
    protected $casts = ['supports'=>'array','field_schema'=>'array'];

    public function fieldDef(string $key): array {
        foreach ($this->field_schema as $f) if ($f['key'] === $key) return $f;
        throw new UnknownFieldException("{$this->key}.{$key}");
    }
    public function supports(string $cap): bool { return in_array($cap, $this->supports, true); }
    public function filterableFields(): array {
        return array_values(array_filter($this->field_schema, fn($f)=>$f['filterable'] ?? false));
    }
}
```

### 2.3 Field type registry (single source of truth for `type -> store -> cast -> rules`)

```php
final class FieldTypes
{
    public const MAP = [
        'text'      => ['store'=>'value_string',  'cast'=>'string'],
        'select'    => ['store'=>'value_string',  'cast'=>'string'],
        'integer'   => ['store'=>'value_int',     'cast'=>'int'],
        'boolean'   => ['store'=>'value_int',     'cast'=>'bool'],
        'relation_id'=>['store'=>'value_int',     'cast'=>'int'],
        'decimal'   => ['store'=>'value_decimal', 'cast'=>'float'],
        'date'      => ['store'=>'value_date',    'cast'=>'datetime'],
        'datetime'  => ['store'=>'value_date',    'cast'=>'datetime'],
        'richtext'  => ['store'=>'value_json',    'cast'=>'array'],
        'repeater'  => ['store'=>'value_json',    'cast'=>'array'],
        'media_ref' => ['store'=>'value_json',    'cast'=>'array'],
        'json'      => ['store'=>'value_json',    'cast'=>'array'],
    ];
    public static function store(string $type): string {
        return self::MAP[$type]['store'] ?? throw new \InvalidArgumentException("Unknown field type {$type}");
    }
}
```

### 2.4 Writing field values (transactional upsert)

```php
class FieldWriter
{
    public function save(ContentEntry $entry, array $input): void {
        DB::transaction(function () use ($entry, $input) {
            foreach ($entry->type->field_schema as $def) {
                if (!array_key_exists($def['key'], $input)) continue;
                $store = FieldTypes::store($def['type']);
                FieldValue::updateOrCreate(
                    ['content_entry_id'=>$entry->id, 'field_key'=>$def['key']],
                    [$store => $this->coerce($def['type'], $input[$def['key']])]
                );
            }
        });
    }
    private function coerce(string $type, $v) { /* cast per FieldTypes::MAP */ }
}
```

### 2.5 Validation builder

Derive Laravel validation rules from `field_schema` at request time:

```php
$rules = collect($type->field_schema)->mapWithKeys(fn($f) => [
    "fields.{$f['key']}" => array_merge($f['required'] ?? false ? ['required'] : ['nullable'], $f['rules'] ?? []),
])->all();
```

### 2.6 Revisions

On every update where `$type->supports('revisions')`, snapshot **before** applying changes:

```php
Revision::create([
    'content_entry_id' => $entry->id,
    'user_id' => auth()->id(),
    'snapshot' => [
        'entry' => $entry->only(['title','slug','status','body_blocks','seo']),
        'fields'=> $entry->fieldValues->pluck(null,'field_key'),
    ],
]);
```

Restore = write snapshot back into a new draft, never destructive to current.

---

## 3. Block Content

`body_blocks` is an ordered array. Block envelope:

```json
{ "id":"b1", "type":"paragraph", "attrs":{}, "content":[ /* inline or child blocks */ ] }
```

Core block types: `paragraph`, `heading`, `image`, `gallery`, `embed`, `callout`, `columns`, `code`, `quote`, `list`, `pattern_ref`, `raw_html` (migration fallback).

`BlockRenderer` contract — one renderer per type, registered in a map:

```php
interface BlockRenderer { public function render(array $block): string; }       // -> HTML
interface BlockSerializer { public function toArray(array $block): array; }      // -> API JSON
// BlockRenderer::toPlainText() strips to text for search indexing
```

`pattern_ref` resolves to a row in `blocks` (reusable patterns) — replaces WP's reusable-block-as-post. `raw_html` exists so unknown imported markup round-trips without data loss.

---

## 4. Filament Admin (registry-driven)

Do **not** hand-code a Resource per type. One dynamic Resource reads `content_types`.

### 4.1 Dynamic resource

```php
class ContentEntryResource extends Resource
{
    protected static ?string $model = ContentEntry::class;

    public static function form(Form $form): Form {
        return $form->schema(fn (Get $get) =>
            FieldSchemaCompiler::toFilament(self::resolveType($get))   // builds Filament fields from field_schema
        );
    }
    public static function table(Table $table): Table {
        return $table
            ->columns([TextColumn::make('title')->searchable(),
                       BadgeColumn::make('status'),
                       TextColumn::make('type.label')])
            ->filters([SelectFilter::make('content_type_id')->relationship('type','label')]);
    }
}
```

`FieldSchemaCompiler::toFilament()` maps each `field_schema` entry to a Filament component:

| field type | Filament component |
|---|---|
| text/email/url/slug | `TextInput` |
| select | `Select` |
| integer/decimal | `TextInput->numeric()` |
| boolean | `Toggle` |
| date/datetime | `DateTimePicker` |
| richtext | `RichEditor` |
| repeater | `Repeater` |
| media_ref/gallery | custom `MediaPicker` |
| body_blocks | `Builder` (one Builder block per registered block type) |

### 4.2 Admin features (required)

- Scheduled publishing (status `scheduled` + `published_at`, released by a scheduled command).
- Draft preview tokens (signed URL, bypasses `published` scope).
- Revision compare + restore (diff two `snapshot` JSONs).
- Media library page with drag-drop, variant preview, focal-point picker.
- Field/action visibility gated by `spatie` permissions.
- **Recoverable trash** (soft deletes + restore). Destructive force-delete requires explicit confirm; nothing auto-purges.

---

## 5. WordPress Importer

`php artisan folio:import-wp {--source=db|wxr} {--file=} {--dry-run} {--since=}`

> Reads only. Source DB connection is `wordpress` (read-only). WXR path parses XML. Never writes to WP.

### 5.1 Pipeline

1. **Connect & profile** — enumerate post types, taxonomies, distinct `meta_key`s, attachment URLs, user roles. Output a profile report.
2. **Map** — load/confirm a mapping config (§5.3). Interactive wizard in admin, or `--map=config.json` on CLI.
3. **Dry run** — walk the source, build planned writes, emit a report (counts per type, fields, media, redirects). **No writes.**
4. **Execute** — batched, queued, transactional per batch.
5. **Validate** — link integrity, media reachable, every old permalink has a route or redirect.

### 5.2 Source reads (illustrative)

```php
// posts -> content_entries (note: read connection only)
DB::connection('wordpress')->table('posts')
  ->whereIn('post_status', ['publish','draft','pending','private'])
  ->whereNotIn('post_type', ['revision','nav_menu_item','attachment'])
  ->orderBy('ID')->chunkById(500, function ($rows) { /* transform */ });

// postmeta -> field_values (grouped by post)
DB::connection('wordpress')->table('postmeta')
  ->where('post_id', $wpId)->get(); // map meta_key via mapping config to field_key + store column
```

### 5.3 Mapping config shape

```json
{
  "post_types": {
    "post":    { "content_type": "article" },
    "page":    { "content_type": "page" },
    "product": { "content_type": "product" }
  },
  "meta": {
    "_price":      { "field": "price", "type": "decimal" },
    "subtitle":    { "field": "subtitle", "type": "text" },
    "_yoast_wpseo_metadesc": { "seo": "description" }
  },
  "taxonomies": { "category": "category", "post_tag": "tag" },
  "users": { "strategy": "match_by_email" }
}
```

### 5.4 Content transforms

- **Gutenberg/shortcode → blocks:** parse `<!-- wp:type -->` comment delimiters into Folio blocks via a transformer registry; unmatched markup → `raw_html` block (lossless). Common shortcodes (`[caption]`, `[gallery]`, `[embed]`) get dedicated handlers.
- **Permalinks:** preserve `post_name` as slug. If the resolved Folio route differs from the WP permalink, create a `redirects` row (`source='wp-import'`, 301).
- **Media:** for each attachment / inline `<img>`, fetch from `WP_UPLOADS_BASE_URL`, store to disk, create `media` + variants, rewrite references to Folio media UUIDs.
- **Authors:** match by email; create disabled users if absent; map WP roles → Folio roles.

### 5.5 Idempotency

Persist a `wp_id` ↔ `content_entry_id` map (small `import_map` table keyed by `source, source_id`). Re-running with `--since` updates only changed rows; never duplicates. Re-import upserts by `(source, source_id)`.

```php
Schema::create('import_map', function (Blueprint $t) {
    $t->string('source');               // 'wp'
    $t->unsignedBigInteger('source_id'); // wp ID
    $t->morphs('target');               // content_entries / media / terms
    $t->primary(['source','source_id','target_type']);
});
```

---

## 6. Frontend & API

### 6.1 Routing

Single catch-all resolves a path → `ContentEntry` via `route_pattern` of routable types; falls through to `redirects` before 404:

```php
Route::fallback(function (Request $r) {
    if ($e = ContentRouter::resolve($r->path())) return ContentController::show($e);
    if ($rd = Redirect::where('from','/'.$r->path())->first()) return redirect($rd->to, $rd->status);
    abort(404);
});
```

### 6.2 Theming

Blade view-namespace cascade: `theme::content.{type}` → `theme::content.default`. Child theme overrides parent by registering its view path first. Per-block partials: `theme::blocks.{type}`.

### 6.3 API

- REST + JSON:API auto-exposed per routable type at `/api/{type}` and `/api/{type}/{uuid}`.
- Filtering on `filterableFields()` maps to indexed `field_values` columns.
- Optional GraphQL via Lighthouse (schema generated from registry).
- Auth: Sanctum tokens / OAuth; per-type read/write scopes from `spatie` permissions.

---

## 7. Cross-Cutting

- **Search:** Scout → Meilisearch. `toSearchableArray()` flattens filterable typed fields. Re-index on save via observer.
- **Cache:** Redis tagged cache keyed by entry uuid + locale; `ContentEntry` observer flushes tags on `saved`/`deleted`. Block fragment caching per `pattern_ref`.
- **Media jobs:** queued variant generation (`thumb`, `md`, `lg`, responsive `srcset`), EXIF strip, optional WebP/AVIF.
- **Multilingual:** `locale` + `translation_group`; admin "translate" action clones structure into a new locale sharing the group uuid.
- **Audit:** activity log on content + permission changes.
- **Events:** `ContentSaving/Saved`, `EntryPublished`, `MediaIngested`, `ImportRowProcessed` — extension hook points.
- **Extensibility:** Laravel package auto-discovery + Filament plugin contracts; register block types, field types, importer transformers via service providers.

---

## 8. Build Order (do in this sequence)

1. Migrations §1 + `ContentType`, `ContentEntry`, `FieldValue` models, `FieldTypes` registry, `FieldWriter`.
2. Block schema + `BlockRenderer`/`Serializer` + core block renderers.
3. Dynamic Filament resource + `FieldSchemaCompiler` + Builder editor + media library.
4. Frontend router, theming cascade, block partials.
5. WordPress importer: profile → map → dry-run → execute → validate, with `import_map` idempotency. **Read-only, dry-run first.**
6. Scout search, redirects, REST/JSON:API, multilingual, caching.

## 9. Acceptance Checks

- [ ] Querying a typed field uses an index (`EXPLAIN` shows index scan, not seq scan on `field_values`).
- [ ] No content concept stored as another (no "menu as entry", no meta blob).
- [ ] Importer run twice produces zero duplicates (idempotent via `import_map`).
- [ ] Every WP permalink resolves or 301-redirects post-import.
- [ ] Unknown WP markup survives as `raw_html` with no data loss.
- [ ] Soft-deleted entries are recoverable; nothing force-deletes without explicit confirm.
- [ ] Importer cannot write to the WP source (write host is dead by config).
