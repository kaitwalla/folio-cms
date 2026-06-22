<?php

namespace Database\Seeders;

use App\Models\ContentType;
use App\Models\Taxonomy;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        ContentType::query()->updateOrCreate(
            ['key' => 'article'],
            [
                'label' => 'Article',
                'label_plural' => 'Articles',
                'is_routable' => true,
                'route_pattern' => '/blog/{slug}',
                'supports' => ['revisions', 'taxonomy', 'seo'],
                'field_schema' => [
                    [
                        'key' => 'subtitle',
                        'label' => 'Subtitle',
                        'type' => 'text',
                        'store' => 'value_string',
                        'required' => false,
                        'rules' => ['string', 'max:255'],
                        'filterable' => false,
                        'config' => [],
                    ],
                ],
            ],
        );

        ContentType::query()->updateOrCreate(
            ['key' => 'page'],
            [
                'label' => 'Page',
                'label_plural' => 'Pages',
                'is_routable' => true,
                'route_pattern' => '/{slug}',
                'supports' => ['revisions', 'seo'],
                'field_schema' => [],
                'is_hierarchical' => true,
            ],
        );

        ContentType::query()->updateOrCreate(
            ['key' => 'product'],
            [
                'label' => 'Product',
                'label_plural' => 'Products',
                'is_routable' => true,
                'route_pattern' => '/products/{slug}',
                'supports' => ['revisions', 'taxonomy', 'seo'],
                'field_schema' => [
                    [
                        'key' => 'price',
                        'label' => 'Price',
                        'type' => 'decimal',
                        'store' => 'value_decimal',
                        'required' => true,
                        'rules' => ['numeric', 'min:0'],
                        'filterable' => true,
                        'config' => ['step' => '0.01', 'prefix' => '$'],
                    ],
                ],
            ],
        );

        Taxonomy::query()->updateOrCreate(
            ['key' => 'category'],
            ['label' => 'Category', 'hierarchical' => true],
        );

        Taxonomy::query()->updateOrCreate(
            ['key' => 'tag'],
            ['label' => 'Tag', 'hierarchical' => false],
        );
    }
}
