<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class IncidentReport extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'general',
        'service',
        'technical',
        'emergency',
        'complaint',
        'other',
    ];

    public const PRIORITIES = [
        'low',
        'normal',
        'high',
        'urgent',
    ];

    public const STATUSES = [
        'pending',
        'in_progress',
        'resolved',
        'rejected',
    ];

    protected $fillable = [
        'reference_code',
        'category',
        'priority',
        'status',
        'title',
        'description',
        'location',
        'reporter_name',
        'reporter_phone',
        'reporter_email',
        'admin_note',
        'handled_by',
        'resolved_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(IncidentAttachment::class)->orderBy('id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public static function generateReferenceCode(): string
    {
        $prefix = 'INC-'.now()->format('Ymd').'-';

        do {
            $code = $prefix.Str::upper(Str::random(5));
        } while (self::query()->where('reference_code', $code)->exists());

        return $code;
    }
}
