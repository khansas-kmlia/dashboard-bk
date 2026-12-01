<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class PsychologistItem extends Model
{
    public const STATUS_PSIKOLOG = 'Psikolog';

    public const STATUS_ASISTEN_PSIKOLOG = 'Asisten Psikolog';

    public const SPECIALIZATION_PSIKOLOG = 'Psikolog';

    public const SPECIALIZATION_ASISTEN_PSIKOLOG = 'Asisten Psikolog';

    /**
     * Allowed status options for psychologist items.
     *
     * @return list<string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PSIKOLOG,
            self::STATUS_ASISTEN_PSIKOLOG,
        ];
    }

    /**
     * Allowed specialization/title options for psychologist items.
     *
     * @return list<string>
     */
    public static function specializationOptions(): array
    {
        return [
            self::SPECIALIZATION_PSIKOLOG,
            self::SPECIALIZATION_ASISTEN_PSIKOLOG,
        ];
    }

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
     * Default psychologists seeded on first access (Bella & Revina).
     *
     * @return list<array{name: string, status: string, description: string}>
     */
    public static function defaultDefinitions(): array
    {
        return [
            ['name' => 'Bella Kissela, M. Psi., Psikolog.', 'status' => self::STATUS_PSIKOLOG, 'description' => self::SPECIALIZATION_PSIKOLOG],
            ['name' => 'Revina Mariska, M.Psi., Psikolog.', 'status' => self::STATUS_PSIKOLOG, 'description' => self::SPECIALIZATION_PSIKOLOG],
        ];
    }

    /**
     * Seed default psychologists if table is empty and return all records.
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
        }

        return self::query()->orderBy('id')->get();
    }

    /**
     * Return a flat list of all registered psychologist names.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return self::allResolved()->pluck('name')->values()->all();
    }

    /**
     * Return psychologist names for the primary counselor dropdown.
     *
     * @return list<string>
     */
    public static function psychologistNames(): array
    {
        return self::names();
    }

    /**
     * Return psychologist names for the assistant psychologist dropdown.
     *
     * @return list<string>
     */
    public static function assistantNames(): array
    {
        return self::names();
    }
}
