<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->index(['locale', 'status', 'published_at'], 'posts_locale_status_published_idx');
            $table->index(['category_id', 'locale', 'status', 'published_at'], 'posts_cat_locale_status_pub_idx');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->index(['is_active', 'parent_id', 'sort_order'], 'categories_active_parent_sort_idx');
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->index(['location', 'is_active', 'sort_order'], 'menus_location_active_sort_idx');
        });

        Schema::table('widgets', function (Blueprint $table) {
            $table->index(['location', 'is_active', 'sort_order'], 'widgets_location_active_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex('posts_locale_status_published_idx');
            $table->dropIndex('posts_cat_locale_status_pub_idx');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('categories_active_parent_sort_idx');
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->dropIndex('menus_location_active_sort_idx');
        });

        Schema::table('widgets', function (Blueprint $table) {
            $table->dropIndex('widgets_location_active_sort_idx');
        });
    }
};
