<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Identity extends Model
{
    /** @use HasFactory<\Database\Factories\IdentityFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    public const PRODI_OPTIONS = [
        'Agen',
        'Analis',
        'Teknologi',
        'Siber',
        'Ekonomi',
        'Pegawai',
    ];

    /**
     * @var list<string>
     */
    public const TINGKAT_OPTIONS = [
        'Mula/Pratama',
        'Muda',
        'Madya',
        'Utama',
    ];

    /**
     * @var list<string>
     */
    public const GENDER_OPTIONS = [
        'Laki-laki',
        'Perempuan',
    ];

    /**
     * @var list<string>
     */
    public const RELIGION_OPTIONS = [
        'Islam',
        'Kristen Protestan',
        'Katolik',
        'Hindu',
        'Buddha',
        'Konghucu',
        'Lainnya',
    ];

    /**
     * @var list<string>
     */
    public const EDUCATION_LEVEL_OPTIONS = [
        'Tidak/Belum Sekolah',
        'SD / Sederajat',
        'SMP / Sederajat',
        'SMA / SMK / Sederajat',
        'D1',
        'D2',
        'D3',
        'D4 / S1',
        'S2',
        'S3',
    ];

    /**
     * @var list<string>
     */
    public const EDUCATION_HISTORY_LEVELS = [
        'TK / PAUD',
        'SD / MI / Sederajat',
        'SMP / MTs / Sederajat',
        'SMA / SMK / MA / Sederajat',
        'Diploma (D1 / D2 / D3)',
        'Sarjana (D4 / S1)',
        'Magister (S2)',
        'Doktor (S3)',
        'Pendidikan Kedinasan / Lainnya',
    ];

    /**
     * @var list<string>
     */
    public const SIBLING_STATUS_OPTIONS = [
        'Kandung',
        'Tiri',
        'Angkat',
        'Kembar',
        'Diri Sendiri',
    ];

    /**
     * Fixed questions for Segmen 5 — Riwayat Kesehatan Fisik dan Psikologis.
     *
     * @var array<string, array{aspect: string, no: int, question: string}>
     */
    public const HEALTH_HISTORY_QUESTIONS = [
        'chronic_illness' => [
            'aspect' => 'Fisik',
            'no' => 1,
            'question' => 'Memiliki penyakit kronis/berat',
        ],
        'hospitalized_or_surgery' => [
            'aspect' => 'Fisik',
            'no' => 2,
            'question' => 'Pernah dirawat inap/dioperasi',
        ],
        'allergy' => [
            'aspect' => 'Fisik',
            'no' => 3,
            'question' => 'Memiliki alergi obat/makanan',
        ],
        'routine_medication' => [
            'aspect' => 'Fisik',
            'no' => 4,
            'question' => 'Mengonsumsi obat secara rutin',
        ],
        'psychologist_visit' => [
            'aspect' => 'Psikologis',
            'no' => 5,
            'question' => 'Pernah ke psikolog/psikiater',
        ],
        'severe_trauma' => [
            'aspect' => 'Psikologis',
            'no' => 6,
            'question' => 'Pernah mengalami trauma berat',
        ],
        'severe_problem' => [
            'aspect' => 'Psikologis',
            'no' => 7,
            'question' => 'Sedang menghadapi masalah berat',
        ],
        'family_mental_disorder' => [
            'aspect' => 'Psikologis',
            'no' => 8,
            'question' => 'Riwayat gangguan jiwa di keluarga',
        ],
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'full_name',
        'cover_name',
        'birth_place',
        'birth_date',
        'gender',
        'religion',
        'ethnicity',
        'address',
        'whatsapp_number',
        'email',
        'prodi',
        'tingkat',
        'father_name',
        'father_age',
        'father_education',
        'father_religion',
        'father_ethnicity',
        'father_occupation',
        'father_marriage_order',
        'father_children_count',
        'father_address',
        'mother_name',
        'mother_age',
        'mother_education',
        'mother_religion',
        'mother_ethnicity',
        'mother_occupation',
        'mother_marriage_order',
        'mother_children_count',
        'mother_address',
        'child_order',
        'total_siblings',
        'siblings',
        'educations',
        'health_history',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'father_age' => 'integer',
            'father_marriage_order' => 'integer',
            'father_children_count' => 'integer',
            'mother_age' => 'integer',
            'mother_marriage_order' => 'integer',
            'mother_children_count' => 'integer',
            'child_order' => 'integer',
            'total_siblings' => 'integer',
            'siblings' => 'array',
            'educations' => 'array',
            'health_history' => 'array',
        ];
    }

    /**
     * Normalize health history entries across create, edit, and import inputs.
     *
     * @return array<string, array{answer: ?string, notes: ?string}>
     */
    public static function normalizeHealthHistory(mixed $input): array
    {
        $source = is_array($input) ? $input : [];
        $normalized = [];

        foreach (array_keys(self::HEALTH_HISTORY_QUESTIONS) as $key) {
            $entry = is_array($source[$key] ?? null) ? $source[$key] : [];
            $rawAnswer = trim((string) ($entry['answer'] ?? ''));
            $answer = in_array($rawAnswer, ['Tidak', 'Ya'], true) ? $rawAnswer : null;
            $rawNotes = trim((string) ($entry['notes'] ?? ''));
            $notes = ($answer === 'Tidak' || $rawNotes === '') ? null : $rawNotes;

            $normalized[$key] = [
                'answer' => $answer,
                'notes' => $notes,
            ];
        }

        return $normalized;
    }

    /**
     * Scope a query to search and filter identities.
     *
     * @param  Builder<Identity>  $query
     * @param  array{search?: string|null, prodi?: string|null, tingkat?: string|null}  $filters
     * @return Builder<Identity>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['search'])) {
            $search = addcslashes(trim((string) $filters['search']), '%_\\');
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('full_name', 'like', "%{$search}%")
                    ->orWhere('cover_name', 'like', "%{$search}%")
                    ->orWhere('whatsapp_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('prodi', 'like', "%{$search}%")
                    ->orWhere('tingkat', 'like', "%{$search}%")
                    ->orWhere('father_name', 'like', "%{$search}%")
                    ->orWhere('mother_name', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['prodi'])) {
            $query->where('prodi', $filters['prodi']);
        }

        if (! empty($filters['tingkat'])) {
            $query->where('tingkat', $filters['tingkat']);
        }

        return $query;
    }
}

