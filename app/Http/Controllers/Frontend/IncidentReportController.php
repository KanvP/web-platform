<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\IncidentAttachment;
use App\Models\IncidentCategory;
use App\Models\IncidentReport;
use App\Support\SafeUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class IncidentReportController extends Controller
{
    public function create(Request $request): Response
    {
        $ref = Str::limit(strtoupper(trim((string) $request->query('ref', ''))), 32, '');
        $tracked = null;

        if ($ref !== '' && preg_match('/^INC-\d{8}-[A-Z0-9]{5,12}$/', $ref) === 1) {
            $report = IncidentReport::query()
                ->with('attachments')
                ->where('reference_code', $ref)
                ->first();

            if ($report) {
                $tracked = [
                    'reference_code' => $report->reference_code,
                    'category' => $report->category,
                    'priority' => $report->priority,
                    'status' => $report->status,
                    'title' => $report->title,
                    'location' => $report->location,
                    'admin_note' => $report->admin_note,
                    'created_at' => $report->created_at?->format('d/m/Y H:i'),
                    'resolved_at' => $report->resolved_at?->format('d/m/Y H:i'),
                    'attachments' => $report->attachments->map(fn (IncidentAttachment $file) => [
                        'id' => $file->id,
                        'file_name' => $file->file_name,
                        'size' => $file->size,
                    ])->all(),
                ];
            }
        }

        $locale = app()->getLocale();
        $categories = IncidentCategory::query()
            ->active()
            ->ordered()
            ->get()
            ->map(fn (IncidentCategory $cat) => [
                'slug' => $cat->slug,
                'name' => $cat->translated('name', $locale),
                'color' => $cat->color,
            ])
            ->all();

        return Inertia::render('public/Report', [
            'categories' => $categories,
            'refQuery' => $ref,
            'trackedReport' => $tracked,
            'submittedRef' => $request->session()->get('submitted_reference'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', Rule::exists('incident_categories', 'slug')->where('is_active', true)],
            'priority' => ['required', 'string', Rule::in(IncidentReport::PRIORITIES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'reporter_name' => ['required', 'string', 'max:150'],
            'reporter_phone' => ['nullable', 'string', 'max:50'],
            'reporter_email' => ['nullable', 'email', 'max:150'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'file',
                'max:10240',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,zip',
            ],
        ]);

        $uploadedPaths = [];

        try {
            /** @var IncidentReport $report */
            $report = DB::transaction(function () use ($request, $data, &$uploadedPaths): IncidentReport {
                $report = IncidentReport::query()->create([
                    'reference_code' => IncidentReport::generateReferenceCode(),
                    'category' => $data['category'],
                    'priority' => $data['priority'],
                    'status' => 'pending',
                    'title' => trim($data['title']),
                    'description' => trim($data['description']),
                    'location' => isset($data['location']) ? trim($data['location']) : null,
                    'reporter_name' => trim($data['reporter_name']),
                    'reporter_phone' => isset($data['reporter_phone']) ? trim($data['reporter_phone']) : null,
                    'reporter_email' => isset($data['reporter_email']) ? trim($data['reporter_email']) : null,
                    'ip_address' => $request->ip(),
                ]);

                $attachments = $request->file('attachments', []);
                if (is_array($attachments)) {
                    $dir = 'incidents/'.now()->format('Y/m');

                    foreach ($attachments as $file) {
                        $path = $file->store($dir, 'local');
                        if (! is_string($path) || $path === '') {
                            throw new RuntimeException('Failed to store incident attachment.');
                        }

                        $uploadedPaths[] = $path;
                        $originalName = SafeUrl::sanitizeFileName($file->getClientOriginalName(), 'attachment');
                        $baseName = Str::limit(pathinfo($originalName, PATHINFO_FILENAME) ?: 'attachment', 255, '');

                        $report->attachments()->create([
                            'name' => $baseName,
                            'file_name' => $originalName,
                            'path' => $path,
                            'mime_type' => $file->getMimeType(),
                            'size' => $file->getSize() ?: 0,
                        ]);
                    }
                }

                return $report;
            });
        } catch (Throwable $exception) {
            if ($uploadedPaths !== []) {
                Storage::disk('local')->delete($uploadedPaths);
            }

            throw $exception;
        }

        $toastMessage = match (app()->getLocale()) {
            'en' => "Report submitted successfully. Tracking code: {$report->reference_code}",
            'zh' => "提交成功，查询编号：{$report->reference_code}",
            'vi' => "Gửi báo cáo thành công. Mã theo dõi: {$report->reference_code}",
            default => "ສົ່ງແຈ້ງບັນຫາສຳເລັດແລ້ວ. ລະຫັດຕິດຕາມ: {$report->reference_code}",
        };

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $toastMessage,
        ]);

        return to_route('report.create', ['ref' => $report->reference_code])
            ->with('submitted_reference', $report->reference_code);
    }
}
