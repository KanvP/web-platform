<?php

use App\Actions\Fortify\CreateNewUser;
use App\Models\IncidentAttachment;
use App\Models\IncidentReport;
use App\Models\Setting;
use App\Models\User;
use App\Support\HtmlSanitizer;
use App\Support\SafeUrl;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('responses include hardened security headers and sensitive routes disable caching', function () {
    $public = $this->get(route('home'))->assertOk();
    $public->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeader('Permissions-Policy')
        ->assertHeader('Content-Security-Policy');

    $csp = (string) $public->headers->get('Content-Security-Policy');
    expect($csp)->toContain("object-src 'none'")
        ->and($csp)->toContain("frame-ancestors 'self'")
        ->and($csp)->toContain("base-uri 'self'");

    $login = $this->get(route('login'))->assertOk();
    expect((string) $login->headers->get('Cache-Control'))
        ->toContain('no-store')
        ->toContain('private');

    $admin = User::factory()->create(['role' => 'admin']);
    $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    expect((string) $dashboard->headers->get('Cache-Control'))
        ->toContain('no-store')
        ->toContain('private');
});

test('inertia shared auth.user exposes only allowlisted fields', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'two_factor_secret' => 'super-secret-value',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.id', $admin->id)
            ->where('auth.user.email', $admin->email)
            ->where('auth.user.role', 'admin')
            ->missing('auth.user.password')
            ->missing('auth.user.remember_token')
            ->missing('auth.user.two_factor_secret')
            ->missing('auth.user.two_factor_recovery_codes')
            ->missing('auth.user.created_at')
            ->missing('auth.user.updated_at')
        );
});

test('safe url blocks SSRF vectors including userinfo, non-443 ports, IPv6 loopback, mapped IPv6, and metadata ranges', function () {
    expect(SafeUrl::isSafeOutboundEndpoint('https://api.openai.com/v1'))->toBeTrue()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://api.openai.com:443/v1'))->toBeTrue()
        ->and(SafeUrl::isSafeOutboundEndpoint('http://api.openai.com/v1'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://user:pass@api.openai.com/v1'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://api.openai.com:8443/v1'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://localhost/v1'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://localhost./v1'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://metadata.google.internal/computeMetadata/v1'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://127.0.0.1/v1'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://169.254.169.254/latest/meta-data'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://100.100.100.200/latest/meta-data'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://[::1]/v1'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://[::ffff:127.0.0.1]/v1'))->toBeFalse()
        ->and(SafeUrl::isSafeOutboundEndpoint('https://[::ffff:169.254.169.254]/v1'))->toBeFalse();
});

test('safe url sanitizes malicious uploaded filenames while preserving unicode names', function () {
    expect(SafeUrl::sanitizeFileName("../../etc/passwd\r\nX-Injected: 1"))->toBe('passwdX-Injected 1')
        ->and(SafeUrl::sanitizeFileName("..\\..\\shell.php\0.png"))->toBe('shell.php.png')
        ->and(SafeUrl::sanitizeFileName('....'))->toBe('file')
        ->and(SafeUrl::sanitizeFileName('ລາຍງານ-2026.pdf'))->toBe('ລາຍງານ-2026.pdf');
});

test('ai endpoints refuse HTTP redirects to prevent SSRF redirect bypass', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Setting::put('ai_enabled', '1', 'general');
    Setting::put('ai_base_url', 'https://api.openai.com/v1', 'general');
    Setting::put('ai_model', 'gpt-4o-mini', 'general');
    Setting::putSecret('ai_api_key', 'sk-test-1234567890');

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => Http::response(
            '',
            302,
            ['Location' => 'http://169.254.169.254/latest/meta-data'],
        ),
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.settings.test-ai'))
        ->assertOk()
        ->assertJson(['ok' => false]);

    $chatResponse = $this->postJson(route('chat.send'), [
        'message' => 'ສະບາຍດີ',
    ])->assertOk();

    expect((string) $chatResponse->json('reply'))->toContain('ຂໍ້ຜິດພາດ');

    Http::assertNotSent(fn ($request) => str_contains($request->url(), '169.254.169.254'));
});

test('incident attachment download enforces path boundary and nosniff header', function () {
    Storage::fake('local');
    Storage::disk('local')->put('incidents/2026/04/evidence.pdf', '%PDF-1.4 test');
    Storage::disk('local')->put('secret.txt', 'private-secret');

    $admin = User::factory()->create(['role' => 'admin']);
    $report = IncidentReport::query()->create([
        'reference_code' => 'INC-20260401-ABCDE123',
        'category' => 'general',
        'priority' => 'normal',
        'status' => 'pending',
        'title' => 'Test incident',
        'description' => 'Description',
        'reporter_name' => 'Reporter',
    ]);

    $validAttachment = IncidentAttachment::query()->create([
        'incident_report_id' => $report->id,
        'name' => 'evidence',
        'file_name' => 'evidence.pdf',
        'path' => 'incidents/2026/04/evidence.pdf',
        'mime_type' => 'application/pdf',
        'size' => 13,
    ]);

    $traversalAttachment = IncidentAttachment::query()->create([
        'incident_report_id' => $report->id,
        'name' => 'secret',
        'file_name' => 'secret.txt',
        'path' => 'incidents/../secret.txt',
        'mime_type' => 'text/plain',
        'size' => 14,
    ]);

    $outsideAttachment = IncidentAttachment::query()->create([
        'incident_report_id' => $report->id,
        'name' => 'outside',
        'file_name' => 'secret.txt',
        'path' => 'secret.txt',
        'mime_type' => 'text/plain',
        'size' => 14,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.attachments.download', $validAttachment))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($admin)
        ->get(route('admin.reports.attachments.download', $traversalAttachment))
        ->assertNotFound();

    $this->actingAs($admin)
        ->get(route('admin.reports.attachments.download', $outsideAttachment))
        ->assertNotFound();
});

test('html sanitizer strips html comments along with dangerous tags', function () {
    $dirty = '<p>Safe<!-- [if IE]><script>alert(1)</script><![endif] --> text</p><svg onload="alert(1)"></svg>';
    $clean = HtmlSanitizer::clean($dirty);

    expect($clean)->toBe('<p>Safe text</p>');
});

test('registration action normalizes mixed-case email addresses', function () {
    $action = new CreateNewUser;
    $user = $action->create([
        'name' => '  Test User  ',
        'email' => '  Mixed.Case@Example.COM  ',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ]);

    expect($user->name)->toBe('Test User')
        ->and($user->email)->toBe('mixed.case@example.com');
});

test('locale switch sets httponly lax cookie', function () {
    $response = $this->post(route('locale.switch'), ['locale' => 'en'])
        ->assertRedirect();

    $cookies = collect($response->headers->getCookies());
    $localeCookie = $cookies->first(fn ($cookie) => $cookie->getName() === 'app_locale');

    expect($localeCookie)->not->toBeNull()
        ->and($localeCookie->isHttpOnly())->toBeTrue()
        ->and(strtolower((string) $localeCookie->getSameSite()))->toBe('lax');
});

test('database seeder refuses to run in production environment', function () {
    $originalEnv = app()->environment();
    app()->detectEnvironment(fn () => 'production');

    try {
        expect(fn () => (new DatabaseSeeder)->run())
            ->toThrow(RuntimeException::class);
    } finally {
        app()->detectEnvironment(fn () => $originalEnv);
    }
});
