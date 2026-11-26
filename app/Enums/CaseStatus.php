<?php

namespace App\Enums;

enum CaseStatus: string
{
    case Monitoring = 'Dalam Pemantauan';
    case Resolved = 'Selesai';

    /**
     * Return badge color classes for Tailwind UI.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Monitoring => 'bg-sky-50 text-sky-800 ring-sky-600/20',
            self::Resolved => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
        };
    }
}

