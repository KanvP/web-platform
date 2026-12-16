<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\SafeUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class MediaController extends Controller
{
    /**
     * Allowed MIME extensions for Media Library uploads (blocks SVG/HTML/JS/PHP).
     */
    protected const ALLOWED_MIMES = 'jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip';

    public function index(Request $request): Response
    {
        $query = trim((string) $request->query('q', ''));
        $escapedQuery = addcslashes($query, '%_\\');

        $media = Media::query()
            ->with('user')
            ->when($query !== '', fn ($builder) => $builder->where('name', 'like', '%'.$escapedQuery.'%'))
            ->latest()
            ->paginate(24)
            ->withQueryString()
            ->through(fn (Media $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'file_name' => $item->file_name,
                'alt_text' => $item->alt_text,
                'mime_type' => $item->mime_type,
                'size' => $item->size,
                'url' => $item->url,
                'is_image' => $item->isImage(),
                'author' => $item->user?->name,
                'created_at' => $item->created_at?->format('d/m/Y H:i'),
            ]);

        $statsRow = Media::query()
            ->toBase()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN mime_type LIKE 'image/%' THEN 1 ELSE 0 END) as images, COALESCE(SUM(size), 0) as size")
            ->first();

        return Inertia::render('admin/Media/Index', [
            'media' => $media,
            'filters' => ['q' => $query],
            'stats' => [
                'total' => (int) ($statsRow->total ?? 0),
                'images' => (int) ($statsRow->images ?? 0),
                'size' => (int) ($statsRow->size ?? 0),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'max:10240', 'mimes:'.self::ALLOWED_MIMES],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $files = $request->file('files', []);
        $altText = $request->input('alt_text');

        if (is_array($files)) {
            foreach ($files as $file) {
                $this->createMediaFromUpload($file, $request->user()?->id, is_string($altText) && $altText !== '' ? $altText : null);
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບໂຫຼດສື່ສຳເລັດແລ້ວ.']);

        return back();
    }

    public function quickUpload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:15360', 'mimes:'.self::ALLOWED_MIMES],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('file');
        if (! $file instanceof UploadedFile) {
            abort(422, 'ບໍ່ພົບໄຟລ໌ທີ່ອັບໂຫຼດ.');
        }

        $altText = $request->input('alt_text');
        $media = $this->createMediaFromUpload($file, $request->user()?->id, is_string($altText) && $altText !== '' ? $altText : null);

        return response()->json([
            'media' => [
                'id' => $media->id,
                'name' => $media->name,
                'file_name' => $media->file_name,
                'path' => $media->path,
                'mime_type' => $media->mime_type,
                'size' => $media->size,
                'alt_text' => $media->alt_text,
                'url' => $media->url,
            ],
        ], 201);
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $media->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບເດດສື່ສຳເລັດແລ້ວ.']);

        return back();
    }

    public function destroy(Media $media): RedirectResponse
    {
        if ($media->path) {
            Storage::disk('public')->delete($media->path);
        }

        $media->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ລຶບສື່ສຳເລັດແລ້ວ.']);

        return back();
    }

    protected function createMediaFromUpload(UploadedFile $file, ?int $userId, ?string $altText): Media
    {
        $path = $file->store('media', 'public');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Failed to store uploaded media file.');
        }

        $originalName = SafeUrl::sanitizeFileName($file->getClientOriginalName(), 'media');
        $baseName = Str::limit(pathinfo($originalName, PATHINFO_FILENAME) ?: 'media', 255, '');

        return Media::query()->create([
            'user_id' => $userId,
            'name' => $baseName,
            'file_name' => $originalName,
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize() ?: 0,
            'alt_text' => $altText,
        ]);
    }
}
