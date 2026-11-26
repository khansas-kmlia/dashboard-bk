<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class PsychologistItem extends Model
{
    public const STATUS_PSIKOLOG = 'Psikolog';

    public const STATUS_ASISTEN_PSIKOLOG = 'Asisten Psikolog';

    protected $table = 'psychologists';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'status',
        'description',
    ];

    /**
     * Valid status options for personnel in the unified Master Pilihan Psikolog.
     *
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PSIKOLOG,
            self::STATUS_ASISTEN_PSIKOLOG,
        ];
    }

    /**
     * Tailwind badge classes matching the item's status.
     */
    public function badgeClasses(): string
    {
        return match ($this->status) {
            self::STATUS_ASISTEN_PSIKOLOG => 'bg-cyan-50 text-cyan-700 ring-cyan-200',
            default => 'bg-sky-50 text-sky-700 ring-sky-200',
        };
    }

    /**
     * Default psychologists and assistant psychologists seeded on first access.
     *
     * @return list<array{name: string, status: string, description: string}>
     */
    public static function defaultDefinitions(): array
    {
        return [
            ['name' => 'Dra. Hj. Siti Nurhaliza, M.Pd.', 'status' => self::STATUS_PSIKOLOG, 'description' => 'Psikolog & Koordinator BK'],
            ['name' => 'Budi Santoso, S.Pd., Kons.', 'status' => self::STATUS_PSIKOLOG, 'description' => 'Konselor Akademik & Karier'],
            ['name' => 'Rina Kartika, S.Psi.', 'status' => self::STATUS_PSIKOLOG, 'description' => 'Psikolog Klinis & Konseling'],
            ['name' => 'Andi Saputra, S.Psi.', 'status' => self::STATUS_ASISTEN_PSIKOLOG, 'description' => 'Asesmen & Administrasi'],
            ['name' => 'Nadia Putri, S.Psi.', 'status' => self::STATUS_ASISTEN_PSIKOLOG, 'description' => 'Pendampingan Konseling'],
            ['name' => 'Farhan Akbar, S.Psi.', 'status' => self::STATUS_ASISTEN_PSIKOLOG, 'description' => 'Observasi & Dokumentasi'],
        ];
    }

    /**
     * Seed default personnel if table is empty or missing a status group and return all records.
     *
     * @return Collection<int, PsychologistItem>
     */
    public static function allResolved(): Collection
    {
        if (! Schema::hasTable('psychologists')) {
            return collect(self::defaultDefinitions())->map(fn (array $item): self => new self($item));
        }

        $hasStatusColumn = Schema::hasColumn('psychologists', 'status');

        if (self::count() === 0) {
            foreach (self::defaultDefinitions() as $def) {
                self::firstOrCreate(
                    ['name' => $def['name']],
                    $hasStatusColumn ? $def : ['name' => $def['name'], 'description' => $def['description']]
                );
            }
        } elseif ($hasStatusColumn && self::where('status', self::STATUS_ASISTEN_PSIKOLOG)->count() === 0) {
            foreach (self::defaultDefinitions() as $def) {
                if ($def['status'] === self::STATUS_ASISTEN_PSIKOLOG) {
                    self::firstOrCreate(['name' => $def['name']], $def);
                }
            }
        }

        if ($hasStatusColumn) {
            return self::query()
                ->orderByRaw("CASE WHEN status = 'Psikolog' THEN 1 ELSE 2 END")
                ->orderBy('id')
                ->get();
        }

        return self::query()->orderBy('id')->get();
    }

    /**
     * Return a flat list of personnel names with status Psikolog.
     *
     * @return list<string>
     */
    public static function psychologistNames(): array
    {
        return self::allResolved()
            ->filter(fn (self $item): bool => ($item->status ?? self::STATUS_PSIKOLOG) === self::STATUS_PSIKOLOG)
            ->pluck('name')
            ->values()
            ->all();
    }

    /**
     * Return a flat list of personnel names with status Asisten Psikolog.
     *
     * @return list<string>
     */
    public static function assistantNames(): array
    {
        return self::allResolved()
            ->filter(fn (self $item): bool => $item->status === self::STATUS_ASISTEN_PSIKOLOG)
            ->pluck('name')
            ->values()
            ->all();
    }

    /**
     * Return a flat list of psychologist names (defaults to status Psikolog).
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return self::psychologistNames();
    }
}
