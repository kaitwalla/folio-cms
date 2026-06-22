<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_types', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label');
            $table->string('label_plural');
            $table->boolean('is_routable')->default(true);
            $table->string('route_pattern')->nullable();
            $table->jsonb('supports')->default('[]');
            $table->jsonb('field_schema')->default('[]');
            $table->boolean('is_hierarchical')->default(false);
            $table->timestamps();
        });

        Schema::create('content_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('content_type_id')->constrained()->cascadeOnDelete();
            $table->string('slug');
            $table->string('title');
            $table->enum('status', ['draft', 'scheduled', 'published', 'archived'])->default('draft');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('content_entries')->nullOnDelete();
            $table->jsonb('body_blocks')->default('[]');
            $table->jsonb('seo')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('locale', 12)->default('en');
            $table->uuid('translation_group')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['content_type_id', 'slug', 'locale']);
            $table->index(['status', 'published_at']);
            $table->index('translation_group');
        });

        Schema::create('field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_entry_id')->constrained()->cascadeOnDelete();
            $table->string('field_key');
            $table->string('value_string')->nullable();
            $table->bigInteger('value_int')->nullable();
            $table->decimal('value_decimal', 16, 4)->nullable();
            $table->timestamp('value_date')->nullable();
            $table->jsonb('value_json')->nullable();

            $table->unique(['content_entry_id', 'field_key']);
            $table->index(['field_key', 'value_string']);
            $table->index(['field_key', 'value_int']);
            $table->index(['field_key', 'value_decimal']);
            $table->index(['field_key', 'value_date']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX field_values_json_gin ON field_values USING gin (value_json)');
        }

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('disk')->default('s3');
            $table->string('path');
            $table->string('mime');
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt')->nullable();
            $table->jsonb('focal')->nullable();
            $table->jsonb('variants')->default('[]');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mediables', function (Blueprint $table) {
            $table->foreignId('media_id')->constrained()->cascadeOnDelete();
            $table->morphs('mediable');
            $table->string('role')->default('attachment');
            $table->unsignedInteger('position')->default(0);
            $table->primary(['media_id', 'mediable_id', 'mediable_type', 'role']);
        });

        Schema::create('taxonomies', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label');
            $table->boolean('hierarchical')->default(true);
            $table->timestamps();
        });

        Schema::create('terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('taxonomy_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('terms')->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->timestamps();

            $table->unique(['taxonomy_id', 'slug']);
        });

        Schema::create('termables', function (Blueprint $table) {
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->morphs('termable');
            $table->primary(['term_id', 'termable_id', 'termable_type']);
        });

        Schema::create('navigations', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label');
            $table->timestamps();
        });

        Schema::create('nav_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('navigation_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('url')->nullable();
            $table->nullableMorphs('linkable');
            $table->unsignedInteger('_lft')->default(0);
            $table->unsignedInteger('_rgt')->default(0);
            $table->foreignId('parent_id')->nullable();
            $table->timestamps();
        });

        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_entry_id')->constrained()->cascadeOnDelete();
            $table->jsonb('snapshot');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['content_entry_id', 'created_at']);
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from')->unique();
            $table->string('to');
            $table->unsignedSmallInteger('status')->default(301);
            $table->string('source')->default('manual');
            $table->timestamps();
        });

        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('key')->unique();
            $table->string('label');
            $table->jsonb('body_blocks')->default('[]');
            $table->timestamps();
        });

        Schema::create('import_map', function (Blueprint $table) {
            $table->string('source');
            $table->unsignedBigInteger('source_id');
            $table->morphs('target');
            $table->primary(['source', 'source_id', 'target_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_map');
        Schema::dropIfExists('blocks');
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('revisions');
        Schema::dropIfExists('nav_items');
        Schema::dropIfExists('navigations');
        Schema::dropIfExists('termables');
        Schema::dropIfExists('terms');
        Schema::dropIfExists('taxonomies');
        Schema::dropIfExists('mediables');
        Schema::dropIfExists('media');
        Schema::dropIfExists('field_values');
        Schema::dropIfExists('content_entries');
        Schema::dropIfExists('content_types');
    }
};
