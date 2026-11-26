<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ProdiItem extends Model
{
    protected $table = 'prodi_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * Default Prodi definitions seeded on first access.
     *
     * @return list<array{name: string, description: string}>
     */
    public static function defaultDefinitions(): array
    {
        return [
            ['name' => 'Agen', 'description' => 'Program Studi Agen'],
            ['name' => 'Analis', 'description' => 'Program Studi Analis'],
            ['name' => 'Teknologi', 'description' => 'Program Studi Teknologi'],
            ['name' => 'Siber', 'description' => 'Program Studi Siber'],
            ['name' => 'Ekonomi', 'description' => 'Program Studi Ekonomi'],
            ['name' => 'Pegawai', 'description' => 'Pegawai / Non-Taruna'],
        ];
    }

    /**
     * Seed default Prodi options if table is empty and return all records.
     *
     * @return Collection<int, ProdiItem>
     */
    public static function allResolved(): Collection
    {
        if (! Schema::hasTable('prodi_items')) {
            return collect(self::defaultDefinitions())->map(fn (array $item): self => new self($item));
        }

        if (self::count() === 0) {
            foreach (self::defaultDefinitions() as $def) {
                self::firstOrCreate(['name' => $def['name']], $def);
            }
        }

        return self::query()->orderBy('id')->get();
    }

    /**
     * Return a flat list of Prodi option names.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return self::allResolved()->pluck('name')->values()->all();
    }
}
