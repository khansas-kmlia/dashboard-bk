<?php

namespace App\Models;

use App\Casts\CaseCategoryCast;
use App\Casts\CaseStatusCast;
use App\Enums\CaseCategory;
use App\Enums\CaseSeverity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class CounselingRecord extends Model
{
    /** @use HasFactory<\Database\Factories\CounselingRecordFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'case_code',
        'identity_id',
        'student_name',
        'student_id_number',
        'student_class',
        'student_grade',
        'gender',
        'homeroom_teacher',
        'parent_contact',
        'case_category',
        'case_title',
        'problem_description',
        'counseling_result',
        'severity',
        'incident_date',
        'handling_action',
        'follow_up',
        'status',
        'counseling_date',
        'counseling_summary',
        'counselor_name',
        'assistant_psychologist_name',
        'documentation_photos',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'case_category' => CaseCategoryCast::class,
            'severity' => CaseSeverity::class,
            'status' => CaseStatusCast::class,
            'incident_date' => 'date',
            'counseling_date' => 'date',
            'documentation_photos' => 'array',
        ];
    }

    /**
     * Get the linked full Identity profile for this counseling record.
     *
     * @return BelongsTo<Identity, $this>
     */
    public function identity(): BelongsTo
    {
        return $this->belongsTo(Identity::class);
    }

    /**
     * Get the print logs generated for this counseling record.
     *
     * @return HasMany<ReportPrintLog, $this>
     */
    public function printLogs(): HasMany
    {
        return $this->hasMany(ReportPrintLog::class)->orderByDesc('printed_at')->orderByDesc('id');
    }

    /**
     * Boot the model to automatically generate a unique case_code when creating.
     */
    protected static function booted(): void
    {
        static::creating(function (CounselingRecord $record): void {
            if (empty($record->incident_date) && ! empty($record->counseling_date)) {
                $record->incident_date = $record->counseling_date;
            }
            if (empty($record->case_code)) {
                $datePart = ($record->counseling_date instanceof Carbon ? $record->counseling_date : Carbon::now())->format('Ym');
                $randomPart = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                $record->case_code = "BK-{$datePart}-{$randomPart}";
            }
        });
    }

    /**
     * Scope a query to filter counseling records based on search parameters.
     *
     * @param  Builder<CounselingRecord>  $query
     * @param  array{search?: string|null, category?: string|null, date?: string|null, month?: string|null, status?: string|null, severity?: string|null, class?: string|null, grade?: string|null}  $filters
     * @return Builder<CounselingRecord>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $dateColumn = 'counseling_date';

        if (! empty($filters['search'])) {
            $search = addcslashes(trim((string) $filters['search']), '%_\\');
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('student_name', 'like', "%{$search}%")
                    ->orWhere('student_id_number', 'like', "%{$search}%")
                    ->orWhere('student_class', 'like', "%{$search}%")
                    ->orWhere('student_grade', 'like', "%{$search}%")
                    ->orWhere('homeroom_teacher', 'like', "%{$search}%")
                    ->orWhere('case_code', 'like', "%{$search}%")
                    ->orWhere('case_title', 'like', "%{$search}%")
                    ->orWhere('problem_description', 'like', "%{$search}%")
                    ->orWhere('counseling_summary', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['category'])) {
            $query->where('case_category', $filters['category']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['severity'])) {
            $query->where('severity', $filters['severity']);
        }

        if (! empty($filters['class'])) {
            $query->where('student_class', $filters['class']);
        }

        if (! empty($filters['grade'])) {
            $query->where('student_grade', $filters['grade']);
        }

        if (! empty($filters['date'])) {
            $query->whereDate($dateColumn, $filters['date']);
        }

        if (! empty($filters['month']) && preg_match('/^\d{4}-\d{2}$/', (string) $filters['month'])) {
            [$year, $month] = explode('-', (string) $filters['month']);
            $query->whereYear($dateColumn, (int) $year)
                ->whereMonth($dateColumn, (int) $month);
        }

        return $query;
    }
}

