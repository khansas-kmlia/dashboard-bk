<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportPrintLog extends Model
{
    public const TYPE_CASE = 'case';

    public const TYPE_PERIOD_REPORT = 'period_report';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'counseling_record_id',
        'user_id',
        'report_type',
        'print_year',
        'print_month',
        'monthly_sequence',
        'letter_number',
        'period_label',
        'printed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'print_year' => 'integer',
            'print_month' => 'integer',
            'monthly_sequence' => 'integer',
            'printed_at' => 'datetime',
        ];
    }

    /**
     * Counseling record associated with this print log (null for period reports).
     *
     * @return BelongsTo<CounselingRecord, $this>
     */
    public function counselingRecord(): BelongsTo
    {
        return $this->belongsTo(CounselingRecord::class);
    }

    /**
     * User who triggered the print.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Convert month integer (1-12) into Roman numeral.
     */
    public static function monthToRoman(int $month): string
    {
        $romans = [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        ];

        return $romans[$month] ?? 'I';
    }

    /**
     * Format a monthly sequence, month, and year into the official case letter number.
     */
    public static function formatLetterNumber(int $sequence, Carbon $moment): string
    {
        $paddedSeq = str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
        $romanMonth = self::monthToRoman((int) $moment->month);

        return "R/KONSELING-{$paddedSeq}/UBK/{$romanMonth}/{$moment->year}";
    }

    /**
     * Format a monthly sequence, month, and year into the official BK period report letter number.
     */
    public static function formatPeriodLetterNumber(int $sequence, Carbon $moment): string
    {
        $paddedSeq = str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
        $romanMonth = self::monthToRoman((int) $moment->month);

        return "R/LAPORAN-{$paddedSeq}/UBK/{$romanMonth}/{$moment->year}";
    }

    /**
     * Calculate what the next letter number would be right now without recording a print.
     *
     * @return array{sequence: int, letter_number: string, month_roman: string, year: int, month: int}
     */
    public static function previewNextNumber(?Carbon $moment = null, string $reportType = self::TYPE_CASE): array
    {
        $now = $moment ?? Carbon::now();
        $maxSeq = (int) self::query()
            ->where('report_type', $reportType)
            ->where('print_year', (int) $now->year)
            ->where('print_month', (int) $now->month)
            ->max('monthly_sequence');

        $nextSeq = $maxSeq + 1;
        $formatted = $reportType === self::TYPE_PERIOD_REPORT
            ? self::formatPeriodLetterNumber($nextSeq, $now)
            : self::formatLetterNumber($nextSeq, $now);

        return [
            'sequence' => $nextSeq,
            'letter_number' => $formatted,
            'month_roman' => self::monthToRoman((int) $now->month),
            'month' => (int) $now->month,
            'year' => (int) $now->year,
        ];
    }

    /**
     * Atomically record a new print event for a counseling case using current real-time month/year.
     */
    public static function recordPrint(CounselingRecord $record, ?User $user = null, ?Carbon $moment = null): self
    {
        $now = ($moment ?? Carbon::now())->copy();

        return DB::transaction(function () use ($record, $user, $now): self {
            $maxSeq = (int) self::query()
                ->where('report_type', self::TYPE_CASE)
                ->where('print_year', (int) $now->year)
                ->where('print_month', (int) $now->month)
                ->lockForUpdate()
                ->max('monthly_sequence');

            $nextSeq = $maxSeq + 1;

            return self::create([
                'counseling_record_id' => $record->id,
                'user_id' => $user?->id,
                'report_type' => self::TYPE_CASE,
                'print_year' => (int) $now->year,
                'print_month' => (int) $now->month,
                'monthly_sequence' => $nextSeq,
                'letter_number' => self::formatLetterNumber($nextSeq, $now),
                'printed_at' => $now,
            ]);
        });
    }

    /**
     * Atomically record a new print event for a periodic BK report using current real-time month/year.
     */
    public static function recordPeriodPrint(?string $periodLabel = null, ?User $user = null, ?Carbon $moment = null): self
    {
        $now = ($moment ?? Carbon::now())->copy();

        return DB::transaction(function () use ($periodLabel, $user, $now): self {
            $maxSeq = (int) self::query()
                ->where('report_type', self::TYPE_PERIOD_REPORT)
                ->where('print_year', (int) $now->year)
                ->where('print_month', (int) $now->month)
                ->lockForUpdate()
                ->max('monthly_sequence');

            $nextSeq = $maxSeq + 1;

            return self::create([
                'counseling_record_id' => null,
                'user_id' => $user?->id,
                'report_type' => self::TYPE_PERIOD_REPORT,
                'print_year' => (int) $now->year,
                'print_month' => (int) $now->month,
                'monthly_sequence' => $nextSeq,
                'letter_number' => self::formatPeriodLetterNumber($nextSeq, $now),
                'period_label' => $periodLabel,
                'printed_at' => $now,
            ]);
        });
    }
}
