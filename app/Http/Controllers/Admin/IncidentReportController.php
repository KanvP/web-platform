<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncidentAttachment;
use App\Models\IncidentCategory;
use App\Models\IncidentReport;
use App\Support\SafeUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncidentReportController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'priority' => (string) $request->query('priority', ''),
            'category' => (string) $request->query('category', ''),
        ];

        $reports = IncidentReport::query()
            ->with(['attachments', 'handler:id,name'])
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $q = '%'.addcslashes($filters['q'], '%_\\').'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('reference_code', 'like', $q)
                        ->orWhere('title', 'like', $q)
                        ->orWhere('reporter_name', 'like', $q)
                        ->orWhere('reporter_phone', 'like', $q)
                        ->orWhere('location', 'like', $q);
                });
            })
            ->when(in_array($filters['status'], IncidentReport::STATUSES, true), fn ($query) => $query->where('status', $filters['status']))
            ->when(in_array($filters['priority'], IncidentReport::PRIORITIES, true), fn ($query) => $query->where('priority', $filters['priority']))
            ->when($filters['category'] !== '', fn ($query) => $query->where('category', $filters['category']))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (IncidentReport $report) => [
                'id' => $report->id,
                'reference_code' => $report->reference_code,
                'category' => $report->category,
                'priority' => $report->priority,
                'status' => $report->status,
                'title' => $report->title,
                'description' => $report->description,
                'location' => $report->location,
                'reporter_name' => $report->reporter_name,
                'reporter_phone' => $report->reporter_phone,
                'reporter_email' => $report->reporter_email,
                'admin_note' => $report->admin_note,
                'handler_name' => $report->handler?->name,
                'created_at' => $report->created_at?->format('d/m/Y H:i'),
                'resolved_at' => $report->resolved_at?->format('d/m/Y H:i'),
                'attachments' => $report->attachments->map(fn (IncidentAttachment $file) => [
                    'id' => $file->id,
                    'name' => $file->name,
                    'file_name' => $file->file_name,
                    'mime_type' => $file->mime_type,
                    'size' => $file->size,
                    'download_url' => route('admin.reports.attachments.download', $file->id),
                ])->all(),
            ]);

        $statsRow = IncidentReport::query()
            ->toBase()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress, SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved, SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            ->first();

        $countsByCategory = IncidentReport::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $categories = IncidentCategory::query()
            ->ordered()
            ->get()
            ->map(fn (IncidentCategory $cat) => [
                'id' => $cat->id,
                'slug' => $cat->slug,
                'name' => $cat->name,
                'translations' => $cat->translations ?? [],
                'color' => $cat->color,
                'sort_order' => $cat->sort_order,
                'is_active' => $cat->is_active,
                'reports_count' => (int) ($countsByCategory[$cat->slug] ?? 0),
            ])
            ->all();

        return Inertia::render('admin/Reports/Index', [
            'reports' => $reports,
            'categories' => $categories,
            'filters' => $filters,
            'stats' => [
                'total' => (int) ($statsRow->total ?? 0),
                'pending' => (int) ($statsRow->pending ?? 0),
                'in_progress' => (int) ($statsRow->in_progress ?? 0),
                'resolved' => (int) ($statsRow->resolved ?? 0),
                'rejected' => (int) ($statsRow->rejected ?? 0),
            ],
        ]);
    }

    public function update(Request $request, IncidentReport $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(IncidentReport::STATUSES)],
            'priority' => ['required', 'string', Rule::in(IncidentReport::PRIORITIES)],
            'admin_note' => ['nullable', 'string', 'max:3000'],
        ]);

        $resolvedAt = $data['status'] === 'resolved'
            ? ($report->resolved_at ?? now())
            : null;

        $report->update([
            'status' => $data['status'],
            'priority' => $data['priority'],
            'admin_note' => isset($data['admin_note']) ? trim($data['admin_note']) : null,
            'handled_by' => $request->user()?->id,
            'resolved_at' => $resolvedAt,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ອັບເດດສະຖານະການແຈ້ງບັນຫາສຳເລັດແລ້ວ.']);

        return back();
    }

    public function destroy(IncidentReport $report): RedirectResponse
    {
        $report->load('attachments');

        foreach ($report->attachments as $attachment) {
            $path = (string) $attachment->path;
            if (
                $path !== ''
                && str_starts_with($path, 'incidents/')
                && ! str_contains($path, '..')
                && ! str_contains($path, "\0")
                && Storage::disk('local')->exists($path)
            ) {
                Storage::disk('local')->delete($path);
            }
        }

        $report->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ລຶບລາຍການແຈ້ງບັນຫາສຳເລັດແລ້ວ.']);

        return back();
    }

    public function downloadAttachment(IncidentAttachment $attachment): StreamedResponse
    {
        $path = (string) $attachment->path;

        abort_unless(
            $path !== ''
            && str_starts_with($path, 'incidents/')
            && ! str_contains($path, '..')
            && ! str_contains($path, "\0")
            && Storage::disk('local')->exists($path),
            404,
        );

        $downloadName = SafeUrl::sanitizeFileName((string) $attachment->file_name, 'attachment');

        return Storage::disk('local')->download($path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
