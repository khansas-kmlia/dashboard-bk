@php
    $activePeriodType = $periodType ?? 'bulanan';
    $activePeriodTypeLabel = $periodTypeLabel ?? 'Per Bulan';
    $activeMonthLabel = $monthLabel ?? '';
    $activeCategory = $selectedCategory ?? '';
    $activeLetterNumber = ($activeLog?->letter_number ?? null)
        ?? ($nextPeriodPrintPreview['letter_number'] ?? \App\Models\ReportPrintLog::formatPeriodLetterNumber(1, \Illuminate\Support\Carbon::now()));
    $activeSignatureDate = $signatureDate ?? \Illuminate\Support\Carbon::now()->locale('id')->translatedFormat('d F Y');
    $resolvedHeadOfUnitName = ($headOfUnitName ?? null) ?: (\App\Models\User::query()->where('role', \App\Enums\UserRole::Atasan->value)->orderBy('id')->value('name') ?: '_______________');
    $resolvedPsychologistName = $primaryPsychologistName ?? (\App\Models\PsychologistItem::names()[0] ?? 'Bella Kissela, M. Psi., Psikolog.');
    $showDetailCases = $canViewCaseDetails ?? (auth()->user()?->canAccessRekap() ?? false);
    $isEditable = (bool) ($editablePreview ?? false);
@endphp

