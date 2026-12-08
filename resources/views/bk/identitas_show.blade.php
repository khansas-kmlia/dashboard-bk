@extends('layouts.app')

@section('page_title', 'Detail Biodata Identitas')
@section('page_subtitle', 'Profil lengkap ' . $identity->full_name . ($identity->cover_name ? ' (Cover: ' . $identity->cover_name . ')' : ''))

@section('content')
<div class="space-y-6 no-print">
    <!-- Top Bar Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 no-print">
        <div>
            <a href="{{ route('bk.identitas') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-600 hover:text-sky-700 mb-1">
                <span>&larr; Kembali ke Direktori Identitas</span>
            </a>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $identity->full_name }}</h1>
            <p class="text-xs text-slate-500">
                @if ($identity->cover_name)
                    Nama Cover: <strong>{{ $identity->cover_name }}</strong> &bull;
                @endif
                {{ $identity->prodi ?: 'Non-Prodi' }}{{ $identity->tingkat ? ' • Tingkat ' . $identity->tingkat : '' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button"
                    id="btn-cetak-identitas"
                    onclick="window.print()"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                <span>Cetak</span>
            </button>
            <a href="{{ route('bk.identitas.download', $identity) }}"
               class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-500 transition-colors">
                <span>Download PDF</span>
            </a>
            <a href="{{ route('bk.identitas.edit', $identity) }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-500 transition-colors">
                <span>Edit Identitas</span>
            </a>
            <form action="{{ route('bk.identitas.destroy', $identity) }}" method="POST"
                  data-confirm-name="{{ $identity->full_name }}"
                  onsubmit="return confirm('Hapus data identitas ' + this.dataset.confirmName + '?');">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                    <span>Hapus</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Segmen 1: Data Diri -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-6 bg-gradient-to-r from-sky-600 via-sky-500 to-blue-600 text-white">
            <span class="text-xs font-bold uppercase tracking-wider text-sky-100">Segmen 1 — Data Diri</span>
            <h2 class="text-xl font-extrabold mt-0.5">{{ $identity->full_name }}</h2>
            <p class="text-xs text-sky-100 mt-1">
                Nama Cover: <strong>{{ $identity->cover_name ?: '-' }}</strong>
                @if ($identity->prodi || $identity->tingkat)
                    &bull; Prodi: <strong>{{ $identity->prodi ?: '-' }}</strong> &bull; Tingkat: <strong>{{ $identity->tingkat ?: '-' }}</strong>
                @endif
            </p>
        </div>
        <div class="p-6">
            <dl class="divide-y divide-slate-100 text-sm">
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Nama Lengkap</dt>
                    <dd class="font-bold text-slate-900 mt-0.5">{{ $identity->full_name }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Nama Cover</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->cover_name ?: '-' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Tempat Lahir</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->birth_place ?: '-' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Tanggal Lahir</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->birth_date ? $identity->birth_date->locale('id')->translatedFormat('d F Y') : '-' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Jenis Kelamin</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->gender }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Agama</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->religion ?: '-' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Suku Bangsa</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->ethnicity ?: '-' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Alamat</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->address ?: '-' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Nomor WA</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->whatsapp_number ?: '-' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Email</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->email ?: '-' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Prodi</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->prodi ?: '-' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-xs text-slate-500">Tingkat</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->tingkat ?: '-' }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <!-- Segmen 2: Identitas Keluarga (Ayah & Ibu) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
            <h3 class="text-xs font-bold uppercase tracking-wider text-sky-600 mb-4 pb-2 border-b border-slate-100">Segmen 2A — Identitas Ayah</h3>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-sm">
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-500">Nama Ayah</dt>
                    <dd class="font-bold text-slate-900 mt-0.5">{{ $identity->father_name ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Usia</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->father_age ? $identity->father_age . ' tahun' : '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Pendidikan</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->father_education ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Agama</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->father_religion ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Suku Bangsa</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->father_ethnicity ?: '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-500">Pekerjaan</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->father_occupation ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Perkawinan ke</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->father_marriage_order ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Jumlah Anak</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->father_children_count !== null ? $identity->father_children_count : '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-500">Alamat</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->father_address ?: '-' }}</dd>
                </div>
            </dl>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
            <h3 class="text-xs font-bold uppercase tracking-wider text-cyan-600 mb-4 pb-2 border-b border-slate-100">Segmen 2B — Identitas Ibu</h3>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-sm">
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-500">Nama Ibu</dt>
                    <dd class="font-bold text-slate-900 mt-0.5">{{ $identity->mother_name ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Usia</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->mother_age ? $identity->mother_age . ' tahun' : '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Pendidikan</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->mother_education ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Agama</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->mother_religion ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Suku Bangsa</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->mother_ethnicity ?: '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-500">Pekerjaan</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->mother_occupation ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Perkawinan ke</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->mother_marriage_order ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Jumlah Anak</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->mother_children_count !== null ? $identity->mother_children_count : '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-500">Alamat</dt>
                    <dd class="font-semibold text-slate-800 mt-0.5">{{ $identity->mother_address ?: '-' }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <!-- Segmen 3: Urutan Anak & Saudara -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-sky-50/50">
            <h3 class="text-xs font-bold uppercase tracking-wider text-sky-600">Segmen 3 — Urutan Saudara</h3>
            <p class="text-sm font-bold text-slate-900 mt-1">
                Saya adalah anak ke <span class="text-sky-700">{{ $identity->child_order ?: '...' }}</span>
                dari <span class="text-sky-700">{{ $identity->total_siblings ?: '...' }}</span> bersaudara, urutan saudara saya :
            </p>
        </div>

        @if (empty($identity->siblings))
            <div class="p-6 text-xs text-slate-500 italic">Tidak ada daftar urutan saudara yang dicatat.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-3 pl-6 pr-2">No</th>
                            <th class="px-2 py-3">Nama</th>
                            <th class="px-2 py-3">L/P</th>
                            <th class="px-2 py-3">Usia</th>
                            <th class="px-2 py-3">Pendidikan</th>
                            <th class="px-2 py-3">Agama</th>
                            <th class="px-2 py-3">Suku Bangsa</th>
                            <th class="px-2 py-3">Pekerjaan</th>
                            <th class="px-2 py-3">Status Saudara</th>
                            <th class="px-2 py-3">Alamat</th>
                            <th class="py-3 pl-2 pr-6">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($identity->siblings as $sib)
                            <tr>
                                <td class="py-3 pl-6 pr-2 font-bold text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-2 py-3 font-bold text-slate-900 whitespace-nowrap">{{ $sib['name'] ?? '-' }}</td>
                                <td class="px-2 py-3 whitespace-nowrap">{{ $sib['gender'] ?? '-' }}</td>
                                <td class="px-2 py-3 whitespace-nowrap">{{ !empty($sib['age']) ? $sib['age'] . ' th' : '-' }}</td>
                                <td class="px-2 py-3 whitespace-nowrap">{{ $sib['education'] ?? '-' }}</td>
                                <td class="px-2 py-3 whitespace-nowrap">{{ $sib['religion'] ?? '-' }}</td>
                                <td class="px-2 py-3 whitespace-nowrap">{{ $sib['ethnicity'] ?? '-' }}</td>
                                <td class="px-2 py-3">{{ $sib['occupation'] ?? '-' }}</td>
                                <td class="px-2 py-3 whitespace-nowrap">
                                    <span class="inline-flex rounded bg-sky-50 px-2 py-0.5 font-semibold text-sky-700">{{ $sib['sibling_status'] ?? '-' }}</span>
                                </td>
                                <td class="px-2 py-3">{{ $sib['address'] ?? '-' }}</td>
                                <td class="py-3 pl-2 pr-6">{{ $sib['notes'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Segmen 4: Riwayat Pendidikan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <h3 class="text-xs font-bold uppercase tracking-wider text-sky-600">Segmen 4 — Riwayat Pendidikan</h3>
            <p class="text-xs text-slate-500 mt-0.5">Daftar jenjang pendidikan, lembaga pendidikan, tahun masuk, dan tahun lulus</p>
        </div>

        @if (empty($identity->educations))
            <div class="p-6 text-xs text-slate-500 italic">Belum ada riwayat pendidikan yang dicatat.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-3 pl-6 pr-3">No</th>
                            <th class="px-3 py-3">Jenjang Pendidikan</th>
                            <th class="px-3 py-3">Nama Lembaga Pendidikan</th>
                            <th class="px-3 py-3">Tahun Masuk</th>
                            <th class="py-3 pl-3 pr-6">Tahun Lulus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($identity->educations as $edu)
                            <tr>
                                <td class="py-3 pl-6 pr-3 font-bold text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-3 py-3 font-semibold text-sky-700 whitespace-nowrap">{{ $edu['level'] ?? '-' }}</td>
                                <td class="px-3 py-3 font-bold text-slate-900">{{ $edu['institution_name'] ?? '-' }}</td>
                                <td class="px-3 py-3 whitespace-nowrap">{{ $edu['entry_year'] ?? '-' }}</td>
                                <td class="py-3 pl-3 pr-6 whitespace-nowrap">{{ $edu['graduation_year'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Segmen 5: Riwayat Kesehatan Fisik dan Psikologis -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50">
            <h3 class="text-xs font-bold uppercase tracking-wider text-sky-600">Segmen 5 — Riwayat Kesehatan Fisik dan Psikologis</h3>
            <p class="text-xs text-slate-500 mt-0.5">Catatan kondisi kesehatan fisik dan psikologis beserta keterangan tambahan bila Ya</p>
        </div>

        <div class="p-6 overflow-x-auto">
            @php
                $normalizedHealth = \App\Models\Identity::normalizeHealthHistory($identity->health_history ?? []);
                $healthGroups = collect(\App\Models\Identity::HEALTH_HISTORY_QUESTIONS)
                    ->map(fn (array $meta, string $key): array => array_merge($meta, ['key' => $key]))
                    ->groupBy('aspect');
            @endphp
            <table class="min-w-full border-collapse border border-slate-300 text-left text-xs">
                <thead>
                    <tr class="bg-slate-200/80 border-b border-slate-300">
                        <th colspan="6" class="px-4 py-2.5 text-center font-extrabold uppercase tracking-wide text-slate-900">
                            RIWAYAT KESEHATAN FISIK DAN PSIKOLOGIS
                        </th>
                    </tr>
                    <tr class="bg-slate-100 border-b border-slate-300 font-bold text-slate-900">
                        <th class="px-4 py-2.5 text-center border-r border-slate-300 w-28">Aspek</th>
                        <th class="px-3 py-2.5 text-center border-r border-slate-300 w-14">No.</th>
                        <th class="px-4 py-2.5 border-r border-slate-300 min-w-[240px]">Pertanyaan</th>
                        <th class="px-3 py-2.5 text-center border-r border-slate-300 w-20">Tidak</th>
                        <th class="px-3 py-2.5 text-center border-r border-slate-300 w-20">Ya</th>
                        <th class="px-4 py-2.5 min-w-[220px]">Keterangan (bila Ya)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-300 bg-white">
                    @foreach ($healthGroups as $aspectName => $aspectItems)
                        @foreach ($aspectItems as $item)
                            @php
                                $qKey = $item['key'];
                                $entry = $normalizedHealth[$qKey] ?? ['answer' => null, 'notes' => null];
                            @endphp
                            <tr>
                                @if ($loop->first)
                                    <td rowspan="{{ $aspectItems->count() }}"
                                        class="px-4 py-3 text-center font-extrabold text-slate-900 bg-slate-50/60 border-r border-slate-300 align-middle">
                                        {{ $aspectName }}
                                    </td>
                                @endif
                                <td class="px-3 py-2.5 text-center font-semibold text-slate-700 border-r border-slate-300">
                                    {{ $item['no'] }}.
                                </td>
                                <td class="px-4 py-2.5 text-slate-900 font-medium border-r border-slate-300">
                                    {{ $item['question'] }}
                                </td>
                                <td class="px-3 py-2.5 text-center font-bold border-r border-slate-300">
                                    @if ($entry['answer'] === 'Tidak')
                                        <span class="inline-flex items-center justify-center rounded bg-slate-100 px-2 py-0.5 text-slate-800">&check;</span>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center font-bold border-r border-slate-300">
                                    @if ($entry['answer'] === 'Ya')
                                        <span class="inline-flex items-center justify-center rounded bg-amber-100 px-2 py-0.5 text-amber-800">&check;</span>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-slate-700">
                                    {{ $entry['notes'] ?: '-' }}
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Lembar cetak resmi A4 untuk dialog print browser (tidak tampil di layar) --}}
<div class="print-only">
    @include('bk._official_identity_sheet', [
        'identity' => $identity,
        'nit' => $nit,
    ])
</div>
@endsection

