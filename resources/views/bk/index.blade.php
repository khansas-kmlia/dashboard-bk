@extends('layouts.app')

@section('page_title', 'Data Kasus & Pencarian Siswa')
@section('page_subtitle', 'Telusuri data kasus dan konseling berdasarkan nama siswa, kategori case, tanggal spesifik, atau bulan')

@section('content')
<div class="space-y-6">
    <!-- Filter Result Summary Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Data Ditemukan</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $filterSummary['total_found'] }} <span class="text-xs font-semibold text-slate-500">Kasus</span></p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-sky-600">Dalam Pemantauan</span>
                <p class="text-2xl font-extrabold text-sky-600 mt-0.5">{{ $filterSummary['monitoring_count'] }} <span class="text-xs font-semibold text-slate-500">Kasus</span></p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
            </span>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Selesai Ditangani</span>
                <p class="text-2xl font-extrabold text-emerald-600 mt-0.5">{{ $filterSummary['resolved_count'] }} <span class="text-xs font-semibold text-slate-500">Kasus</span></p>
            </div>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </div>
    </div>

    <!-- Search & Filter Box -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Filter & Pencarian Data Kasus BK</h2>
                    <p class="text-xs text-slate-500">Cari berdasarkan Nama Siswa, Kategori Case, Tanggal Spesifik, atau Bulan</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                @if (array_filter($filters, fn ($v, $k) => $k !== 'date_field' && !empty($v), ARRAY_FILTER_USE_BOTH))
                    <a href="{{ route('bk.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600 hover:text-rose-700">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                        <span>Reset Semua Filter</span>
                    </a>
                @endif
                @if (auth()->user()?->canManageCounselingCases())
                    <a href="{{ route('bk.create') }}"
                       class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-sky-500 transition-colors">
                        <span>+ Catat Kasus Baru</span>
                    </a>
                @elseif (auth()->user()?->canAccessIdentitas())
                    <a href="{{ route('bk.identitas') }}"
                       class="inline-flex items-center gap-1.5 rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-sky-500 transition-colors">
                        <span>+ Catat Identitas</span>
                    </a>
                @endif
            </div>
        </div>

        <form action="{{ route('bk.index') }}" method="GET" class="mt-4 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-4">
                <!-- Cari Nama Lengkap / NIT / Masalah -->
                <div class="lg:col-span-4">
                    <label for="search" class="block text-xs font-semibold text-slate-700 mb-1.5">Cari Nama Lengkap / NIT / Kata Kunci</label>
                    <input type="text"
                           name="search"
                           id="search"
                           value="{{ $filters['search'] }}"
                           placeholder="Ketik nama lengkap, NIT, prodi, atau kasus..."
                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                </div>

                <!-- Filter Kategori Case -->
                <div class="lg:col-span-3">
                    <label for="category" class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori Case / Masalah</label>
                    <select name="category"
                            id="category"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                        <option value="">-- Semua Kategori Case --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}" @selected($filters['category'] === $category->value)>
                                {{ $category->value }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Bulan (YYYY-MM) -->
                <div class="lg:col-span-2">
                    <label for="month" class="block text-xs font-semibold text-slate-700 mb-1.5">Filter Bulan</label>
                    <input type="month"
                           name="month"
                           id="month"
                           value="{{ $filters['month'] }}"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                </div>

                <!-- Filter Tanggal Spesifik -->
                <div class="lg:col-span-3">
                    <label for="date" class="block text-xs font-semibold text-slate-700 mb-1.5">Filter Tanggal Spesifik</label>
                    <input type="date"
                           name="date"
                           id="date"
                           value="{{ $filters['date'] }}"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 pt-1 items-end">
                <div class="lg:col-span-3">
                    <label for="class" class="block text-xs font-semibold text-slate-700 mb-1.5">Prodi</label>
                    <select name="class"
                            id="class"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                        <option value="">Semua Prodi</option>
                        @foreach ($availableClasses as $className)
                            <option value="{{ $className }}" @selected($filters['class'] === $className)>{{ $className }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="grade" class="block text-xs font-semibold text-slate-700 mb-1.5">Tingkat</label>
                    <select name="grade"
                            id="grade"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                        <option value="">Semua Tingkat</option>
                        @foreach ($availableGrades as $gradeName)
                            <option value="{{ $gradeName }}" @selected(($filters['grade'] ?? '') === $gradeName)>{{ $gradeName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-4">
                    <label for="status" class="block text-xs font-semibold text-slate-700 mb-1.5">Status Penanganan</label>
                    <select name="status"
                            id="status"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                        <option value="">-- Semua Status --</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->value }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2 flex items-center gap-2">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <span>Cari</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    @include('bk._export_import_panel', [
        'allowAccess' => auth()->user()?->canManageCounselingCases(),
        'badgeLabel' => 'Super Admin & Psikolog/Konselor',
        'title' => 'Export & Import Excel Rekap Data Kasus',
        'description' => 'Unduh rekap data kasus sesuai filter aktif ke file Microsoft Excel (.xlsx) atau impor catatan kasus konseling secara massal menggunakan file Excel (.xlsx).',
        'columnHint' => 'File hasil Export Excel dan Template Excel (.xlsx) siap dibuka di Microsoft Excel dan dapat langsung diimpor kembali.',
        'exportUrl' => route('bk.export', array_filter($filters)),
        'exportLabel' => 'Export Kasus (Excel)',
        'templateUrl' => route('bk.template'),
        'importUrl' => route('bk.import'),
        'importLabel' => 'Import Excel',
    ])

    <!-- Records List Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-slate-50/50">
            <div>
                <h3 class="text-base font-bold text-slate-900">Tabel Direktori Kasus & Konseling Siswa</h3>
                <p class="text-xs text-slate-500">
                    Menampilkan <strong class="text-slate-800">{{ $records->total() }}</strong> catatan kasus yang sesuai dengan filter pencarian
                </p>
            </div>
            @if (!empty($filters['month']))
                <a href="{{ route('bk.report', ['month' => $filters['month']]) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-600 hover:text-sky-700">
                    <span>Buka Laporan Bulan {{ $filters['month'] }}</span>
                    <span>&rarr;</span>
                </a>
            @endif
        </div>

        @if ($records->isEmpty())
            <div class="p-12 text-center">
                <h4 class="text-base font-bold text-slate-900">Tidak ada data kasus ditemukan</h4>
                <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto">
                    Belum ada catatan kasus atau konseling yang cocok dengan filter pencarian Anda.
                </p>
                <div class="mt-5 flex items-center justify-center gap-3">
                    <a href="{{ route('bk.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Reset Filter
                    </a>
                    <a href="{{ route('bk.create') }}" class="rounded-xl bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-500">
                        + Catat Kasus Baru
                    </a>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="py-3.5 pl-6 pr-3">Identitas</th>
                            <th scope="col" class="px-3 py-3.5">Masalah / Case</th>
                            <th scope="col" class="px-3 py-3.5">Tanggal Konseling</th>
                            <th scope="col" class="px-3 py-3.5">Penanganan, Tindak Lanjut & Rangkuman</th>
                            <th scope="col" class="px-3 py-3.5">Status</th>
                            <th scope="col" class="py-3.5 pl-3 pr-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 bg-white align-top">
                        @foreach ($records as $record)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-4 pl-6 pr-3 whitespace-nowrap">
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 rounded-full bg-sky-100 text-sky-700 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                                            {{ strtoupper(substr($record->student_name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <a href="{{ route('bk.show', $record) }}" class="font-bold text-slate-900 hover:text-sky-600 transition-colors block">
                                                {{ $record->student_name }}
                                            </a>
                                            <div class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-1.5">
                                                <span class="font-medium text-slate-700">
                                                    {{ $record->homeroom_teacher }}
                                                    @if ($record->student_class)
                                                        &bull; {{ $record->student_class }}
                                                    @endif
                                                    @if ($record->student_grade)
                                                        ({{ $record->student_grade }})
                                                    @endif
                                                </span>
                                                <span>&bull;</span>
                                                <span>NIT: {{ $record->student_id_number }}</span>
                                            </div>
                                            <span class="inline-block mt-1 font-mono text-[11px] text-slate-400">{{ $record->case_code }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-3 py-4 max-w-xs">
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $record->case_category->badgeClasses() }}">
                                            {{ $record->case_category->value }}
                                        </span>
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $record->severity->badgeClasses() }}">
                                            Urgensi: {{ $record->severity->value }}
                                        </span>
                                    </div>
                                    <p class="font-semibold text-slate-900 line-clamp-2">{{ $record->case_title }}</p>
                                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $record->problem_description }}</p>
                                </td>

                                <td class="px-3 py-4 whitespace-nowrap text-xs">
                                    <div class="bg-sky-50/60 border border-sky-100 rounded-lg px-2.5 py-1.5">
                                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-sky-600">Tgl Konseling</span>
                                        <span class="font-bold text-slate-800">{{ $record->counseling_date->locale('id')->translatedFormat('d M Y') }}</span>
                                    </div>
                                </td>

                                <td class="px-3 py-4 max-w-md text-xs space-y-1.5">
                                    <div>
                                        <span class="font-bold text-slate-700">Penanganan:</span>
                                        <span class="text-slate-600 line-clamp-1">{{ $record->handling_action }}</span>
                                    </div>
                                    @if ($record->follow_up)
                                        <div>
                                            <span class="font-bold text-slate-700">Tindak Lanjut:</span>
                                            <span class="text-slate-600 line-clamp-1">{{ $record->follow_up }}</span>
                                        </div>
                                    @endif
                                    <div class="bg-slate-50 rounded-lg p-2 border border-slate-100">
                                        <span class="font-bold text-sky-700 block">Rangkuman Konseling ({{ $record->counselor_name }}):</span>
                                        <p class="text-slate-600 line-clamp-2 mt-0.5">{{ $record->counseling_summary }}</p>
                                    </div>
                                </td>

                                <td class="px-3 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $record->status->badgeClasses() }}">
                                        {{ $record->status->value }}
                                    </span>
                                </td>

                                <!-- Aksi -->
                                <td class="py-4 pl-3 pr-6 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('bk.show', $record) }}"
                                           class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-sky-50 hover:text-sky-700 transition-colors">
                                            Detail
                                        </a>
                                        @if (auth()->user()?->canManageCounselingCases())
                                            <a href="{{ route('bk.edit', $record) }}"
                                               class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-amber-50 hover:text-amber-700 transition-colors">
                                                Edit
                                            </a>
                                            <form action="{{ route('bk.destroy', $record) }}"
                                                  method="POST"
                                                  class="inline"
                                                  data-case-label="{{ $record->case_code }} ({{ $record->student_name }})"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus data kasus ' + this.dataset.caseLabel + '?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition-colors cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($records->hasPages())
                <div class="px-6 py-4 border-t border-slate-200/80 bg-slate-50/40">
                    {{ $records->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
