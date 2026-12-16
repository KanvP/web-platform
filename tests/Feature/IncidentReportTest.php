<?php

use App\Models\IncidentCategory;
use App\Models\IncidentReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('public user can submit an incident report with optional attachments and track status', function () {
    Storage::fake('local');

    $pdf = UploadedFile::fake()->create('evidence.pdf', 120, 'application/pdf');
    $img = UploadedFile::fake()->image('photo.jpg', 800, 600);

    $response = $this->post('/report', [
        'category' => 'emergency',
        'priority' => 'urgent',
        'title' => 'ແຈ້ງເຫດທໍ່ນ້ຳປະປາແຕກ',
        'location' => 'ບ້ານໂພນໄຊ, ເມືອງໄຊເສດຖາ',
        'description' => 'ພົບເຫັນທໍ່ນ້ຳປະປາແຕກບໍລິເວນໜ້າໂຮງຮຽນ.',
        'reporter_name' => 'ທ້າວ ສົມຊາຍ',
        'reporter_phone' => '020 5555 1234',
        'reporter_email' => 'somchai@example.com',
        'attachments' => [$pdf, $img],
    ]);

    $report = IncidentReport::query()->with('attachments')->firstOrFail();

    $response->assertRedirect(route('report.create', ['ref' => $report->reference_code]));
    expect($report->reference_code)->toStartWith('INC-');
    expect($report->status)->toBe('pending');
    expect($report->attachments)->toHaveCount(2);

    foreach ($report->attachments as $attachment) {
        Storage::disk('local')->assertExists($attachment->path);
    }

    // Track status publicly by reference code
    $this->get('/report?ref='.$report->reference_code)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Report')
            ->where('trackedReport.reference_code', $report->reference_code)
            ->where('trackedReport.status', 'pending')
            ->has('trackedReport.attachments', 2)
        );
});

test('public user can submit an incident report without attachments', function () {
    $this->post('/report', [
        'category' => 'general',
        'priority' => 'normal',
        'title' => 'ຂໍ້ສະເໜີປັບປຸງເວັບໄຊ',
        'description' => 'ຢາກໃຫ້ເພີ່ມຂໍ້ມູນຕິດຕໍ່ເພີ່ມເຕີມ.',
        'reporter_name' => 'ນາງ ແກ້ວ',
    ])->assertRedirect();

    $report = IncidentReport::query()->firstOrFail();
    expect($report->attachments()->count())->toBe(0);
});

test('admin can view, update, download attachments, and delete incident reports', function () {
    Storage::fake('local');

    $admin = User::factory()->create(['role' => 'admin']);
    $pdf = UploadedFile::fake()->create('document.pdf', 80, 'application/pdf');

    $this->post('/report', [
        'category' => 'service',
        'priority' => 'high',
        'title' => 'ບັນຫາການຍື່ນເອກະສານ',
        'description' => 'ລະບົບອັບໂຫຼດຊ້າ.',
        'reporter_name' => 'ທ້າວ ບຸນມີ',
        'attachments' => [$pdf],
    ])->assertRedirect();

    $report = IncidentReport::query()->with('attachments')->firstOrFail();
    $attachment = $report->attachments->first();

    // Guest cannot access admin reports or download private attachment
    $this->get('/admin/reports')->assertRedirect('/login');
    $this->get(route('admin.reports.attachments.download', $attachment->id))->assertRedirect('/login');

    // Admin can list and filter reports
    $this->actingAs($admin)
        ->get('/admin/reports?status=pending')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Reports/Index')
            ->has('reports.data', 1)
            ->where('reports.data.0.reference_code', $report->reference_code)
        );

    // Admin can download attachment
    $this->actingAs($admin)
        ->get(route('admin.reports.attachments.download', $attachment->id))
        ->assertOk();

    // Admin can update status and reply note
    $this->actingAs($admin)
        ->put("/admin/reports/{$report->id}", [
            'status' => 'resolved',
            'priority' => 'high',
            'admin_note' => 'ໄດ້ດຳເນີນການແກ້ໄຂຮຽບຮ້ອຍແລ້ວ.',
        ])
        ->assertRedirect();

    $report->refresh();
    expect($report->status)->toBe('resolved');
    expect($report->admin_note)->toBe('ໄດ້ດຳເນີນການແກ້ໄຂຮຽບຮ້ອຍແລ້ວ.');
    expect($report->handled_by)->toBe($admin->id);
    expect($report->resolved_at)->not->toBeNull();

    // Admin can delete report and its attachment file is removed from disk
    $storedPath = $attachment->path;
    $this->actingAs($admin)
        ->delete("/admin/reports/{$report->id}")
        ->assertRedirect();

    expect(IncidentReport::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($storedPath);
});

test('admin can create, update, reorder, and delete incident categories', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post('/admin/report-categories', [
            'name' => 'ບັນຫາໄຟຟ້າ',
            'color' => '#EA580C',
            'is_active' => true,
            'translations' => [
                'en' => ['name' => 'Electricity Issue'],
                'zh' => ['name' => '电力问题'],
                'vi' => ['name' => 'Sự cố điện'],
            ],
        ])
        ->assertRedirect();

    $cat = IncidentCategory::query()->where('name', 'ບັນຫາໄຟຟ້າ')->firstOrFail();
    expect($cat->translated('name', 'en'))->toBe('Electricity Issue');

    // Public report accepts the newly created custom category
    $this->post('/report', [
        'category' => $cat->slug,
        'priority' => 'high',
        'title' => 'ໄຟຟ້າດັບໃນບ້ານ',
        'description' => 'ໄຟຟ້າດັບຕັ້ງແຕ່ຕອນເຊົ້າ.',
        'reporter_name' => 'ທ້າວ ຄຳ',
    ])->assertRedirect();

    expect(IncidentReport::query()->where('category', $cat->slug)->exists())->toBeTrue();

    // Admin updates category
    $this->actingAs($admin)
        ->put("/admin/report-categories/{$cat->id}", [
            'name' => 'ໄຟຟ້າ ແລະ ພະລັງງານ',
            'color' => '#D97706',
            'is_active' => true,
            'translations' => [
                'en' => ['name' => 'Electricity & Power'],
            ],
        ])
        ->assertRedirect();

    expect($cat->fresh()->name)->toBe('ໄຟຟ້າ ແລະ ພະລັງງານ');

    // Admin reorders categories
    $allIds = IncidentCategory::query()->ordered()->pluck('id')->reverse()->values()->all();
    $this->actingAs($admin)
        ->post('/admin/report-categories/reorder', [
            'ordered_ids' => $allIds,
        ])
        ->assertRedirect();

    expect(IncidentCategory::query()->find($allIds[0])->sort_order)->toBe(1);

    // Admin deletes category
    $this->actingAs($admin)
        ->delete("/admin/report-categories/{$cat->id}")
        ->assertRedirect();

    expect(IncidentCategory::query()->whereKey($cat->id)->exists())->toBeFalse();

    // Creating incident category without color falls back to default without crashing
    $this->actingAs($admin)
        ->post('/admin/report-categories', [
            'name' => 'ບັນຫານ້ຳປະປາ',
            'is_active' => true,
        ])
        ->assertRedirect();

    $waterCat = IncidentCategory::query()->where('name', 'ບັນຫານ້ຳປະປາ')->firstOrFail();
    expect($waterCat->color)->toBe('#C8102E');
});
