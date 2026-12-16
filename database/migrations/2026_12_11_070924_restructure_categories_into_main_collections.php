<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;


return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            /*
            |--------------------------------------------------------------------------
            | 1. Create the three main collections
            |--------------------------------------------------------------------------
            */

            $now = now();

            $menId = DB::table('categories')
                ->where('slug', 'men')
                ->value('id');

            if (!$menId) {
                $menId = DB::table('categories')->insertGetId([
                    'name' => 'Men',
                    'slug' => 'men',
                    'description' => 'Men\'s collection',
                    'parent_id' => null,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $ladiesId = DB::table('categories')
                ->where('slug', 'ladies')
                ->value('id');

            if (!$ladiesId) {
                $ladiesId = DB::table('categories')->insertGetId([
                    'name' => 'Ladies',
                    'slug' => 'ladies',
                    'description' => 'Ladies\' collection',
                    'parent_id' => null,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $childrenId = DB::table('categories')
                ->where('slug', 'children')
                ->value('id');

            if (!$childrenId) {
                $childrenId = DB::table('categories')->insertGetId([
                    'name' => 'Children',
                    'slug' => 'children',
                    'description' => 'Children\'s collection',
                    'parent_id' => null,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 2. Find existing categories
            |--------------------------------------------------------------------------
            */

            $categorySlugs = [
                'men-shirt',
                'ladies-dress',
                'kitenge',
                'shoes',
                'watches',
                'jeans',
                'men-suite',
                'under-wear',
                'head-wear',
                'jacket',
                'ladies-suite',
            ];

            $categories = DB::table('categories')
                ->whereIn('slug', $categorySlugs)
                ->pluck('id', 'slug');

            foreach ($categorySlugs as $slug) {
                if (!$categories->has($slug)) {
                    throw new RuntimeException(
                        "Required category '{$slug}' was not found."
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 3. Organise men's categories
            |--------------------------------------------------------------------------
            */

            DB::table('categories')
                ->whereIn('id', [
                    $categories['men-shirt'],
                    $categories['shoes'],
                    $categories['watches'],
                    $categories['jeans'],
                    $categories['men-suite'],
                    $categories['under-wear'],
                    $categories['head-wear'],
                    $categories['jacket'],
                ])
                ->update([
                    'parent_id' => $menId,
                    'updated_at' => $now,
                ]);

            /*
            |--------------------------------------------------------------------------
            | 4. Organise ladies' categories
            |--------------------------------------------------------------------------
            */

            DB::table('categories')
                ->whereIn('id', [
                    $categories['ladies-dress'],
                    $categories['kitenge'],
                    $categories['ladies-suite'],
                ])
                ->update([
                    'parent_id' => $ladiesId,
                    'updated_at' => $now,
                ]);

            /*
            |--------------------------------------------------------------------------
            | 5. Split the existing underwear category
            |--------------------------------------------------------------------------
            */

            $mensUnderwearId = $categories['under-wear'];

            // Reuse the existing category for men's underwear.
            DB::table('categories')
                ->where('id', $mensUnderwearId)
                ->update([
                    'name' => "Men's Under Wear",
                    'slug' => 'mens-under-wear',
                    'parent_id' => $menId,
                    'updated_at' => $now,
                ]);

            // Create a separate category for ladies' underwear.
            $ladiesUnderwearId = DB::table('categories')
                ->where('slug', 'ladies-under-wear')
                ->value('id');

            if (!$ladiesUnderwearId) {
                $ladiesUnderwearId = DB::table('categories')->insertGetId([
                    'name' => 'Ladies Under Wear',
                    'slug' => 'ladies-under-wear',
                    'description' => 'Ladies\' underwear collection',
                    'parent_id' => $ladiesId,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Move Boxers into men's underwear.
            DB::table('products')
                ->where('category_id', $mensUnderwearId)
                ->whereRaw('LOWER(name) = ?', ['boxers'])
                ->update([
                    'category_id' => $mensUnderwearId,
                    'updated_at' => $now,
                ]);

            // Move ladies' products into ladies' underwear.
            DB::table('products')
                ->where('category_id', $mensUnderwearId)
                ->whereIn(DB::raw('LOWER(name)'), [
                    'ladies underpant',
                    'bras',
                ])
                ->update([
                    'category_id' => $ladiesUnderwearId,
                    'updated_at' => $now,
                ]);
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $now = now();

            $menId = DB::table('categories')
                ->where('slug', 'men')
                ->value('id');

            $ladiesId = DB::table('categories')
                ->where('slug', 'ladies')
                ->value('id');

            $mensUnderwearId = DB::table('categories')
                ->where('slug', 'mens-under-wear')
                ->value('id');

            $ladiesUnderwearId = DB::table('categories')
                ->where('slug', 'ladies-under-wear')
                ->value('id');

            /*
            |--------------------------------------------------------------------------
            | 1. Restore underwear products
            |--------------------------------------------------------------------------
            */

            if ($mensUnderwearId && $ladiesUnderwearId) {
                DB::table('products')
                    ->where('category_id', $ladiesUnderwearId)
                    ->update([
                        'category_id' => $mensUnderwearId,
                        'updated_at' => $now,
                    ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 2. Restore the original underwear category
            |--------------------------------------------------------------------------
            */

            if ($mensUnderwearId) {
                DB::table('categories')
                    ->where('id', $mensUnderwearId)
                    ->update([
                        'name' => 'under-wear',
                        'slug' => 'under-wear',
                        'parent_id' => null,
                        'updated_at' => $now,
                    ]);
            }

            if ($ladiesUnderwearId) {
                DB::table('categories')
                    ->where('id', $ladiesUnderwearId)
                    ->delete();
            }

            /*
            |--------------------------------------------------------------------------
            | 3. Restore original category relationships
            |--------------------------------------------------------------------------
            */

            DB::table('categories')
                ->whereIn('slug', [
                    'men-shirt',
                    'shoes',
                    'watches',
                    'jeans',
                    'men-suite',
                    'head-wear',
                    'jacket',
                    'kitenge',
                    'ladies-dress',
                ])
                ->update([
                    'parent_id' => null,
                    'updated_at' => $now,
                ]);

            // Restore Ladies suite to its original parent.
            $ladiesDressId = DB::table('categories')
                ->where('slug', 'ladies-dress')
                ->value('id');

            if ($ladiesDressId) {
                DB::table('categories')
                    ->where('slug', 'ladies-suite')
                    ->update([
                        'parent_id' => $ladiesDressId,
                        'updated_at' => $now,
                    ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Remove the three main collections
            |--------------------------------------------------------------------------
            */

            DB::table('categories')
                ->whereIn('id', array_filter([
                    $menId,
                    $ladiesId,
                    DB::table('categories')
                        ->where('slug', 'children')
                        ->value('id'),
                ]))
                ->delete();
        });
    }
};