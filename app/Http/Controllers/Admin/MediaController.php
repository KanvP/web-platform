<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query('q', ''));

        $media = Media::query()
            ->with('user')
            ->when($query !== '', fn ($builder) => $builder->where('name', 'like', '%'.$query.'%'))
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

        return Inertia::render('admin/Media/Index', [
            'media' => $media,
            'filters' => ['q' => $query],
            'stats' => [
                'total' => Media::query()->count(),
                'images' => Media::query()->where('mime_type', 'like', 'image/%')->count(),
                'size' => (int) Media::query()->sum('size'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array'],
            'files.*' => ['file', 'max:10240'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($request->file('files', []) as $file) {
            $path = $file->store('media', 'public');

            Media::query()->create([
                'user_id' => $request->user()?->id,
                'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'file_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize() ?: 0,
                'alt_text' => $request->input('alt_text') ?: null,
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບໂຫຼດສື່ສຳເລັດແລ້ວ.']);

        return back();
    }

    public function quickUpload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:15360'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('file');
        $path = $file->store('media', 'public');

        $media = Media::query()->create([
            'user_id' => $request->user()?->id,
            'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize() ?: 0,
            'alt_text' => $request->input('alt_text') ?: null,
        ]);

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
        Storage::disk('public')->delete($media->path);

        $media->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ລຶບສື່ສຳເລັດແລ້ວ.']);

        return back();
    }
}
