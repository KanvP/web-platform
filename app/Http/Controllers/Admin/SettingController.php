<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\SafeUrl;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    protected const TRANSLATABLE_KEYS = [
        'site_name', 'site_tagline', 'site_description',
        'site_footer_text', 'contact_address', 'ai_chat_title',
    ];

    protected const KEYS = [
        'site_name', 'site_tagline', 'site_description', 'site_primary_color',
        'site_accent_color', 'site_footer_text', 'contact_address',
        'contact_phone', 'contact_email', 'social_facebook', 'social_youtube',
        'ai_enabled', 'ai_provider', 'ai_base_url', 'ai_model', 'ai_system_prompt',
        'ai_temperature', 'ai_max_tokens', 'ai_chat_title',
    ];

    public function index(): Response
    {
        $settings = [];
        foreach (self::KEYS as $key) {
            $settings[$key] = Setting::get($key, '');
        }

        foreach (['en', 'zh', 'vi'] as $lang) {
            foreach (self::TRANSLATABLE_KEYS as $key) {
                $settings["{$key}_{$lang}"] = Setting::get("{$key}_{$lang}", '');
            }
        }

        $apiKey = Setting::getSecret('ai_api_key');
        $apiKeyHint = '';
        if ($apiKey !== '') {
            $apiKeyHint = strlen($apiKey) > 8 ? '••••••••'.substr($apiKey, -4) : '••••••••';
        }

        return Inertia::render('admin/Settings/Index', [
            'settings' => [
                ...$settings,
                'site_logo_url' => Setting::publicData()['logo_url'],
                'ai_enabled' => (bool) Setting::get('ai_enabled', false),
                'ai_api_key_set' => $apiKey !== '',
                'ai_api_key_hint' => $apiKeyHint,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $localizedRules = [];
        foreach (['en', 'zh', 'vi'] as $lang) {
            $localizedRules["site_name_{$lang}"] = ['nullable', 'string', 'max:255'];
            $localizedRules["site_tagline_{$lang}"] = ['nullable', 'string', 'max:255'];
            $localizedRules["site_description_{$lang}"] = ['nullable', 'string', 'max:2000'];
            $localizedRules["site_footer_text_{$lang}"] = ['nullable', 'string', 'max:2000'];
            $localizedRules["contact_address_{$lang}"] = ['nullable', 'string', 'max:255'];
            $localizedRules["ai_chat_title_{$lang}"] = ['nullable', 'string', 'max:120'];
        }

        $data = $request->validate([
            ...$localizedRules,
            'site_name' => ['required', 'string', 'max:255'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'site_description' => ['nullable', 'string', 'max:2000'],
            'site_primary_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'site_accent_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'site_footer_text' => ['nullable', 'string', 'max:2000'],
            'contact_address' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:100'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'social_facebook' => ['nullable', 'url:http,https', 'max:255'],
            'social_youtube' => ['nullable', 'url:http,https', 'max:255'],
            'ai_enabled' => ['nullable', 'boolean'],
            'ai_provider' => ['required', 'in:openai,gemini,deepseek,openrouter,groq,xai,mistral,together,custom'],
            'ai_base_url' => [
                'required',
                'url:http,https',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! SafeUrl::isSafeOutboundEndpoint($value)) {
                        $fail('AI Base URL ຕ້ອງເປັນ HTTPS ທີ່ປອດໄພ ແລະ ບໍ່ສາມາດຊີ້ໄປຍັງເຄືອຂ່າຍພາຍໃນໄດ້.');
                    }
                },
            ],
            'ai_model' => ['required', 'string', 'max:120'],
            'ai_api_key' => ['nullable', 'string', 'max:500'],
            'ai_system_prompt' => ['nullable', 'string', 'max:4000'],
            'ai_temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'ai_max_tokens' => ['nullable', 'integer', 'min:100', 'max:4000'],
            'ai_chat_title' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_ai_api_key' => ['nullable', 'boolean'],
        ]);

        $previousBaseUrl = (string) Setting::get('ai_base_url', '');
        $previousHost = strtolower((string) (parse_url($previousBaseUrl, PHP_URL_HOST) ?? ''));
        $newHost = strtolower((string) (parse_url((string) $data['ai_base_url'], PHP_URL_HOST) ?? ''));
        $hostChanged = $previousHost !== '' && $newHost !== '' && $previousHost !== $newHost;

        $oldLogo = Setting::get('site_logo');
        $logoFile = $request->file('logo');

        if ($logoFile instanceof UploadedFile) {
            if (is_string($oldLogo) && $oldLogo !== '') {
                Storage::disk('public')->delete($oldLogo);
            }

            $storedPath = $logoFile->store('site', 'public');
            if (is_string($storedPath) && $storedPath !== '') {
                $data['site_logo'] = $storedPath;
            }
        } elseif ($request->boolean('remove_logo') && is_string($oldLogo) && $oldLogo !== '') {
            Storage::disk('public')->delete($oldLogo);
            $data['site_logo'] = null;
        }

        if ($request->boolean('remove_ai_api_key')) {
            Setting::putSecret('ai_api_key', null);
        } elseif ($request->filled('ai_api_key')) {
            Setting::putSecret('ai_api_key', (string) $data['ai_api_key']);
        } elseif ($hostChanged) {
            // Prevent forwarding an existing secret API key to a different host.
            Setting::putSecret('ai_api_key', null);
        }

        unset($data['logo'], $data['remove_logo'], $data['remove_ai_api_key'], $data['ai_api_key']);

        $data['ai_enabled'] = $request->boolean('ai_enabled') ? '1' : '0';

        Setting::putMany($data, 'general');

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ບັນທຶກການຕັ້ງຄ່າສຳເລັດແລ້ວ.']);

        return back();
    }

    public function testAi(): JsonResponse
    {
        $apiKey = Setting::getSecret('ai_api_key');
        $baseUrl = rtrim((string) Setting::get('ai_base_url', 'https://api.openai.com/v1'), '/');
        $model = (string) Setting::get('ai_model', 'gpt-4o-mini');

        if ($apiKey === '') {
            return response()->json([
                'ok' => false,
                'message' => 'ຍັງບໍ່ມີ API Key. ກະລຸນາປ້ອນ API Key ແລະ ບັນທຶກກ່ອນ.',
            ]);
        }

        if (! SafeUrl::isSafeOutboundEndpoint($baseUrl)) {
            return response()->json([
                'ok' => false,
                'message' => 'AI Base URL ບໍ່ຖືກຕ້ອງ ຫຼື ບໍ່ໄດ້ຮັບອະນຸຍາດ.',
            ], 422);
        }

        $endpoint = str_ends_with($baseUrl, '/chat/completions')
            ? $baseUrl
            : $baseUrl.'/chat/completions';

        try {
            $response = Http::withToken($apiKey)
                ->withoutRedirecting()
                ->acceptJson()
                ->timeout(30)
                ->post($endpoint, [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'user', 'content' => 'ຕອບສັ້ນໆ: OK'],
                    ],
                    'max_tokens' => 10,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Admin AI connection test failed', ['message' => $exception->getMessage()]);

            return response()->json([
                'ok' => false,
                'message' => 'ບໍ່ສາມາດເຊື່ອມຕໍ່ກັບຜູ້ໃຫ້ບໍລິການ AI ໄດ້. ກະລຸນາກວດສອບ Base URL ຫຼື ການເຊື່ອມຕໍ່ເຄືອຂ່າຍ.',
            ]);
        }

        if (! $response->successful()) {
            $upstreamError = $response->json('error.message');
            $detail = is_string($upstreamError) && $upstreamError !== ''
                ? Str::limit($upstreamError, 300)
                : 'ກວດສອບ API Key / Model / Base URL.';

            return response()->json([
                'ok' => false,
                'message' => 'ຜິດພາດ '.$response->status().': '.$detail,
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'ເຊື່ອມຕໍ່ AI ສຳເລັດ! Model: '.$model,
        ]);
    }
}
