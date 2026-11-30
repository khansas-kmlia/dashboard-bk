@extends('layouts.app')

@section('page_title', 'Detail Kasus & Lembar Konseling')
@section('page_subtitle', 'Nomor Registrasi: ' . $record->case_code . ' — ' . $record->student_name . ($record->student_class ? ' (' . $record->student_class . ($record->student_grade ? ' - Tingkat ' . $record->student_grade : '') . ')' : ' (' . $record->homeroom_teacher . ')'))

@section('content')
<div class="w-full space-y-6">
    <!-- Top Bar Navigation & Actions -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 no-print">
        <div class="min-w-0">
            <a href="{{ route('bk.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-600 hover:text-sky-700 mb-1">
                <span>&larr; Kembali ke Direktori Kasus</span>
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Lembar Rekam Kasus &amp; Konseling C-AJI</h1>
                <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-200/80 text-slate-700">{{ $record->case_code }}</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('bk.print', $record) }}"
               class="h-9 inline-flex items-center gap-2 rounded-xl border border-sky-200 bg-sky-50 px-3.5 text-xs font-semibold text-sky-700 hover:bg-sky-100 transition-colors">
                <span>Pratinjau Surat BK</span>
            </a>

            <div class="h-9 inline-flex items-center rounded-xl border border-emerald-200 bg-emerald-50/70 p-0.5">
                <select id="case-download-format"
                        aria-label="Format download surat kasus"
                        class="h-full rounded-l-lg bg-transparent px-2.5 text-xs font-semibold text-emerald-800 focus:outline-none cursor-pointer">
                    <option value="pdf">PDF (.pdf)</option>
                    <option value="docx">Word (.docx)</option>
                </select>
                <button type="button"
                        id="btn-download-case-document"
                        onclick="downloadCaseDocument()"
                        class="h-full inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 text-xs font-semibold text-white hover:bg-emerald-500 transition-colors cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Download</span>
                </button>
            </div>

            <button type="button"
                    id="btn-cetak-laporan-bk"
                    onclick="cetakLaporanBkResmi()"
                    class="h-9 inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                </svg>
                <span>Cetak Laporan BK</span>
            </button>

            @if (auth()->user()?->canManageCounselingCases())
                <a href="{{ route('bk.edit', $record) }}"
                   class="h-9 inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 text-xs font-semibold text-white hover:bg-sky-500 transition-colors">
                    <span>Edit Catatan</span>
                </a>

                <form action="{{ route('bk.destroy', $record) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data kasus ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="h-9 inline-flex items-center gap-1.5 rounded-xl bg-rose-50 px-3.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition-colors cursor-pointer">
                        <span>Hapus</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Main Document Card (On-Screen View) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden no-print">
        <!-- Document Header Banner -->
        <div class="p-6 sm:p-8 border-b border-slate-200 bg-gradient-to-r from-slate-950 via-sky-950 to-slate-900 text-white">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold bg-white/15 text-white">
                            {{ $record->case_category->value }}
                        </span>
                        <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold bg-white/10 text-sky-200">
                            Urgensi: {{ $record->severity->value }}
                        </span>
                        <span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold bg-emerald-400/20 text-emerald-200">
                            Status: {{ $record->status->value }}
                        </span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-bold text-white">{{ $record->case_title }}</h2>
                </div>
                <div class="text-left md:text-right shrink-0">
                    <p class="text-xs text-sky-200 uppercase tracking-wider font-semibold">Nomor Registrasi C-AJI</p>
                    <p class="text-lg font-mono font-bold text-white">{{ $record->case_code }}</p>
                </div>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-8">
            <!-- 1. Identitas Siswa & Tanggal Penting -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Identitas -->
                <div class="lg:col-span-7 bg-slate-50 rounded-2xl p-5 border border-slate-200/70">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-sky-600">1. Identitas</h3>
                        @if ($record->identity)
                            <a href="{{ route('bk.identitas.show', $record->identity) }}" class="text-xs font-semibold text-sky-600 hover:text-sky-700 no-print">
                                Lihat Biodata Lengkap &rarr;
                            </a>
                        @endif
                    </div>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Nama Lengkap</dt>
                            <dd class="font-bold text-slate-900 mt-0.5">{{ $record->student_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">NIT</dt>
                            <dd class="font-semibold text-slate-800 mt-0.5">{{ $record->student_id_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Jabatan</dt>
                            <dd class="font-semibold text-slate-800 mt-0.5">{{ $record->homeroom_teacher ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Prodi & Tingkat</dt>
                            <dd class="font-semibold text-slate-800 mt-0.5">
                                @if ($record->student_class || $record->student_grade)
                                    {{ $record->student_class ?: '-' }}{{ $record->student_grade ? ' • Tingkat ' . $record->student_grade : '' }}
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Jenis Kelamin</dt>
                            <dd class="font-semibold text-slate-800 mt-0.5">
                                {{ $record->gender === 'P' ? 'Perempuan (P)' : 'Laki-laki (L)' }}
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Kontak Orang Tua / Wali</dt>
                            <dd class="font-semibold text-slate-800 mt-0.5">{{ $record->parent_contact ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Tanggal Konseling & Konselor -->
                <div class="lg:col-span-5 bg-sky-50/50 rounded-2xl p-5 border border-sky-100 flex flex-col justify-between space-y-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-sky-700">Pelaksanaan Konseling &amp; Konselor</h3>
                    <div class="bg-white rounded-xl p-3.5 border border-sky-200/80">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-sky-600 block">Tanggal Konseling</span>
                        <span class="text-base font-extrabold text-slate-900 mt-1 block">
                            {{ $record->counseling_date->locale('id')->translatedFormat('d F Y') }}
                        </span>
                    </div>
                    <div class="bg-white rounded-xl p-3.5 border border-slate-200/80 text-xs space-y-2">
                        <div>
                            <span class="text-slate-500 block">Psikolog:</span>
                            <span class="font-bold text-slate-900 text-sm mt-0.5 block">{{ $record->counselor_name }}</span>
                        </div>
                        @if ($record->assistant_psychologist_name)
                            <div class="pt-2 border-t border-slate-100">
                                <span class="text-slate-500 block">Asisten Psikolog:</span>
                                <span class="font-semibold text-slate-800 mt-0.5 block">{{ $record->assistant_psychologist_name }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 2. Detail Masalah / Case & Hasil Konseling -->
            <div class="space-y-4">
                <div class="rounded-2xl border border-slate-200 p-5">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-rose-600">2. Deskripsi Masalah / Kronologi Case</h3>
                        <span class="text-xs font-semibold text-slate-500">Kategori: {{ $record->case_category->value }}</span>
                    </div>
                    <p class="text-sm text-slate-800 leading-relaxed whitespace-pre-line">{{ $record->problem_description }}</p>
                </div>

                @if ($record->counseling_result)
                    <div class="rounded-2xl border border-sky-200/80 bg-sky-50/20 p-5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-sky-700 mb-2">3. Hasil Konseling</h3>
                        <p class="text-sm text-slate-800 leading-relaxed whitespace-pre-line">{{ $record->counseling_result }}</p>
                    </div>
                @endif

                <!-- Tindak Lanjut dan Rencana -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-slate-200 p-5 bg-amber-50/30">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-amber-700 mb-2">Tindak Lanjut</h3>
                        <p class="text-sm text-slate-800 leading-relaxed whitespace-pre-line">{{ $record->handling_action }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 p-5 bg-sky-50/30">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-sky-700 mb-2">Rencana</h3>
                        <p class="text-sm text-slate-800 leading-relaxed whitespace-pre-line">{{ $record->follow_up ?: 'Belum ada catatan rencana tambahan.' }}</p>
                    </div>
                </div>

                <!-- Kesimpulan -->
                <div class="rounded-2xl border-2 border-sky-100 bg-sky-50/30 p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-sky-700">Kesimpulan (Rangkuman Hasil Konseling)</h3>
                        <span class="text-xs font-medium text-slate-600">
                            Dilaksanakan pada {{ $record->counseling_date->locale('id')->translatedFormat('d F Y') }} oleh <strong>{{ $record->counselor_name }}</strong>
                        </span>
                    </div>
                    <p class="text-sm text-slate-900 leading-relaxed whitespace-pre-line">{{ $record->counseling_summary }}</p>
                </div>

                @if (! empty($record->documentation_photos))
                    <!-- Dokumentasi Foto -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-6">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-sky-600 mb-3">Dokumentasi Foto Konseling ({{ count($record->documentation_photos) }} Foto)</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                            @foreach ($record->documentation_photos as $photoPath)
                                <a href="{{ asset('storage/' . $photoPath) }}"
                                   target="_blank"
                                   class="group block overflow-hidden rounded-xl border border-slate-200 bg-slate-50 hover:border-sky-400 transition-colors">
                                    <div class="aspect-video overflow-hidden bg-slate-100">
                                        <img src="{{ asset('storage/' . $photoPath) }}"
                                             alt="Foto dokumentasi {{ $record->case_code }}"
                                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                                    </div>
                                    <div class="px-3 py-2 text-[11px] font-semibold text-sky-700 flex items-center justify-between">
                                        <span>Foto Dokumentasi #{{ $loop->iteration }}</span>
                                        <span>Buka penuh &rarr;</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Signature Block for Print -->
            <div class="pt-6 border-t border-slate-200 grid grid-cols-2 gap-8 text-xs text-slate-600">
                <div>
                    <p>Mengetahui,</p>
                    <p class="font-bold text-slate-800">{{ $record->homeroom_teacher ?: 'Identitas' }} {{ $record->student_class ? '(Prodi ' . $record->student_class . ($record->student_grade ? ' - Tingkat ' . $record->student_grade : '') . ')' : '' }}</p>
                    <div class="h-16"></div>
                    <p class="font-bold text-slate-900 underline">{{ $record->student_name }}</p>
                </div>
                <div class="text-right">
                    <p>{{ $record->counseling_date->locale('id')->translatedFormat('d F Y') }}</p>
                    <p class="font-bold text-slate-800">Guru Bimbingan & Konseling</p>
                    <div class="h-16"></div>
                    <p class="font-bold text-slate-900 underline">{{ $record->counselor_name }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Info Nomor Surat Cetak Berikutnya & Riwayat Cetak -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 no-print">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Informasi Penomoran Surat Laporan BK</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Nomor surat otomatis dihitung berdasarkan jumlah cetak bulan berjalan (<strong id="info-next-number" class="font-mono text-sky-700">{{ $nextPrintPreview['letter_number'] }}</strong>), dan tanggal tanda tangan diisi otomatis real-time saat dicetak.
                </p>
            </div>
            @if ($latestPrintLog)
                <span class="inline-flex items-center rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200 shrink-0">
                    Terakhir dicetak: <strong class="ml-1 font-mono">{{ $latestPrintLog->letter_number }}</strong> ({{ $latestPrintLog->printed_at->locale('id')->translatedFormat('d M Y H:i') }})
                </span>
            @endif
        </div>
    </div>

    <!-- Printable Official STIN BK Report Layout (Rendered Automatically on Print) -->
    <div class="print-only">
        @include('bk._official_report_sheet', [
            'record' => $record,
            'activeLog' => null,
            'nextPrintPreview' => $nextPrintPreview,
            'signatureDate' => $signatureDate,
            'headOfUnitName' => $headOfUnitName ?? null,
        ])
    </div>

    <!-- Riwayat Kasus Lain dari Siswa Ini -->
    @if ($studentHistory->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 no-print">
            <h3 class="text-base font-bold text-slate-900 mb-3">
                Riwayat Kasus & Konseling Lainnya dari {{ $record->student_name }} ({{ $studentHistory->count() }} catatan)
            </h3>
            <div class="divide-y divide-slate-200 text-sm">
                @foreach ($studentHistory as $history)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs text-slate-500">{{ $history->case_code }}</span>
                                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $history->case_category->badgeClasses() }}">
                                    {{ $history->case_category->value }}
                                </span>
                                <span class="text-xs text-slate-500">{{ $history->counseling_date->locale('id')->translatedFormat('d M Y') }}</span>
                            </div>
                            <p class="font-semibold text-slate-900 mt-1">{{ $history->case_title }}</p>
                        </div>
                        <a href="{{ route('bk.show', $history) }}" class="text-xs font-semibold text-sky-600 hover:text-sky-700 shrink-0">
                            Lihat Detail &rarr;
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<script>
    function toRomanMonthCase(monthNumber) {
        const romans = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        return romans[monthNumber] || 'I';
    }

    function getRealtimeClientCalendar() {
        const now = new Date();
        return {
            client_year: now.getFullYear(),
            client_month: now.getMonth() + 1,
            client_day: now.getDate(),
            month_roman: toRomanMonthCase(now.getMonth() + 1),
        };
    }

    function formatRealTimeIndonesianDate() {
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'long',
            year: 'numeric'
        }).format(new Date());
    }

    function syncRealtimePrintDate(overrideText) {
        const dateText = overrideText || formatRealTimeIndonesianDate();
        document.querySelectorAll('[data-print-signature-date]').forEach((el) => {
            el.textContent = dateText;
        });
    }

    function syncRealtimeCaseLetterPreview() {
        const cal = getRealtimeClientCalendar();
        const suffixPattern = /\/[IVX]+\/\d{4}$/;
        const replacementSuffix = `/${cal.month_roman}/${cal.client_year}`;

        document.querySelectorAll('[data-print-letter-number]').forEach((el) => {
            if (suffixPattern.test(el.textContent.trim())) {
                el.textContent = el.textContent.trim().replace(suffixPattern, replacementSuffix);
            }
        });

        const nextInfo = document.getElementById('info-next-number');
        if (nextInfo && suffixPattern.test(nextInfo.textContent.trim())) {
            nextInfo.textContent = nextInfo.textContent.trim().replace(suffixPattern, replacementSuffix);
        }

        syncRealtimePrintDate();
    }

    function downloadCaseDocument() {
        const format = document.getElementById('case-download-format')?.value || 'pdf';
        const cal = getRealtimeClientCalendar();
        const qs = new URLSearchParams({
            format: format,
            client_year: String(cal.client_year),
            client_month: String(cal.client_month),
            client_day: String(cal.client_day),
        });
        window.location.href = '{{ route('bk.download', $record) }}' + '?' + qs.toString();
    }

    async function cetakLaporanBkResmi() {
        const btn = document.getElementById('btn-cetak-laporan-bk');
        if (btn) {
            btn.disabled = true;
        }

        const cal = getRealtimeClientCalendar();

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
                syncRealtimePrintDate(payload.signature_date || formatRealTimeIndonesianDate());

                const nextSeq = String((payload.monthly_sequence || 0) + 1).padStart(3, '0');
                const nextInfo = document.getElementById('info-next-number');
                if (nextInfo && payload.month_roman && payload.print_year) {
                    nextInfo.textContent = `R/KONSELING-${nextSeq}/UBK/${payload.month_roman}/${payload.print_year}`;
                }
            } else {
                syncRealtimeCaseLetterPreview();
            }
        } catch (e) {
            syncRealtimeCaseLetterPreview();
        } finally {
            if (btn) {
                btn.disabled = false;
            }
        }

        window.print();
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncRealtimeCaseLetterPreview();
    });

    window.addEventListener('beforeprint', () => {
        syncRealtimeCaseLetterPreview();
    });
</script>
@endsection

