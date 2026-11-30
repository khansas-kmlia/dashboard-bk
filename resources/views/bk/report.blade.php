@extends('layouts.app')

@section('page_title', 'Laporan C-AJI (' . ($periodTypeLabel ?? 'Per Bulan') . ')')
@section('page_subtitle', 'Counseling Administration Journaling of Intelligence — Rekapitulasi jumlah case (' . ($periodTypeLabel ?? 'Per Bulan') . ') dan analisis ragam masalah periode ' . $monthLabel)

@section('content')
<div class="space-y-8 no-print">
    <!-- Top Header & Filter Periode Laporan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <div class="flex flex-col gap-5">
            <div>
                <div class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-sky-600 mb-1">
                    <span>Laporan Resmi Unit C-AJI</span>
                    <span>&bull;</span>
                    <span>Rekapitulasi {{ $periodTypeLabel ?? 'Per Bulan' }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Laporan C-AJI {{ $monthLabel }}
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Menyajikan analisis jumlah case dalam {{ strtolower($periodUnitText ?? '1 bulan') }}, peta ragam masalah yang ada, persentase penyelesaian, serta rincian lengkap tindak lanjut dan kesimpulan konseling.
                </p>
            </div>

            <!-- Action Buttons (CSV, Preview Print, Download Word/PDF, Direct Print) -->
            <div class="flex flex-wrap items-center gap-2.5 pt-3 border-t border-slate-100 no-print">
                @if ($canViewCaseDetails ?? auth()->user()?->canAccessRekap())
                    <a href="{{ route('bk.report.csv', [
                            'period_type' => $periodType ?? 'bulanan',
                            'month' => $selectedMonth,
                            'year' => $selectedYear ?? now()->year,
                            'quarter' => $selectedQuarter ?? 1,
                            'semester' => $selectedSemester ?? 1,
                            'category' => $selectedCategory,
                        ]) }}"
                       class="h-9 inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Unduh CSV / Excel</span>
                    </a>
                @endif

                <a href="{{ route('bk.report.print', [
                        'period_type' => $periodType ?? 'bulanan',
                        'month' => $selectedMonth,
                        'year' => $selectedYear ?? now()->year,
                        'quarter' => $selectedQuarter ?? 1,
                        'semester' => $selectedSemester ?? 1,
                        'category' => $selectedCategory,
                    ]) }}"
                   id="link-preview-cetak-resmi"
                   class="h-9 inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                    <svg class="w-4 h-4 text-slate-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                    <span>Pratinjau Cetak Resmi ({{ $periodTypeLabel ?? 'Per Bulan' }})</span>
                </a>

                <div class="h-9 inline-flex items-center rounded-xl border border-emerald-200 bg-emerald-50/70 p-0.5">
                    <select id="period-download-format"
                            aria-label="Format download laporan BK"
                            class="h-full rounded-l-lg bg-transparent px-2.5 text-xs font-semibold text-emerald-800 focus:outline-none cursor-pointer">
                        <option value="pdf">PDF (.pdf)</option>
                        <option value="docx">Word (.docx)</option>
                    </select>
                    <button type="button"
                            id="btn-download-period-report"
                            onclick="downloadPeriodReportDocument()"
                            class="h-full inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 text-xs font-semibold text-white hover:bg-emerald-500 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Download Laporan</span>
                    </button>
                </div>

                <button type="button"
                        id="btn-cetak-laporan-periode"
                        onclick="cetakLaporanPeriodeResmi()"
                        class="h-9 inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 text-xs font-semibold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                    </svg>
                    <span id="label-btn-cetak-periode">Cetak Laporan ({{ $periodTypeLabel ?? 'Per Bulan' }})</span>
                </button>
            </div>
        </div>

        <!-- Quick Switch Period Tabs -->
        @php
            $activePeriod = $periodType ?? 'bulanan';
        @endphp
        <div class="mt-5 flex flex-wrap items-center gap-2 no-print">
            <span class="text-xs font-bold text-slate-500 mr-1">Mode Periode:</span>
            @foreach (['bulanan' => 'Per Bulan', 'triwulan' => 'Per Triwulan', 'semester' => 'Per Semester', 'tahunan' => 'Tahunan'] as $pKey => $pLabel)
                <button type="button"
                        onclick="selectReportPeriod('{{ $pKey }}')"
                        data-period-tab="{{ $pKey }}"
                        class="period-tab rounded-xl px-3.5 py-1.5 text-xs font-bold transition-colors cursor-pointer {{ $activePeriod === $pKey ? 'bg-sky-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700' }}">
                    {{ $pLabel }}
                </button>
            @endforeach
        </div>

        <!-- Filter Periode Laporan -->
        <form id="report-filter-form" action="{{ route('bk.report') }}" method="GET" class="mt-4 pt-4 border-t border-slate-100 flex flex-col lg:flex-row lg:flex-wrap xl:flex-nowrap items-stretch lg:items-end gap-3.5 no-print">
            <div class="w-full lg:w-44 shrink-0">
                <label for="period_type" class="block text-xs font-bold text-slate-700 mb-1.5">Jenis Periode</label>
                <select name="period_type"
                        id="period_type"
                        onchange="onReportFilterChanged(this.value)"
                        class="w-full h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="bulanan" @selected($activePeriod === 'bulanan')>Per Bulan</option>
                    <option value="triwulan" @selected($activePeriod === 'triwulan')>Per Triwulan</option>
                    <option value="semester" @selected($activePeriod === 'semester')>Per Semester</option>
                    <option value="tahunan" @selected($activePeriod === 'tahunan')>Tahunan</option>
                </select>
            </div>

            <!-- Input: Per Bulan -->
            <div id="period-input-month" class="w-full lg:w-52 shrink-0 {{ $activePeriod === 'bulanan' ? '' : 'hidden' }}">
                <label for="month" class="block text-xs font-bold text-slate-700 mb-1.5">Pilih Bulan &amp; Tahun</label>
                <input type="month"
                       name="month"
                       id="month"
                       value="{{ $selectedMonth }}"
                       onchange="submitReportFilterForm()"
                       class="w-full h-10 rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
            </div>

            <!-- Input: Tahun (untuk Triwulan, Semester, Tahunan) -->
            <div id="period-input-year" class="w-full lg:w-32 shrink-0 {{ $activePeriod !== 'bulanan' ? '' : 'hidden' }}">
                <label for="year" class="block text-xs font-bold text-slate-700 mb-1.5">Tahun</label>
                <select name="year"
                        id="year"
                        onchange="submitReportFilterForm()"
                        class="w-full h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    @foreach (($availableYears ?? [now()->year]) as $yr)
                        <option value="{{ $yr }}" @selected((int) ($selectedYear ?? now()->year) === (int) $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Input: Triwulan -->
            <div id="period-input-quarter" class="w-full lg:w-52 shrink-0 {{ $activePeriod === 'triwulan' ? '' : 'hidden' }}">
                <label for="quarter" class="block text-xs font-bold text-slate-700 mb-1.5">Pilih Triwulan</label>
                <select name="quarter"
                        id="quarter"
                        onchange="submitReportFilterForm()"
                        class="w-full h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="1" @selected((int) ($selectedQuarter ?? 1) === 1)>Triwulan I (Jan - Mar)</option>
                    <option value="2" @selected((int) ($selectedQuarter ?? 1) === 2)>Triwulan II (Apr - Jun)</option>
                    <option value="3" @selected((int) ($selectedQuarter ?? 1) === 3)>Triwulan III (Jul - Sep)</option>
                    <option value="4" @selected((int) ($selectedQuarter ?? 1) === 4)>Triwulan IV (Okt - Des)</option>
                </select>
            </div>

            <!-- Input: Semester -->
            <div id="period-input-semester" class="w-full lg:w-52 shrink-0 {{ $activePeriod === 'semester' ? '' : 'hidden' }}">
                <label for="semester" class="block text-xs font-bold text-slate-700 mb-1.5">Pilih Semester</label>
                <select name="semester"
                        id="semester"
                        onchange="submitReportFilterForm()"
                        class="w-full h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="1" @selected((int) ($selectedSemester ?? 1) === 1)>Semester I (Jan - Jun)</option>
                    <option value="2" @selected((int) ($selectedSemester ?? 1) === 2)>Semester II (Jul - Des)</option>
                </select>
            </div>

            <div class="w-full lg:flex-1 min-w-[200px]">
                <label for="category" class="block text-xs font-bold text-slate-700 mb-1.5">Filter Kategori</label>
                <select name="category"
                        id="category"
                        onchange="submitReportFilterForm()"
                        class="w-full h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20">
                    <option value="">-- Semua Kategori --</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected($selectedCategory === $category->value)>
                            {{ $category->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full lg:w-auto shrink-0">
                <button type="submit"
                        class="w-full lg:w-auto h-10 rounded-xl bg-sky-600 px-5 text-xs font-semibold text-white hover:bg-sky-500 transition-colors cursor-pointer whitespace-nowrap">
                    Tampilkan Laporan
                </button>
            </div>
        </form>
    </div>

    <!-- Section 1: Ringkasan Eksekutif -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Jumlah Case dalam Periode -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-sky-600">Jumlah Case dalam {{ $periodUnitText ?? '1 Bulan' }}</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-4xl font-extrabold text-slate-900">{{ $reportSummary['total_cases'] }}</span>
                <span class="text-sm font-semibold text-slate-500">Kasus</span>
            </div>
            <p class="mt-2 text-xs text-slate-500">
                @if ($reportSummary['diff_from_prev'] > 0)
                    <span class="font-semibold text-rose-600">+{{ $reportSummary['diff_from_prev'] }} kasus</span> dibanding {{ $prevMonthLabel }} ({{ $reportSummary['prev_month_total'] }} kasus)
                @elseif ($reportSummary['diff_from_prev'] < 0)
                    <span class="font-semibold text-emerald-600">{{ $reportSummary['diff_from_prev'] }} kasus</span> dibanding {{ $prevMonthLabel }} ({{ $reportSummary['prev_month_total'] }} kasus)
                @else
                    Sama dengan jumlah kasus {{ $prevMonthLabel }} ({{ $reportSummary['prev_month_total'] }} kasus)
                @endif
            </p>
        </div>

        <!-- Ragam Masalah yang Ada -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-violet-600">Ragam Masalah yang Ada</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-4xl font-extrabold text-slate-900">{{ $reportSummary['active_categories_count'] }}</span>
                <span class="text-sm font-semibold text-slate-500">dari {{ $reportSummary['total_categories_available'] }} Kategori</span>
            </div>
            <p class="mt-2 text-xs text-slate-500">
                @if ($reportSummary['dominant_category'])
                    Dominan: <strong class="text-slate-800">{{ $reportSummary['dominant_category']['category'] }} ({{ $reportSummary['dominant_category']['count'] }})</strong>
                @else
                    Belum ada kasus tercatat pada periode ini
                @endif
            </p>
        </div>

        <!-- Cakupan Layanan Konseling -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-sky-600">Cakupan Layanan Konseling</span>
            <div class="mt-3 flex items-baseline gap-2">
                @if ($canViewCaseDetails ?? auth()->user()?->canAccessRekap())
                    <span class="text-4xl font-extrabold text-slate-900">{{ $reportSummary['unique_students'] }}</span>
                    <span class="text-sm font-semibold text-slate-500">Siswa Terlayani</span>
                @else
                    <span class="text-4xl font-extrabold text-slate-900">{{ count($classBreakdown) }}</span>
                    <span class="text-sm font-semibold text-slate-500">Prodi Terdata</span>
                @endif
            </div>
            <p class="mt-2 text-xs text-slate-500">
                Meliputi <strong class="text-slate-800">{{ count($classBreakdown) }} prodi</strong> pada periode {{ $monthLabel }}
            </p>
        </div>

        <!-- Status Penyelesaian -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Status Tindak Lanjut</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-4xl font-extrabold text-emerald-600">{{ $reportSummary['resolved_count'] }}</span>
                <span class="text-sm font-semibold text-slate-500">Selesai</span>
            </div>
            <p class="mt-2 text-xs text-slate-500">
                <span class="font-semibold text-sky-700">{{ $reportSummary['monitoring_count'] }} Dalam Pemantauan</span>
                @if (($reportSummary['other_count'] ?? 0) > 0)
                    &bull; <span class="font-semibold text-amber-700">{{ $reportSummary['other_count'] }} Status Lain</span>
                @endif
            </p>
        </div>
    </div>

    <!-- Section 2: Rekapitulasi Ragam Masalah yang Ada (Problem Variety Matrix) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">1. Analisis Ragam Masalah yang Ada ({{ $monthLabel }})</h2>
                    <p class="text-xs text-slate-500">Distribusi jumlah kasus, persentase, dan status penanganan untuk setiap kategori masalah BK</p>
                </div>
                <span class="text-xs font-bold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-lg">
                    Total: {{ $reportSummary['total_cases'] }} Case
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-3 pl-6 pr-3">Kategori Masalah / Case</th>
                            <th class="px-3 py-3 text-center">Jumlah Case</th>
                            <th class="px-3 py-3 w-44">Proporsi (%)</th>
                            <th class="px-3 py-3 text-center">Status (Selesai / Dalam Pemantauan)</th>
                            @if ($canViewCaseDetails ?? auth()->user()?->canAccessRekap())
                                <th class="py-3 pl-3 pr-6">Contoh Kasus Periode Ini</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 bg-white">
                        @foreach ($varietyBreakdown as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 pl-6 pr-3">
                                    <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $row['enum']->badgeClasses() }}">
                                        {{ $row['category'] }}
                                    </span>
                                </td>
                                <td class="px-3 py-3.5 text-center">
                                    <span class="text-base font-extrabold {{ $row['count'] > 0 ? 'text-slate-900' : 'text-slate-400' }}">
                                        {{ $row['count'] }}
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full {{ $row['enum']->barColorClass() }}"
                                                 style="width: {{ max($row['percentage'], $row['count'] > 0 ? 6 : 0) }}%"></div>
                                        </div>
                                        <span class="text-xs font-bold text-slate-700 w-12 text-right">{{ $row['percentage'] }}%</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 text-center text-xs whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">{{ $row['resolved'] }} Selesai</span>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-sky-50 text-sky-700 font-semibold">{{ $row['monitoring'] }} Pantau</span>
                                    @if (($row['other'] ?? 0) > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold">{{ $row['other'] }} Lainnya</span>
                                    @endif
                                </td>
                                @if ($canViewCaseDetails ?? auth()->user()?->canAccessRekap())
                                    <td class="py-3.5 pl-3 pr-6 text-xs text-slate-600 max-w-xs">
                                        @if (!empty($row['sample_titles']))
                                            <ul class="list-disc list-inside space-y-0.5">
                                                @foreach ($row['sample_titles'] as $title)
                                                    <li class="truncate" title="{{ $title }}">{{ $title }}</li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span class="text-slate-400 italic">Tidak ada kasus periode ini</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sebaran Tingkat Urgensi & Kelas -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Distribusi Urgensi -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-1">2. Tingkat Urgensi Masalah</h3>
                <p class="text-xs text-slate-500 mb-4">Klasifikasi keparahan kasus pada bulan {{ $monthLabel }}</p>
                <div class="space-y-3">
                    @foreach ($severityBreakdown as $sev)
                        <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200/60">
                            <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $sev['enum']->badgeClasses() }}">
                                Urgensi {{ $sev['label'] }}
                            </span>
                            <div class="text-right">
                                <span class="text-sm font-extrabold text-slate-900">{{ $sev['count'] }} Kasus</span>
                                <span class="text-xs text-slate-500 ml-1">({{ $sev['percentage'] }}%)</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Distribusi per Kelas -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-1">3. Sebaran Kasus per Prodi</h3>
                <p class="text-xs text-slate-500 mb-4">Prodi dengan catatan layanan BK pada {{ $monthLabel }}</p>
                @if (empty($classBreakdown))
                    <p class="text-xs text-slate-400 italic">Belum ada data prodi pada bulan ini.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($classBreakdown as $cls)
                            <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-100 last:border-0">
                                <span class="font-bold text-slate-800">{{ $cls['class'] }}</span>
                                <span class="font-semibold text-indigo-700 bg-indigo-50 px-2.5 py-0.5 rounded-full">
                                    {{ $cls['count'] }} kasus ({{ $cls['percentage'] }}%)
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($canViewCaseDetails ?? auth()->user()?->canAccessRekap())
        <!-- Section 3: Tabel Rincian Lengkap Kasus, Penanganan, Tindak Lanjut & Rangkuman Konseling Bulanan (KHUSUS Psikologi) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">
                        4. Daftar Rincian Kasus, Penanganan, Tindak Lanjut &amp; Rangkuman Konseling ({{ $monthLabel }})
                    </h2>
                    <p class="text-xs text-slate-500">
                        Menampilkan {{ $records->count() }} catatan kasus
                        @if ($selectedCategory)
                            pada kategori <strong>{{ $selectedCategory }}</strong>
                        @endif
                    </p>
                </div>
            </div>

            @if ($records->isEmpty())
                <div class="p-10 text-center text-sm text-slate-500">
                    Tidak ada catatan kasus atau konseling pada periode <strong>{{ $monthLabel }}</strong>.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="py-3 pl-6 pr-2">No</th>
                                <th class="px-2 py-3">Identitas</th>
                                <th class="px-2 py-3">Kategori &amp; Masalah/Case</th>
                                <th class="px-2 py-3">Tgl Konseling</th>
                                <th class="px-2 py-3">Penanganan &amp; Tindak Lanjut</th>
                                <th class="px-2 py-3">Rangkuman Konseling</th>
                                <th class="py-3 pl-2 pr-6">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white align-top">
                            @foreach ($records as $index => $record)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 pl-6 pr-2 font-bold text-slate-500">{{ $index + 1 }}</td>
                                    <td class="px-2 py-3.5 whitespace-nowrap">
                                        <a href="{{ route('bk.show', $record) }}" class="font-bold text-slate-900 hover:text-indigo-600 block text-sm">
                                            {{ $record->student_name }}
                                        </a>
                                        <span class="text-slate-600 font-medium block">
                                            {{ $record->homeroom_teacher }}
                                            @if ($record->student_class)
                                                &bull; {{ $record->student_class }}
                                            @endif
                                            @if ($record->student_grade)
                                                ({{ $record->student_grade }})
                                            @endif
                                            &bull; NIT: {{ $record->student_id_number }}
                                        </span>
                                        <span class="font-mono text-[11px] text-slate-400">{{ $record->case_code }}</span>
                                    </td>
                                    <td class="px-2 py-3.5 max-w-xs">
                                        <span class="inline-flex items-center rounded px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $record->case_category->badgeClasses() }} mb-1">
                                            {{ $record->case_category->value }}
                                        </span>
                                        <p class="font-bold text-slate-900">{{ $record->case_title }}</p>
                                        <p class="text-slate-600 mt-0.5">{{ $record->problem_description }}</p>
                                    </td>
                                    <td class="px-2 py-3.5 whitespace-nowrap">
                                        <div>
                                            <span class="text-[10px] uppercase font-bold text-sky-600 block">Konseling:</span>
                                            <span class="font-semibold text-slate-800">{{ $record->counseling_date->locale('id')->translatedFormat('d M Y') }}</span>
                                        </div>
                                    </td>
                                    <td class="px-2 py-3.5 max-w-xs space-y-1.5">
                                        <div>
                                            <span class="font-bold text-slate-800 block">Tindak Lanjut:</span>
                                            <p class="text-slate-600">{{ $record->handling_action }}</p>
                                        </div>
                                        @if ($record->follow_up)
                                            <div>
                                                <span class="font-bold text-slate-800 block">Rencana:</span>
                                                <p class="text-slate-600">{{ $record->follow_up }}</p>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-2 py-3.5 max-w-xs">
                                        <p class="text-slate-800">{{ $record->counseling_summary }}</p>
                                        <span class="block mt-1 text-[11px] font-semibold text-sky-700">Psikolog: {{ $record->counselor_name }}</span>
                                        @if ($record->assistant_psychologist_name)
                                            <span class="block text-[11px] text-slate-600">Asisten: {{ $record->assistant_psychologist_name }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 pl-2 pr-6 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $record->status->badgeClasses() }}">
                                            {{ $record->status->value }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <!-- Signature Block for Monthly Report Printout -->
            <div class="px-8 py-6 border-t border-slate-200 bg-slate-50/40 grid grid-cols-2 gap-8 text-xs text-slate-600">
                <div>
                    <p>Mengetahui,</p>
                    <p class="font-bold text-slate-800">Kepala Unit Bimbingan Konseling</p>
                    <div class="h-16"></div>
                    <p class="font-bold text-slate-900 underline">........................................................</p>
                </div>
                <div class="text-right">
                    <p>Dilaporkan pada: {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
                    <p class="font-bold text-slate-800">Koordinator Bimbingan &amp; Konseling (BK)</p>
                    <div class="h-16"></div>
                    <p class="font-bold text-slate-900 underline">Dra. Hj. Siti Nurhaliza, M.Pd.</p>
                </div>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 text-xs text-slate-600">
            <strong class="text-slate-900 block mb-1">Informasi Privasi Data Kasus &amp; Rekam Medis</strong>
            <p>Untuk menjaga kerahasiaan rekam medis layanan konseling, rincian data pribadi konseli, hasil konseling, rencana tindak lanjut, serta daftar kasus per individu tidak ditampilkan (baik pada halaman laporan maupun hasil cetak resmi) dan hanya dapat diakses melalui akun <strong>Super Admin</strong> atau <strong>Psikologi / Konselor</strong>.</p>
        </div>
    @endif
</div>

<!-- Lembar Cetak Resmi A4 (Kop Surat STIN) -->
<div class="print-only bg-white">
    @include('bk._official_period_report_sheet')
</div>

<script>
    const periodReportParams = {!! \Illuminate\Support\Js::from([
        'period_type' => $periodType ?? 'bulanan',
        'month' => $selectedMonth,
        'year' => $selectedYear ?? now()->year,
        'quarter' => $selectedQuarter ?? 1,
        'semester' => $selectedSemester ?? 1,
        'category' => $selectedCategory,
    ]) !!};

    function getActiveReportFormParams() {
        return {
            period_type: document.getElementById('period_type')?.value || periodReportParams.period_type,
            month: document.getElementById('month')?.value || periodReportParams.month,
            year: Number(document.getElementById('year')?.value || periodReportParams.year),
            quarter: Number(document.getElementById('quarter')?.value || periodReportParams.quarter),
            semester: Number(document.getElementById('semester')?.value || periodReportParams.semester),
            category: document.getElementById('category')?.value ?? (periodReportParams.category || ''),
        };
    }

    function submitReportFilterForm() {
        const form = document.getElementById('report-filter-form');
        if (form) {
            form.submit();
        }
    }

    function toRomanMonthPeriod(monthNumber) {
        const romans = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return romans[monthNumber] || 'I';
    }

    function getRealtimePeriodCalendar() {
        const now = new Date();
        return {
            client_year: now.getFullYear(),
            client_month: now.getMonth() + 1,
            client_day: now.getDate(),
            month_roman: toRomanMonthPeriod(now.getMonth() + 1),
        };
    }

    function formatIndonesianToday() {
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const now = new Date();
        const day = String(now.getDate()).padStart(2, '0');
        return `${day} ${months[now.getMonth()]} ${now.getFullYear()}`;
    }

    function refreshRealtimePeriodDates() {
        const cal = getRealtimePeriodCalendar();
        const suffixPattern = /\/[IVX]+\/\d{4}$/;
        const replacementSuffix = `/${cal.month_roman}/${cal.client_year}`;

        document.querySelectorAll('[data-period-letter-number]').forEach((el) => {
            if (suffixPattern.test(el.textContent.trim())) {
                el.textContent = el.textContent.trim().replace(suffixPattern, replacementSuffix);
            }
        });

        document.querySelectorAll('[data-period-signature-date]').forEach((el) => {
            el.textContent = formatIndonesianToday();
        });
    }

    document.addEventListener('DOMContentLoaded', refreshRealtimePeriodDates);
    window.addEventListener('beforeprint', refreshRealtimePeriodDates);

    function downloadPeriodReportDocument() {
        const activeParams = getActiveReportFormParams();
        const format = document.getElementById('period-download-format')?.value || 'pdf';
        const cal = getRealtimePeriodCalendar();
        const qs = new URLSearchParams({
            format: format,
            period_type: activeParams.period_type,
            month: String(activeParams.month || ''),
            year: String(activeParams.year || ''),
            quarter: String(activeParams.quarter || '1'),
            semester: String(activeParams.semester || '1'),
            category: String(activeParams.category || ''),
            client_year: String(cal.client_year),
            client_month: String(cal.client_month),
            client_day: String(cal.client_day),
        });
        window.location.href = '{{ route('bk.report.download') }}' + '?' + qs.toString();
    }

    async function cetakLaporanPeriodeResmi() {
        const activeParams = getActiveReportFormParams();
        const needsReloadForMode =
            activeParams.period_type !== periodReportParams.period_type ||
            String(activeParams.month || '') !== String(periodReportParams.month || '') ||
            Number(activeParams.year) !== Number(periodReportParams.year) ||
            Number(activeParams.quarter) !== Number(periodReportParams.quarter) ||
            Number(activeParams.semester) !== Number(periodReportParams.semester) ||
            String(activeParams.category || '') !== String(periodReportParams.category || '');

        if (needsReloadForMode) {
            const qs = new URLSearchParams({
                period_type: activeParams.period_type,
                month: String(activeParams.month || ''),
                year: String(activeParams.year || ''),
                quarter: String(activeParams.quarter || '1'),
                semester: String(activeParams.semester || '1'),
                category: String(activeParams.category || ''),
                auto: '1',
            });
            window.location.href = '{{ route('bk.report.print') }}' + '?' + qs.toString();
            return;
        }

        const button = document.getElementById('btn-cetak-laporan-periode');
        if (button) {
            button.disabled = true;
        }

        const cal = getRealtimePeriodCalendar();

        try {
            const response = await fetch('{{ route('bk.report.print.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    ...activeParams,
                    client_year: cal.client_year,
                    client_month: cal.client_month,
                    client_day: cal.client_day,
                }),
            });

            if (response.ok) {
                const payload = await response.json();
                if (payload.letter_number) {
                    document.querySelectorAll('[data-period-letter-number]').forEach((el) => {
                        el.textContent = payload.letter_number;
                    });
                }
                if (payload.signature_date) {
                    document.querySelectorAll('[data-period-signature-date]').forEach((el) => {
                        el.textContent = payload.signature_date;
                    });
                }
            }
        } catch (error) {
            console.error('Gagal mencatat nomor surat laporan periode:', error);
        } finally {
            if (button) {
                button.disabled = false;
            }
            refreshRealtimePeriodDates();
            window.print();
        }
    }

    function toggleReportPeriodInputs(type) {
        const monthEl = document.getElementById('period-input-month');
        const yearEl = document.getElementById('period-input-year');
        const quarterEl = document.getElementById('period-input-quarter');
        const semesterEl = document.getElementById('period-input-semester');

        if (monthEl) monthEl.classList.toggle('hidden', type !== 'bulanan');
        if (yearEl) yearEl.classList.toggle('hidden', type === 'bulanan');
        if (quarterEl) quarterEl.classList.toggle('hidden', type !== 'triwulan');
        if (semesterEl) semesterEl.classList.toggle('hidden', type !== 'semester');

        document.querySelectorAll('.period-tab').forEach(btn => {
            const active = btn.getAttribute('data-period-tab') === type;
            btn.className = 'period-tab rounded-xl px-3.5 py-1.5 text-xs font-bold transition-colors cursor-pointer ' +
                (active ? 'bg-sky-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700');
        });
    }

    function onReportFilterChanged(type) {
        toggleReportPeriodInputs(type);
        submitReportFilterForm();
    }

    function selectReportPeriod(type) {
        const select = document.getElementById('period_type');
        if (select) {
            select.value = type;
        }
        toggleReportPeriodInputs(type);
        submitReportFilterForm();
    }
</script>
@endsection

