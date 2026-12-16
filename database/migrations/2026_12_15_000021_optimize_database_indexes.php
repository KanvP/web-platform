<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop duplicate composite indexes already created in initial table migrations
        Schema::table('menus', function (Blueprint $table) {
            $table->dropIndex('menus_location_active_sort_idx');
        });

        Schema::table('widgets', function (Blueprint $table) {
            $table->dropIndex('widgets_location_active_sort_idx');
        });

        Schema::table('post_tag', function (Blueprint $table) {
            $table->index(['tag_id', 'post_id'], 'post_tag_tag_post_idx');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->index('created_at', 'posts_created_at_idx');
            $table->index(['locale', 'status', 'is_featured', 'published_at'], 'posts_hero_idx');
        });

        Schema::table('post_images', function (Blueprint $table) {
            $table->index(['post_id', 'sort_order', 'id'], 'post_images_post_sort_idx');
        });

        Schema::table('post_attachments', function (Blueprint $table) {
            $table->index(['post_id', 'id'], 'post_attachments_post_idx');
        });

        Schema::table('incident_attachments', function (Blueprint $table) {
            $table->index(['incident_report_id', 'id'], 'incident_attachments_report_idx');
        });

        Schema::table('media', function (Blueprint $table) {
            $table->index('created_at', 'media_created_at_idx');
        });

        Schema::table('tags', function (Blueprint $table) {
            $table->index(['locale', 'name'], 'tags_locale_name_idx');
        });
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->dropIndex('tags_locale_name_idx');
        });

        Schema::table('media', function (Blueprint $table) {
            $table->dropIndex('media_created_at_idx');
        });

        Schema::table('incident_attachments', function (Blueprint $table) {
            $table->dropIndex('incident_attachments_report_idx');
        });

        Schema::table('post_attachments', function (Blueprint $table) {
            $table->dropIndex('post_attachments_post_idx');
        });

        Schema::table('post_images', function (Blueprint $table) {
            $table->dropIndex('post_images_post_sort_idx');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex('posts_created_at_idx');
            $table->dropIndex('posts_hero_idx');
        });

        Schema::table('post_tag', function (Blueprint $table) {
            $table->dropIndex('post_tag_tag_post_idx');
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->index(['location', 'is_active', 'sort_order'], 'menus_location_active_sort_idx');
        });

        Schema::table('widgets', function (Blueprint $table) {
            $table->index(['location', 'is_active', 'sort_order'], 'widgets_location_active_sort_idx');
        });
    }
};
