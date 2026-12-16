<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $reference_code
 * @property string $category
 * @property string $priority
 * @property string $status
 * @property string $title
 * @property string $description
 * @property string|null $location
 * @property string $reporter_name
 * @property string|null $reporter_phone
 * @property string|null $reporter_email
 * @property string|null $admin_note
 * @property int|null $handled_by
 * @property Carbon|null $resolved_at
 * @property string|null $ip_address
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class IncidentReport extends Model
{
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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<IncidentAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(IncidentAttachment::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public static function generateReferenceCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;
        $prefix = 'INC-'.now()->format('Ymd').'-';

        do {
            $suffix = '';
            for ($i = 0; $i < 8; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }
            $code = $prefix.$suffix;
        } while (self::query()->where('reference_code', $code)->exists());

        return $code;
    }
}
