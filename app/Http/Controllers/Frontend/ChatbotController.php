<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'history' => ['nullable', 'array', 'max:12'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.content' => ['required_with:history', 'string', 'max:4000'],
        ]);

        if (! (bool) Setting::get('ai_enabled', false)) {
            return response()->json([
                'reply' => 'ລະບົບ AI ຍັງບໍ່ໄດ້ເປີດໃຊ້ງານ. ກະລຸນາຕິດຕໍ່ຜູ້ດູແລລະບົບ.',
            ], 200);
        }

        $apiKey = Setting::getSecret('ai_api_key');
        $baseUrl = rtrim((string) Setting::get('ai_base_url', 'https://api.openai.com/v1'), '/');
        $model = (string) Setting::get('ai_model', 'gpt-4o-mini');

        if ($apiKey === '') {
            return response()->json([
                'reply' => 'ລະບົບ AI ຍັງບໍ່ມີ API Key. ກະລຸນາໃຫ້ຜູ້ດູແລລະບົບຕັ້ງຄ່າ.',
            ], 200);
        }

        $messages = [[
            'role' => 'system',
            'content' => $this->systemPrompt($validated['message']),
        ]];

        foreach (array_slice($validated['history'] ?? [], -8) as $entry) {
            $messages[] = [
                'role' => $entry['role'],
                'content' => $entry['content'],
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $validated['message']];

        $endpoint = str_ends_with($baseUrl, '/chat/completions')
            ? $baseUrl
            : $baseUrl.'/chat/completions';

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(60)
                ->post($endpoint, [
                    'model' => $model,
                    'messages' => $messages,
                    'temperature' => (float) Setting::get('ai_temperature', 0.4),
                    'max_tokens' => (int) Setting::get('ai_max_tokens', 800),
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('AI chat connection failed', ['message' => $exception->getMessage()]);

            return response()->json([
                'reply' => 'ບໍ່ສາມາດເຊື່ອມຕໍ່ກັບຜູ້ໃຫ້ບໍລິການ AI ໄດ້. ກະລຸນາລອງໃໝ່ພາຍຫຼັງ.',
            ], 200);
        }

        if ($response->failed()) {
            Log::warning('AI chat request failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return response()->json([
                'reply' => 'ຜູ້ໃຫ້ບໍລິການ AI ຕອບສະໜອງຂໍ້ຜິດພາດ. ກະລຸນາກວດສອບ API Key ຫຼື ລອງໃໝ່.',
            ], 200);
        }

        $reply = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($reply) || trim($reply) === '') {
            return response()->json([
                'reply' => 'ຂໍອະໄພ, ລະບົບບໍ່ສາມາດສ້າງຄຳຕອບໄດ້. ກະລຸນາລອງຖາມຄຳຖາມອື່ນ.',
            ], 200);
        }

        return response()->json(['reply' => trim($reply)]);
    }

    public function buildContextForMessage(string $userMessage): string
    {
        return $this->systemPrompt($userMessage);
    }

    protected function systemPrompt(string $userMessage = ''): string
    {
        $locale = app()->getLocale();
        $siteName = (string) Setting::get('site_name', config('app.name'));
        $siteDescription = (string) Setting::get('site_description', '');
        $custom = trim((string) Setting::get('ai_system_prompt', ''));

        $languageRule = match ($locale) {
            'en' => 'Respond politely, concisely, and accurately in English, citing relevant news links when helpful.',
            'zh' => '请使用礼貌、简洁、准确的中文回答，并在合适时引用相关新闻链接。',
            'vi' => 'Hãy trả lời lịch sự, ngắn gọn và chính xác bằng tiếng Việt, kèm liên kết tin tức liên quan khi phù hợp.',
            default => 'ຕອບຄຳຖາມເປັນພາສາລາວເປັນຫຼັກ, ສຸພາບ, ກະຊັດ ແລະ ອ້າງອີງລິ້ງຂ່າວທີ່ກ່ຽວຂ້ອງເມື່ອເໝາະສົມ.',
        };

        $relevantSection = '';
        $keywords = $this->extractKeywords($userMessage);

        if ($keywords !== []) {
            $matched = Post::query()
                ->forLocale($locale)
                ->published()
                ->where(function ($query) use ($keywords) {
                    foreach ($keywords as $word) {
                        $query->orWhere('title', 'like', "%{$word}%")
                            ->orWhere('excerpt', 'like', "%{$word}%")
                            ->orWhere('body', 'like', "%{$word}%");
                    }
                })
                ->latestPublished()
                ->take(5)
                ->get(['title', 'slug', 'excerpt', 'published_at']);

            if ($matched->isNotEmpty()) {
                $lines = $matched->map(function (Post $post): string {
                    $date = $post->published_at?->format('d/m/Y') ?? '';
                    $excerpt = $post->excerpt ? ' — '.Str::limit($post->excerpt, 180) : '';

                    return "- [{$date}] {$post->title}{$excerpt} (".route('news.show', $post->slug).')';
                })->implode("\n");

                $relevantSection = "Relevant articles:\n{$lines}";
            }
        }

        $recent = Post::query()
            ->forLocale($locale)
            ->published()
            ->latestPublished()
            ->take(5)
            ->get(['title', 'slug', 'published_at'])
            ->map(fn (Post $post) => '- '.$post->title.' ('.route('news.show', $post->slug).')')
            ->implode("\n");

        return trim(implode("\n\n", array_filter([
            "You are the official AI assistant for \"{$siteName}\".",
            $languageRule,
            $siteDescription !== '' ? "Site info: {$siteDescription}" : '',
            $relevantSection,
            $recent !== '' ? "Latest articles:\n{$recent}" : '',
            $custom,
        ])));
    }

    /**
     * @return array<int, string>
     */
    protected function extractKeywords(string $text): array
    {
        $clean = trim(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? '');

        if ($clean === '') {
            return [];
        }

        return collect(preg_split('/\s+/u', $clean) ?: [])
            ->map(fn (string $word) => trim($word))
            ->filter(fn (string $word) => mb_strlen($word) >= 2)
            ->unique()
            ->take(6)
            ->values()
            ->all();
    }
}
