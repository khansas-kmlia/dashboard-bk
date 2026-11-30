<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Psikologi = 'psikologi';
    case Staff = 'staff';
    case Atasan = 'atasan';

    /**
     * Human-readable role title.
     */
    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Psikologi => 'Psikologi / Konselor',
            self::Staff => 'Staff Administrasi',
            self::Atasan => 'Kepala Unit Bimbingan Konseling',
        };
    }

    /**
     * Role access summary description.
     */
    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Akses penuh ke seluruh fitur: Identitas, Kasus & Konseling, Rekap, Cetak, Laporan, Pengaturan Data & Akun',
            self::Psikologi => 'Akses penuh Identitas, Rekap & Pencatatan Kasus, Hasil Konseling, Cetak Lembar Rekam Kasus & Laporan',
            self::Staff => 'Akses Identitas, input pencatatan konseling baru & laporan agregat tanpa melihat kembali sekilas maupun detail rekam kasus / hasil konseling',
            self::Atasan => 'Akses statistik umum & ringkasan agregat layanan tanpa akses detail kasus / rekam medis',
        };
    }

    /**
     * Tailwind badge classes for the role.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::SuperAdmin => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::Psikologi => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Staff => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Atasan => 'bg-purple-50 text-purple-700 ring-purple-600/20',
        };
    }
}
