<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class CounselingSchedule extends Model
{
    public const ROOM_1 = 'Ruang Konseling 1 Bimbingan Konseling';

    public const ROOM_2 = 'Ruang Konseling 2 Bimbingan Konseling';

    /**
     * Allowed counseling room options.
     *
     * @return list<string>
     */
    public static function locationOptions(): array
    {
        return [
            self::ROOM_1,
            self::ROOM_2,
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone_number',
        'schedule_date',
        'schedule_time',
        'location',
        'counselor_name',
        'whatsapp_status',
        'whatsapp_sent_at',
        'whatsapp_error',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schedule_date' => 'date',
            'whatsapp_sent_at' => 'datetime',
        ];
    }

    /**
     * Get the user who recorded the schedule.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope a query to search and filter schedules.
     *
     * @param  Builder<CounselingSchedule>  $query
     * @param  array{search?: string|null, location?: string|null, counselor?: string|null, date?: string|null}  $filters
     * @return Builder<CounselingSchedule>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $location = trim((string) ($filters['location'] ?? ''));
        $counselor = trim((string) ($filters['counselor'] ?? ''));
        $date = trim((string) ($filters['date'] ?? ''));

        return $query
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $builder->where(function (Builder $sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%")
                        ->orWhere('counselor_name', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($location !== '', fn (Builder $builder) => $builder->where('location', $location))
            ->when($counselor !== '', fn (Builder $builder) => $builder->where('counselor_name', $counselor))
            ->when($date !== '', fn (Builder $builder) => $builder->whereDate('schedule_date', $date));
    }

    /**
     * Format the date with Indonesian day name (Hari/Tanggal).
     */
    public function formattedDayDate(): string
    {
        if ($this->schedule_date === null) {
            return '-';
        }

        return $this->schedule_date->copy()->locale('id')->translatedFormat('l, d F Y');
    }

    /**
     * Format the schedule time range with automatic +60 minute session duration.
     */
    public function formattedTimeRange(): string
    {
        $start = trim((string) ($this->schedule_time ?? ''));
        if (! preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $start)) {
            return $start !== '' ? $start : '-';
        }

        $end = Carbon::createFromFormat('H:i', $start)->addMinutes(60)->format('H:i');

        return "{$start} - {$end}";
    }

    /**
     * Normalize an Indonesian phone number into international 62xxxxxxxxx format.
     */
    public static function normalizeWhatsappNumber(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }
}
