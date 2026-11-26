<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CaseStatusItem extends Model
{
    protected $table = 'case_statuses';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'color',
        'description',
    ];

    /**
     * Provide `$status->value` alias for `$status->name`.
     */
    protected function value(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->name,
        );
    }

    /**
     * Available color themes for handling statuses.
     *
     * @return array<string, array{label: string, badge: string}>
     */
    public static function colorThemes(): array
    {
        return [
            'sky' => [
                'label' => 'Biru Muda (Dalam Pemantauan / Proses)',
                'badge' => 'bg-sky-50 text-sky-800 ring-sky-600/20',
            ],
            'emerald' => [
                'label' => 'Hijau Emerald (Selesai / Tuntas)',
                'badge' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
            ],
            'amber' => [
                'label' => 'Kuning Amber (Menunggu / Tindak Lanjut)',
                'badge' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            ],
            'rose' => [
                'label' => 'Merah Rose (Eskalasi / Mendesak)',
                'badge' => 'bg-rose-50 text-rose-800 ring-rose-600/20',
            ],
            'purple' => [
                'label' => 'Ungu (Rujukan Lanjutan)',
                'badge' => 'bg-purple-50 text-purple-800 ring-purple-600/20',
            ],
            'slate' => [
                'label' => 'Abu-abu Slate (Arsip / Lainnya)',
                'badge' => 'bg-slate-100 text-slate-700 ring-slate-600/20',
            ],
        ];
    }

    /**
     * Return badge color classes for Tailwind UI.
     */
    public function badgeClasses(): string
    {
        $themes = self::colorThemes();

        return $themes[$this->color]['badge'] ?? $themes['sky']['badge'];
    }

    /**
     * Default handling statuses (without 'Terbuka').
     *
     * @return list<array{name: string, color: string, description: string}>
     */
    public static function defaultDefinitions(): array
    {
        return [
            [
                'name' => 'Dalam Pemantauan',
                'color' => 'sky',
                'description' => 'Kasus sedang dalam proses pendampingan dan pemantauan berkala.',
            ],
            [
                'name' => 'Selesai',
                'color' => 'emerald',
                'description' => 'Penanganan kasus dan sesi konseling telah selesai tuntas.',
            ],
        ];
    }

    /**
     * Seed default statuses if table is empty and return all records.
     *
     * @return Collection<int, CaseStatusItem>
     */
    public static function allResolved(): Collection
    {
        if (! Schema::hasTable('case_statuses')) {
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
     * Resolve a CaseStatusItem instance by status name.
     */
    public static function resolveByName(?string $name): self
    {
        $statusName = $name ?: 'Dalam Pemantauan';

        if (Schema::hasTable('case_statuses')) {
            $found = self::where('name', $statusName)->first();
            if ($found) {
                return $found;
            }
        }

        foreach (self::defaultDefinitions() as $def) {
            if ($def['name'] === $statusName) {
                return new self($def);
            }
        }

        return new self([
            'name' => $statusName,
            'color' => $statusName === 'Selesai' ? 'emerald' : 'sky',
            'description' => 'Status penanganan kasus BK',
        ]);
    }

    /**
     * Return a flat list of handling status names.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return self::allResolved()->pluck('name')->values()->all();
    }
}
