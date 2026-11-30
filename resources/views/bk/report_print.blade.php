@extends('layouts.app')

@section('page_title', 'Pratinjau Cetak Laporan ' . ($periodTypeLabel ?? 'BK'))
@section('page_subtitle', 'Format Resmi Laporan ' . ($periodTypeLabel ?? 'Per Bulan') . ' — ' . ($monthLabel ?? ''))

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <!-- Top Print Toolbar (Hidden on Paper) -->
    @php
        $activePrintPeriod = $periodType ?? 'bulanan';
    @endphp
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 space-y-3.5 no-print">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="space-y-1">
                <a href="{{ route('bk.report', [
                        'period_type' => $activePrintPeriod,
                        'month' => $selectedMonth ?? now()->format('Y-m'),
                        'year' => $selectedYear ?? now()->year,
                        'quarter' => $selectedQuarter ?? 1,
                        'semester' => $selectedSemester ?? 1,
                        'category' => $selectedCategory ?? '',
                    ]) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-600 hover:text-sky-700">
                    <span>&larr; Kembali ke Halaman Laporan BK</span>
                </a>
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                    @if ($activeLog)
                        <span class="inline-flex items-center rounded-md bg-emerald-50 px-2.5 py-0.5 font-bold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                            Tercatat Cetak #{{ $activeLog->monthly_sequence }} Bulan Ini: {{ $activeLog->letter_number }}
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-md bg-sky-50 px-2.5 py-0.5 font-bold text-sky-700 ring-1 ring-inset ring-sky-200">
                            Pratinjau ({{ $periodTypeLabel ?? 'Per Bulan' }}) &mdash; Nomor Berikutnya: <span data-period-letter-number class="ml-1 font-mono">{{ $nextPeriodPrintPreview['letter_number'] }}</span>
                        </span>
                    @endif
                    <span>&bull; Kategori: <strong>{{ ($selectedCategory ?? '') !== '' ? $selectedCategory : 'Semua Kategori' }}</strong></span>
                    <span>&bull; Tanggal Real-Time: <strong data-period-signature-date>{{ $signatureDate }}</strong></span>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                        id="btn-print-period-official"
                        onclick="triggerOfficialPeriodPrint()"
                        class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-xs font-bold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                    </svg>
                    <span>{{ $activeLog ? 'Cetak Ulang (Nomor Baru)' : 'Cetak Laporan (' . ($periodTypeLabel ?? 'Per Bulan') . ')' }}</span>
                </button>
            </div>
        </div>

        <!-- Pilih Mode Periode & Kategori langsung pada Pratinjau Cetak -->
        <form id="print-period-filter-form" action="{{ route('bk.report.print') }}" method="GET" class="pt-3 border-t border-slate-100 space-y-2.5">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-xs font-bold text-slate-500 mr-1">Mode Cetak:</span>
                @foreach (['bulanan' => 'Per Bulan', 'triwulan' => 'Per Triwulan', 'semester' => 'Per Semester', 'tahunan' => 'Tahunan'] as $pKey => $pLabel)
                    <button type="button"
                            onclick="switchPrintPreviewPeriod('{{ $pKey }}')"
                            class="rounded-xl px-3 py-1.5 text-xs font-bold transition-colors cursor-pointer {{ $activePrintPeriod === $pKey ? 'bg-sky-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-700' }}">
                        {{ $pLabel }}
                    </button>
                @endforeach
            </div>

            <input type="hidden" name="period_type" id="print_period_type" value="{{ $activePrintPeriod }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
                @if ($activePrintPeriod === 'bulanan')
                    <div class="lg:col-span-4">
                        <label for="print_month" class="block text-[11px] font-bold text-slate-600 mb-1">Bulan &amp; Tahun</label>
                        <input type="month" name="month" id="print_month" value="{{ $selectedMonth ?? now()->format('Y-m') }}" onchange="this.form.submit()"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900">
                    </div>
                @else
                    <input type="hidden" name="month" value="{{ $selectedMonth ?? now()->format('Y-m') }}">
                    <div class="lg:col-span-2">
                        <label for="print_year" class="block text-[11px] font-bold text-slate-600 mb-1">Tahun</label>
                        <select name="year" id="print_year" onchange="this.form.submit()"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900">
                            @foreach (($availableYears ?? [now()->year]) as $yr)
                                <option value="{{ $yr }}" @selected((int) ($selectedYear ?? now()->year) === (int) $yr)>{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($activePrintPeriod === 'triwulan')
                    <div class="lg:col-span-3">
                        <label for="print_quarter" class="block text-[11px] font-bold text-slate-600 mb-1">Triwulan</label>
                        <select name="quarter" id="print_quarter" onchange="this.form.submit()"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900">
                            <option value="1" @selected((int) ($selectedQuarter ?? 1) === 1)>Triwulan I (Jan - Mar)</option>
                            <option value="2" @selected((int) ($selectedQuarter ?? 1) === 2)>Triwulan II (Apr - Jun)</option>
                            <option value="3" @selected((int) ($selectedQuarter ?? 1) === 3)>Triwulan III (Jul - Sep)</option>
                            <option value="4" @selected((int) ($selectedQuarter ?? 1) === 4)>Triwulan IV (Okt - Des)</option>
                        </select>
                    </div>
                @elseif ($activePrintPeriod === 'semester')
                    <div class="lg:col-span-3">
                        <label for="print_semester" class="block text-[11px] font-bold text-slate-600 mb-1">Semester</label>
                        <select name="semester" id="print_semester" onchange="this.form.submit()"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900">
                            <option value="1" @selected((int) ($selectedSemester ?? 1) === 1)>Semester I (Jan - Jun)</option>
                            <option value="2" @selected((int) ($selectedSemester ?? 1) === 2)>Semester II (Jul - Des)</option>
                        </select>
                    </div>
                @endif

                <div class="lg:col-span-5">
                    <label for="print_category" class="block text-[11px] font-bold text-slate-600 mb-1">Filter Kategori</label>
                    <select name="category" id="print_category" onchange="this.form.submit()"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900">
                        <option value="">-- Semua Kategori --</option>
                        @foreach (($categories ?? collect()) as $cat)
                            <option value="{{ $cat->value }}" @selected(($selectedCategory ?? '') === $cat->value)>
                                {{ $cat->value }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <button type="submit"
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer">
                        Terapkan
                    </button>
                </div>
            </div>
        </form>

        <!-- Kontrol Edit Pratinjau Sesuai Hak Akses Role -->
        <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div class="text-[11px] text-slate-600">
                <strong class="text-sky-700">Hak Edit Akun ({{ auth()->user()?->role->label() }}):</strong>
                @if ($canViewCaseDetails ?? auth()->user()?->canAccessRekap())
                    <span>Klik langsung teks atau sel tabel pada laporan (termasuk daftar rincian kasus) untuk mengedit sebelum dicetak.</span>
                @else
                    <span>Klik langsung teks atau sel statistik agregat pada laporan untuk mengedit sebelum dicetak (tanpa akses rincian rekam medis/konseling).</span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button"
                        id="btn-toggle-print-editor"
                        data-editor-enabled="1"
                        onclick="togglePrintEditMode()"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-amber-50 border border-amber-300 px-3.5 py-2 text-xs font-bold text-amber-800 hover:bg-amber-100 transition-colors cursor-pointer">
                    <span data-editor-toggle-label>Mode Edit: Aktif</span>
                </button>

                <button type="button"
                        onclick="window.location.reload()"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    <span>Reset Isi</span>
                </button>

                <div class="inline-flex items-center rounded-xl border border-emerald-200 bg-emerald-50/70 p-0.5">
                    <select id="period-preview-download-format"
                            aria-label="Format download pratinjau laporan BK"
                            class="rounded-l-lg bg-transparent px-2.5 py-1.5 text-xs font-semibold text-emerald-800 focus:outline-none cursor-pointer">
                        <option value="pdf">PDF (.pdf)</option>
                        <option value="docx">Word (.docx)</option>
                    </select>
                    <button type="button"
                            id="btn-download-period-preview"
                            onclick="downloadPeriodPreviewDocument()"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-500 transition-colors cursor-pointer">
                        <span>Download</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- A4 Paper Preview & Print Sheet -->
    <div class="max-w-[210mm] mx-auto bg-white rounded-2xl border border-slate-200/80 shadow-sm px-10 py-10 sm:px-14 sm:py-12 print-sheet">
        @include('bk._official_period_report_sheet', [
            'editablePreview' => true,
        ])
    </div>
</div>

@include('bk._print_editor_assets', [
    'editorMode' => 'period',
    'canEditDetailCases' => ($canViewCaseDetails ?? auth()->user()?->canAccessRekap()),
])

<script>
    function switchPrintPreviewPeriod(periodType) {
        const input = document.getElementById('print_period_type');
        const form = document.getElementById('print-period-filter-form');
        if (input && form) {
            input.value = periodType;
            form.submit();
        }
    }

    function toRomanMonthPeriodPrint(monthNumber) {
        const romans = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return romans[monthNumber] || 'I';
    }

    function getRealtimePeriodPrintCalendar() {
        const now = new Date();
        return {
            client_year: now.getFullYear(),
            client_month: now.getMonth() + 1,
            client_day: now.getDate(),
            month_roman: toRomanMonthPeriodPrint(now.getMonth() + 1),
        };
    }

    function formatRealTimeIndonesianDatePeriod() {
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'long',
            year: 'numeric'
        }).format(new Date());
    }

    function updatePeriodSignatureDatesRealtime(overrideText) {
        const text = overrideText || formatRealTimeIndonesianDatePeriod();
        document.querySelectorAll('[data-period-signature-date]').forEach((el) => {
            if (el.getAttribute('data-user-edited') === 'true') {
                return;
            }
            el.textContent = text;
        });
    }

    function syncRealtimePeriodPrintPreview() {
        @if (! $activeLog)
            const cal = getRealtimePeriodPrintCalendar();
            const suffixPattern = /\/[IVX]+\/\d{4}$/;
            const replacementSuffix = `/${cal.month_roman}/${cal.client_year}`;

            document.querySelectorAll('[data-period-letter-number]').forEach((el) => {
                if (suffixPattern.test(el.textContent.trim())) {
                    el.textContent = el.textContent.trim().replace(suffixPattern, replacementSuffix);
                }
            });
        @endif
        updatePeriodSignatureDatesRealtime();
    }

    function downloadPeriodPreviewDocument() {
        const format = document.getElementById('period-preview-download-format')?.value || 'pdf';
        submitOfficialDocumentDownload(
            '{{ route('bk.report.download') }}',
            format,
            {
                period_type: @json($periodType ?? 'bulanan'),
                month: @json($selectedMonth ?? now()->format('Y-m')),
                year: @json($selectedYear ?? now()->year),
                quarter: @json($selectedQuarter ?? 1),
                semester: @json($selectedSemester ?? 1),
                category: @json($selectedCategory ?? ''),
                log: @json($activeLog?->id),
            },
            '{{ csrf_token() }}'
        );
    }

    async function triggerOfficialPeriodPrint() {
        const btn = document.getElementById('btn-print-period-official');
        if (btn) {
            btn.disabled = true;
        }

        const cal = getRealtimePeriodPrintCalendar();

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const response = await fetch('{{ route('bk.report.print.store') }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    period_type: @json($periodType ?? 'bulanan'),
                    month: @json($selectedMonth ?? now()->format('Y-m')),
                    year: @json($selectedYear ?? now()->year),
                    quarter: @json($selectedQuarter ?? 1),
                    semester: @json($selectedSemester ?? 1),
                    category: @json($selectedCategory ?? ''),
                    client_year: cal.client_year,
                    client_month: cal.client_month,
                    client_day: cal.client_day,
                })
            });

            if (response.ok) {
                const payload = await response.json();
                document.querySelectorAll('[data-period-letter-number]').forEach((el) => {
                    el.textContent = payload.letter_number;
                });
                updatePeriodSignatureDatesRealtime(payload.signature_date || formatRealTimeIndonesianDatePeriod());
            } else {
                syncRealtimePeriodPrintPreview();
            }
        } catch (e) {
            syncRealtimePeriodPrintPreview();
        } finally {
            if (btn) {
                btn.disabled = false;
            }
        }

        window.print();
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncRealtimePeriodPrintPreview();
    });

    window.addEventListener('beforeprint', () => {
        syncRealtimePeriodPrintPreview();
    });

    @if ($autoPrint ?? false)
        window.addEventListener('load', () => {
            updatePeriodSignatureDatesRealtime();
            setTimeout(() => {
                @if ($activeLog)
                    window.print();
                @else
                    triggerOfficialPeriodPrint();
                @endif
            }, 250);
        });
    @endif
</script>
@endsection
