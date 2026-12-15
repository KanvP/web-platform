<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incident_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name');
            $table->json('translations')->nullable();
            $table->string('color', 20)->default('#C8102E');
            $table->integer('sort_order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            [
                'slug' => 'general',
                'name' => 'ບັນຫາທົ່ວໄປ',
                'translations' => json_encode([
                    'en' => ['name' => 'General Issue'],
                    'zh' => ['name' => '一般问题'],
                    'vi' => ['name' => 'Vấn đề chung'],
                ]),
                'color' => '#2563EB',
                'sort_order' => 1,
            ],
            [
                'slug' => 'service',
                'name' => 'ການບໍລິການພາກລັດ',
                'translations' => json_encode([
                    'en' => ['name' => 'Public Service'],
                    'zh' => ['name' => '公共服务'],
                    'vi' => ['name' => 'Dịch vụ công'],
                ]),
                'color' => '#0F766E',
                'sort_order' => 2,
            ],
            [
                'slug' => 'technical',
                'name' => 'ບັນຫາດ້ານເຕັກນິກ / ລະບົບ',
                'translations' => json_encode([
                    'en' => ['name' => 'Technical / System'],
                    'zh' => ['name' => '技术与系统问题'],
                    'vi' => ['name' => 'Sự cố kỹ thuật / Hệ thống'],
                ]),
                'color' => '#6D28D9',
                'sort_order' => 3,
            ],
            [
                'slug' => 'emergency',
                'name' => 'ເຫດສຸກເສີນ / ເຫດດ່ວນ',
                'translations' => json_encode([
                    'en' => ['name' => 'Emergency / Urgent'],
                    'zh' => ['name' => '紧急事件'],
                    'vi' => ['name' => 'Sự cố khẩn cấp'],
                ]),
                'color' => '#DC2626',
                'sort_order' => 4,
            ],
            [
                'slug' => 'complaint',
                'name' => 'ຄຳຮ້ອງທຸກ / ຂໍ້ສະເໜີ',
                'translations' => json_encode([
                    'en' => ['name' => 'Complaint / Suggestion'],
                    'zh' => ['name' => '投诉与建议'],
                    'vi' => ['name' => 'Khiếu nại / Kiến nghị'],
                ]),
                'color' => '#D97706',
                'sort_order' => 5,
            ],
            [
                'slug' => 'other',
                'name' => 'ອື່ນໆ',
                'translations' => json_encode([
                    'en' => ['name' => 'Other'],
                    'zh' => ['name' => '其他'],
                    'vi' => ['name' => 'Khác'],
                ]),
                'color' => '#475569',
                'sort_order' => 6,
            ],
        ];

        foreach ($defaults as $row) {
            DB::table('incident_categories')->insert([
                ...$row,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_categories');
    }
};