<div @if ($isEditable) id="official-print-sheet-root" @endif class="bg-white text-black leading-[1.6] text-[12pt]" style="font-family: 'Times New Roman', Times, serif;">
    <!-- Kop Surat Resmi STIN -->
    @include('bk._official_kop', [
        'letterNumber' => $activeLetterNumber,
        'letterNumberAttribute' => 'data-period-letter-number',
    ])

    <!-- Judul Laporan Periode Resmi -->
    <div class="text-center mt-5 mb-5">
        <p class="font-bold uppercase text-[12.5pt] underline underline-offset-4" @if ($isEditable) data-editable="true" data-doc-field="report_title" @endif>
            LAPORAN {{ strtoupper($activePeriodTypeLabel) }} BIMBINGAN KONSELING
        </p>
        <p class="font-bold uppercase text-[11.5pt] mt-1" @if ($isEditable) data-editable="true" data-doc-field="report_subtitle" @endif>
            PERIODE: {{ strtoupper($activeMonthLabel) }}
            @if ($activeCategory !== '')
                &mdash; KATEGORI: {{ strtoupper($activeCategory) }}
            @endif
        </p>
    </div>

    <!-- Paragraf Pembuka Formal -->
    <p class="text-[12pt] text-justify mb-4 leading-[1.65]" @if ($isEditable) data-editable="true" data-doc-field="report_intro" @endif>
        Dengan hormat, bersama ini kami sampaikan laporan rekapitulasi pelaksanaan layanan Bimbingan dan Konseling Unit Bimbingan Konseling Sekolah Tinggi Intelijen Negara untuk periode
        <strong>{{ strtolower($activePeriodTypeLabel) }} ({{ $activeMonthLabel }})</strong>{{ $activeCategory !== '' ? ' khusus pada kategori masalah ' . $activeCategory : '' }} berdasarkan catatan tanggal konseling yang telah dilaksanakan.
    </p>

    <div class="space-y-4 text-[12pt]">
        <!-- I. Ringkasan Pelaksanaan Layanan -->
        <div class="break-inside-avoid">
            <div class="flex items-baseline gap-2.5 font-bold break-after-avoid">
                <span class="w-7 text-right shrink-0">I.</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_summary_title" @endif>Ringkasan Statistik Layanan Konseling</span>
            </div>
            <div class="pl-9 mt-1.5">
                <table class="w-full border-collapse border-0 text-[12pt]">
                    <tbody>
                        <tr>
                            <td class="w-52 py-0.5 align-top">Mode Periode Laporan</td>
                            <td class="w-4 py-0.5 align-top">:</td>
                            <td class="py-0.5" @if ($isEditable) data-editable="true" data-doc-field="period_mode_text" @endif>{{ $activePeriodTypeLabel }} ({{ $activeMonthLabel }})</td>
                        </tr>
                        <tr>
                            <td class="py-0.5 align-top">Kategori Masalah</td>
                            <td class="py-0.5 align-top">:</td>
                            <td class="py-0.5" @if ($isEditable) data-editable="true" data-doc-field="period_category_text" @endif>{{ $activeCategory !== '' ? $activeCategory : 'Semua Kategori' }}</td>
                        </tr>
                        <tr>
                            <td class="py-0.5 align-top">Jumlah Kasus Tercatat</td>
                            <td class="py-0.5 align-top">:</td>
                            <td class="py-0.5" @if ($isEditable) data-editable="true" data-doc-field="period_total_cases" @endif>
                                {{ $reportSummary['total_cases'] }} Kasus
                                ({{ $reportSummary['diff_from_prev'] > 0 ? '+' . $reportSummary['diff_from_prev'] : $reportSummary['diff_from_prev'] }} dibanding {{ $prevMonthLabel }})
                            </td>
                        </tr>
                        <tr>
                            <td class="py-0.5 align-top">Status Penanganan</td>
                            <td class="py-0.5 align-top">:</td>
                            <td class="py-0.5" @if ($isEditable) data-editable="true" data-doc-field="period_status_text" @endif>
                                {{ $reportSummary['resolved_count'] }} Selesai,
                                {{ $reportSummary['monitoring_count'] }} Dalam Pemantauan
                                @if (($reportSummary['other_count'] ?? 0) > 0)
                                    , {{ $reportSummary['other_count'] }} Status Lain
                                @endif
                            </td>
                        </tr>
                        @if ($showDetailCases)
                            <tr>
                                <td class="py-0.5 align-top">Jumlah Konseli Terlayani</td>
                                <td class="py-0.5 align-top">:</td>
                                <td class="py-0.5" @if ($isEditable) data-editable="true" data-doc-field="period_unique_students" @endif>{{ $reportSummary['unique_students'] }} Personil</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <!-- II. Rekapitulasi Berdasarkan Kategori Masalah -->
        <div class="break-inside-avoid">
            <div class="flex items-baseline gap-2.5 font-bold break-after-avoid">
                <span class="w-7 text-right shrink-0">II.</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_variety_title" @endif>Rekapitulasi Kategori Masalah{{ $activeCategory !== '' ? ' (' . $activeCategory . ')' : '' }}</span>
            </div>
            <div class="pl-9 mt-2">
                <table class="w-full table-fixed border-collapse border border-black text-[10.5pt] leading-[1.35]">
                    <thead>
                        <tr class="font-bold bg-slate-100">
                            <th class="border border-black px-2 py-1.5 text-center align-middle w-[8%]">No</th>
                            <th class="border border-black px-2 py-1.5 text-center align-middle w-[40%]">Kategori Masalah</th>
                            <th class="border border-black px-2 py-1.5 text-center align-middle w-[12%]">Jumlah</th>
                            <th class="border border-black px-2 py-1.5 text-center align-middle w-[14%]">Proporsi</th>
                            <th class="border border-black px-2 py-1.5 text-center align-middle w-[12%]">Selesai</th>
                            <th class="border border-black px-2 py-1.5 text-center align-middle w-[14%]">Pemantauan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($varietyBreakdown as $row)
                            <tr class="even:bg-slate-50/70">
                                <td class="border border-black px-2 py-1 text-center align-top" @if ($isEditable) data-editable="true" @endif>{{ $loop->iteration }}</td>
                                <td class="border border-black px-2 py-1 align-top break-words" @if ($isEditable) data-editable="true" @endif>{{ $row['category'] }}</td>
                                <td class="border border-black px-2 py-1 text-center align-top" @if ($isEditable) data-editable="true" @endif>{{ $row['count'] }}</td>
                                <td class="border border-black px-2 py-1 text-center align-top" @if ($isEditable) data-editable="true" @endif>{{ $row['percentage'] }}%</td>
                                <td class="border border-black px-2 py-1 text-center align-top" @if ($isEditable) data-editable="true" @endif>{{ $row['resolved'] }}</td>
                                <td class="border border-black px-2 py-1 text-center align-top" @if ($isEditable) data-editable="true" @endif>{{ $row['monitoring'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- III. Tingkat Urgensi & Sebaran per Prodi -->
        <div class="break-inside-avoid">
            <div class="flex items-baseline gap-2.5 font-bold break-after-avoid">
                <span class="w-7 text-right shrink-0">III.</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_urgensi_title" @endif>Tingkat Urgensi &amp; Sebaran per Prodi</span>
            </div>
            <div class="pl-9 mt-2 grid grid-cols-2 gap-4 items-start break-inside-avoid">
                <table class="w-full table-fixed border-collapse border border-black text-[10.5pt] leading-[1.35]">
                    <thead>
                        <tr class="font-bold bg-slate-100">
                            <th class="border border-black px-2 py-1.5 text-center align-middle w-[64%]">Tingkat Urgensi</th>
                            <th class="border border-black px-2 py-1.5 text-center align-middle w-[36%]">Jumlah (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($severityBreakdown as $sev)
                            <tr class="even:bg-slate-50/70">
                                <td class="border border-black px-2 py-1 break-words" @if ($isEditable) data-editable="true" @endif>{{ $sev['label'] }}</td>
                                <td class="border border-black px-2 py-1 text-center whitespace-nowrap" @if ($isEditable) data-editable="true" @endif>{{ $sev['count'] }} ({{ $sev['percentage'] }}%)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <table class="w-full table-fixed border-collapse border border-black text-[10.5pt] leading-[1.35]">
                    <thead>
                        <tr class="font-bold bg-slate-100">
                            <th class="border border-black px-2 py-1.5 text-center align-middle w-[64%]">Prodi / Unit</th>
                            <th class="border border-black px-2 py-1.5 text-center align-middle w-[36%]">Jumlah (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classBreakdown as $cls)
                            <tr class="even:bg-slate-50/70">
                                <td class="border border-black px-2 py-1 break-words" @if ($isEditable) data-editable="true" @endif>{{ $cls['class'] }}</td>
                                <td class="border border-black px-2 py-1 text-center whitespace-nowrap" @if ($isEditable) data-editable="true" @endif>{{ $cls['count'] }} ({{ $cls['percentage'] }}%)</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="border border-black px-2 py-1 text-center" @if ($isEditable) data-editable="true" @endif>Belum ada data</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($showDetailCases)
            <!-- IV. Rincian Daftar Kasus & Konseling (Hanya Super Admin & Psikologi) -->
            <div>
                <div class="flex items-baseline gap-2.5 font-bold break-after-avoid">
                    <span class="w-7 text-right shrink-0">IV.</span>
                    <span @if ($isEditable) data-editable="true" data-doc-field="sec_cases_title" @endif>Daftar Rincian Kasus &amp; Layanan Konseling</span>
                </div>
                <div class="mt-2">
                    @if ($records->isEmpty())
                        <p class="pl-9 text-[12pt]" @if ($isEditable) data-editable="true" @endif>Tidak ada catatan konseling pada periode dan kategori yang dipilih.</p>
                    @else
                        <table class="w-full table-fixed border-collapse border border-black text-[9.5pt] leading-[1.35]">
                            <thead>
                                <tr class="font-bold bg-slate-100">
                                    <th class="border border-black px-1.5 py-1.5 text-center align-middle w-[5%]">No</th>
                                    <th class="border border-black px-1.5 py-1.5 text-center align-middle w-[16%]">Identitas</th>
                                    <th class="border border-black px-1.5 py-1.5 text-center align-middle w-[17%]">Kategori &amp; Masalah</th>
                                    <th class="border border-black px-1.5 py-1.5 text-center align-middle w-[11%]">Tanggal</th>
                                    <th class="border border-black px-1.5 py-1.5 text-center align-middle w-[20%]">Tindak Lanjut &amp; Rencana</th>
                                    <th class="border border-black px-1.5 py-1.5 text-center align-middle w-[20%]">Kesimpulan &amp; Psikolog</th>
                                    <th class="border border-black px-1.5 py-1.5 text-center align-middle w-[11%]">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($records as $record)
                                    <tr class="break-inside-avoid even:bg-slate-50/70">
                                        <td class="border border-black px-1.5 py-1.5 text-center align-top" @if ($isEditable) data-editable="true" @endif>{{ $loop->iteration }}</td>
                                        <td class="border border-black px-1.5 py-1.5 align-top break-words">
                                            <p class="font-bold" @if ($isEditable) data-editable="true" @endif>{{ $record->student_name }}</p>
                                            <p @if ($isEditable) data-editable="true" @endif>{{ $record->student_class ?: $record->homeroom_teacher }}{{ $record->student_grade ? ' (' . $record->student_grade . ')' : '' }}</p>
                                        </td>
                                        <td class="border border-black px-1.5 py-1.5 align-top break-words">
                                            <p class="font-bold" @if ($isEditable) data-editable="true" @endif>{{ $record->case_category->value }}</p>
                                            <p @if ($isEditable) data-editable="true" @endif>{{ $record->case_title }}</p>
                                        </td>
                                        <td class="border border-black px-1.5 py-1.5 text-center align-top" @if ($isEditable) data-editable="true" @endif>
                                            {{ $record->counseling_date->locale('id')->translatedFormat('d M Y') }}
                                        </td>
                                        <td class="border border-black px-1.5 py-1.5 align-top break-words">
                                            <p @if ($isEditable) data-editable="true" @endif>{{ $record->handling_action }}</p>
                                            @if ($record->follow_up)
                                                <p class="mt-1" @if ($isEditable) data-editable="true" @endif>Rencana: {{ $record->follow_up }}</p>
                                            @endif
                                        </td>
                                        <td class="border border-black px-1.5 py-1.5 align-top break-words">
                                            <p @if ($isEditable) data-editable="true" @endif>{{ $record->counseling_summary }}</p>
                                            <p class="mt-1" @if ($isEditable) data-editable="true" @endif>Psikolog: {{ $record->counselor_name }}</p>
                                            @if ($record->assistant_psychologist_name)
                                                <p @if ($isEditable) data-editable="true" @endif>Asisten: {{ $record->assistant_psychologist_name }}</p>
                                            @endif
                                        </td>
                                        <td class="border border-black px-1.5 py-1.5 text-center align-top break-words" @if ($isEditable) data-editable="true" @endif>{{ $record->status->value }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        @endif

        <!-- Penutup & Tanda Tangan Resmi -->
        <div class="pt-1 break-inside-avoid">
            <div class="flex items-baseline gap-2.5 font-bold">
                <span class="w-7 text-right shrink-0">{{ $showDetailCases ? 'V.' : 'IV.' }}</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_penutup_title" @endif>Penutup</span>
            </div>
            <p class="pl-9 mt-1.5 mb-7 text-justify leading-[1.65]" @if ($isEditable) data-editable="true" data-doc-field="closing_text" @endif>
                Demikian laporan {{ strtolower($activePeriodTypeLabel) }} layanan bimbingan dan konseling ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya.
            </p>

            <table class="w-full border-0 text-[12pt] text-center">
                <tbody>
                    <tr>
                        <td class="w-[38%]"></td>
                        <td class="w-[18%]"></td>
                        <td class="w-[44%] py-0.5 align-middle">
                            Bogor, <span data-period-signature-date @if ($isEditable) data-editable="true" data-doc-field="signature_date" @endif>{{ $activeSignatureDate }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="align-top pt-1">
                            <p @if ($isEditable) data-editable="true" data-doc-field="psychologist_title" @endif>Psikolog STIN</p>
                            <div class="h-16"></div>
                            <p @if ($isEditable) data-editable="true" data-doc-field="psychologist_sign_name" @endif>({{ $resolvedPsychologistName }})</p>
                        </td>
                        <td></td>
                        <td class="align-top pt-1">
                            <p @if ($isEditable) data-editable="true" data-doc-field="head_title" @endif>Kepala Unit Bimbingan Konseling</p>
                            <div class="h-16"></div>
                            <p @if ($isEditable) data-editable="true" data-doc-field="head_sign_name" @endif>({{ $resolvedHeadOfUnitName }})</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
