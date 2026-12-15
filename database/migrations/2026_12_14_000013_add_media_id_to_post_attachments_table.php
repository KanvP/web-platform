<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_attachments', function (Blueprint $table) {
            $table->foreignId('media_id')
                ->nullable()
                ->after('post_id')
                ->constrained('media')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('post_attachments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('media_id');
        });
    }
};
