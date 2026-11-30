@extends('layouts.app')

@section('page_title', 'Cetak Laporan BK — ' . $record->case_code)
@section('page_subtitle', 'Format Resmi Laporan Bimbingan Konseling STIN dengan Penomoran Otomatis Bulanan & Tanggal Real-Time')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <!-- Top Print Toolbar (Hidden on Paper) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 space-y-3 no-print">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="space-y-1 min-w-0">
                <a href="{{ route('bk.show', $record) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-600 hover:text-sky-700">
                    <span>&larr; Kembali ke Lembar Rekam Kasus &amp; Konseling</span>
                </a>
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                    @if ($activeLog)
                        <span class="inline-flex items-center rounded-md bg-emerald-50 px-2.5 py-0.5 font-bold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                            Tercatat Cetak #{{ $activeLog->monthly_sequence }} Bulan Ini: {{ $activeLog->letter_number }}
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-md bg-sky-50 px-2.5 py-0.5 font-bold text-sky-700 ring-1 ring-inset ring-sky-200">
                            Pratinjau — Nomor Berikutnya: <span data-print-letter-number class="ml-1 font-mono">{{ $nextPrintPreview['letter_number'] }}</span>
                        </span>
                    @endif
                    <span>&bull; Tanggal Cetak Real-Time: <strong data-print-signature-date>{{ $signatureDate }}</strong></span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button"
                        id="btn-toggle-print-editor"
                        data-editor-enabled="1"
                        onclick="togglePrintEditMode()"
                        class="h-9 inline-flex items-center gap-1.5 rounded-xl bg-amber-50 border border-amber-300 px-3.5 text-xs font-bold text-amber-800 hover:bg-amber-100 transition-colors cursor-pointer">
                    <span data-editor-toggle-label>Mode Edit: Aktif</span>
                </button>

                <button type="button"
                        onclick="window.location.reload()"
                        class="h-9 inline-flex items-center gap-1.5 rounded-xl bg-white border border-slate-300 px-3 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors cursor-pointer">
                    <span>Reset Isi</span>
                </button>

                <div class="h-9 inline-flex items-center rounded-xl border border-emerald-200 bg-emerald-50/70 p-0.5">
                    <select id="case-preview-download-format"
                            aria-label="Format download pratinjau surat kasus"
                            class="h-full rounded-l-lg bg-transparent px-2.5 text-xs font-semibold text-emerald-800 focus:outline-none cursor-pointer">
                        <option value="pdf">PDF (.pdf)</option>
                        <option value="docx">Word (.docx)</option>
                    </select>
                    <button type="button"
                            id="btn-download-case-preview"
                            onclick="downloadCasePreviewDocument()"
                            class="h-full inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 text-xs font-bold text-white hover:bg-emerald-500 transition-colors cursor-pointer">
                        <span>Download</span>
                    </button>
                </div>

                <button type="button"
                        id="btn-print-official"
                        onclick="triggerOfficialPrint()"
                        class="h-9 inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 text-xs font-bold text-white shadow-xs hover:bg-sky-500 transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                    </svg>
                    <span>{{ $activeLog ? 'Cetak Ulang (Nomor Baru)' : 'Cetak Laporan BK Resmi' }}</span>
                </button>
            </div>
        </div>

        <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
            <span>
                <strong class="text-sky-700">Hak Edit Akun ({{ auth()->user()?->role->label() }}):</strong>
                Klik langsung teks di lembar surat untuk mengedit isinya sebelum dicetak (perubahan bersifat sementara untuk cetak dan tidak mengubah database).
            </span>
        </div>
    </div>

    <!-- A4 Paper Preview & Print Sheet -->
    <div class="max-w-[210mm] mx-auto bg-white rounded-2xl border border-slate-200/80 shadow-sm px-6 py-8 sm:px-14 sm:py-12 overflow-x-auto print:overflow-visible print-sheet">
        @include('bk._official_report_sheet', [
            'record' => $record,
            'activeLog' => $activeLog,
            'nextPrintPreview' => $nextPrintPreview,
            'signatureDate' => $signatureDate,
            'headOfUnitName' => $headOfUnitName ?? null,
            'editablePreview' => true,
        ])
    </div>
</div>

@include('bk._print_editor_assets', [
    'editorMode' => 'case',
    'canEditDetailCases' => true,
])

<script>
    function toRomanMonthPrint(monthNumber) {
        const romans = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return romans[monthNumber] || 'I';
    }

    function getRealtimePrintCalendar() {
        const now = new Date();
        return {
            client_year: now.getFullYear(),
            client_month: now.getMonth() + 1,
            client_day: now.getDate(),
            month_roman: toRomanMonthPrint(now.getMonth() + 1),
        };
    }

    function formatRealTimeIndonesianDate() {
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'long',
            year: 'numeric'
        }).format(new Date());
    }

    function updateSignatureDatesRealtime(overrideText) {
        const text = overrideText || formatRealTimeIndonesianDate();
        document.querySelectorAll('[data-print-signature-date]').forEach((el) => {
            if (el.getAttribute('data-user-edited') === 'true') {
                return;
            }
            el.textContent = text;
        });
    }

    function syncRealtimePrintPreview() {
        @if (! $activeLog)
            const cal = getRealtimePrintCalendar();
            const suffixPattern = /\/[IVX]+\/\d{4}$/;
            const replacementSuffix = `/${cal.month_roman}/${cal.client_year}`;

            document.querySelectorAll('[data-print-letter-number]').forEach((el) => {
                if (suffixPattern.test(el.textContent.trim())) {
                    el.textContent = el.textContent.trim().replace(suffixPattern, replacementSuffix);
                }
            });
        @endif
        updateSignatureDatesRealtime();
    }

    function downloadCasePreviewDocument() {
        const format = document.getElementById('case-preview-download-format')?.value || 'pdf';
        submitOfficialDocumentDownload(
            '{{ route('bk.download', $record) }}',
            format,
            { log: @json($activeLog?->id) },
            '{{ csrf_token() }}'
        );
    }

    async function triggerOfficialPrint() {
        const btn = document.getElementById('btn-print-official');
        if (btn) {
            btn.disabled = true;
        }

        const cal = getRealtimePrintCalendar();

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const response = await fetch('{{ route('bk.print.store', $record) }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    client_year: cal.client_year,
                    client_month: cal.client_month,
                    client_day: cal.client_day,
                })
            });

            if (response.ok) {
                const payload = await response.json();
                document.querySelectorAll('[data-print-letter-number]').forEach((el) => {
                    el.textContent = payload.letter_number;
                });
                updateSignatureDatesRealtime(payload.signature_date || formatRealTimeIndonesianDate());
            } else {
                syncRealtimePrintPreview();
            }
        } catch (e) {
            syncRealtimePrintPreview();
        } finally {
            if (btn) {
                btn.disabled = false;
            }
        }

        window.print();
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncRealtimePrintPreview();
    });

    window.addEventListener('beforeprint', () => {
        syncRealtimePrintPreview();
    });

    @if ($autoPrint)
        window.addEventListener('load', () => {
            syncRealtimePrintPreview();
            setTimeout(() => window.print(), 250);
        });
    @endif
</script>
@endsection
