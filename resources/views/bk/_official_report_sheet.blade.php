@php
    $realName = $record->identity->full_name ?? $record->student_name;
    $coverName = $record->identity->cover_name ?? $record->student_id_number;
    $genderLabel = $record->identity->gender ?? ($record->gender === 'P' ? 'Perempuan' : 'Laki-laki');
    $prodiBase = $record->student_class ?: ($record->homeroom_teacher === 'Pegawai' ? 'Pegawai' : '-');
    $prodiLabel = $record->student_grade ? "{$prodiBase} ({$record->student_grade})" : $prodiBase;

    $activeLetterNumber = $activeLog?->letter_number ?? ($nextPrintPreview['letter_number'] ?? \App\Models\ReportPrintLog::formatLetterNumber(1, \Illuminate\Support\Carbon::now()));
    $activeSignatureDate = $signatureDate ?? \Illuminate\Support\Carbon::now()->locale('id')->translatedFormat('d F Y');
    $resolvedHeadOfUnitName = ($headOfUnitName ?? null) ?: (\App\Models\User::query()->where('role', \App\Enums\UserRole::Atasan->value)->orderBy('id')->value('name') ?: '_______________');
    $isEditable = (bool) ($editablePreview ?? false);
@endphp

<div @if ($isEditable) id="official-print-sheet-root" @endif class="bg-white text-black leading-[1.6] text-[12pt]" style="font-family: 'Times New Roman', Times, serif;">
    <!-- Kop Surat Resmi (Sesuai Template STIN) -->
    @include('bk._official_kop', [
        'letterNumber' => $activeLetterNumber,
        'letterNumberAttribute' => 'data-print-letter-number',
    ])

    <!-- Hari / Tanggal -->
    <div class="mt-5 mb-4">
        <table class="text-[12pt]">
            <tr>
                <td class="w-40 font-bold align-top py-0.5">Hari / Tanggal</td>
                <td class="w-4 font-bold align-top py-0.5">:</td>
                <td class="align-top py-0.5" @if ($isEditable) data-editable="true" data-doc-field="counseling_date_text" @endif>{{ $record->counseling_date->locale('id')->translatedFormat('l, d F Y') }}</td>
            </tr>
        </table>
    </div>

    <!-- Daftar Sub Bab Angka Romawi (A4 Rapi, Judul Bold, Tanpa Kotak) -->
    <div class="space-y-4 text-[12pt]">
        <!-- I. Identitas (Vertikal Kebawah) -->
        <div>
            <div class="flex items-baseline gap-2.5 font-bold">
                <span class="w-7 text-right shrink-0">I.</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_identitas_title" @endif>Identitas</span>
            </div>
            <div class="pl-9 mt-1.5">
                <table class="w-full border-collapse border-0 text-[12pt]">
                    <tbody>
                        <tr>
                            <td class="border-0 w-40 py-0.5 align-top">Nama Asli</td>
                            <td class="border-0 w-4 py-0.5 align-top">:</td>
                            <td class="border-0 py-0.5" @if ($isEditable) data-editable="true" data-doc-field="real_name" @endif>{{ $realName }}</td>
                        </tr>
                        <tr>
                            <td class="border-0 w-40 py-0.5 align-top">Nama Cover</td>
                            <td class="border-0 w-4 py-0.5 align-top">:</td>
                            <td class="border-0 py-0.5" @if ($isEditable) data-editable="true" data-doc-field="cover_name" @endif>{{ $coverName }}</td>
                        </tr>
                        <tr>
                            <td class="border-0 w-40 py-0.5 align-top">Jenis Kelamin</td>
                            <td class="border-0 w-4 py-0.5 align-top">:</td>
                            <td class="border-0 py-0.5" @if ($isEditable) data-editable="true" data-doc-field="gender_label" @endif>{{ $genderLabel }}</td>
                        </tr>
                        <tr>
                            <td class="border-0 w-40 py-0.5 align-top">Prodi</td>
                            <td class="border-0 w-4 py-0.5 align-top">:</td>
                            <td class="border-0 py-0.5" @if ($isEditable) data-editable="true" data-doc-field="prodi_label" @endif>{{ $prodiLabel }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- II. Konselor -->
        <div>
            <div class="flex items-baseline gap-2.5 font-bold">
                <span class="w-7 text-right shrink-0">II.</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_konselor_title" @endif>Konselor</span>
            </div>
            <div class="pl-9 mt-1.5">
                <table class="w-full border-collapse border-0 text-[12pt]">
                    <tbody>
                        <tr>
                            <td class="w-40 py-0.5 align-top">Psikolog</td>
                            <td class="w-4 py-0.5 align-top">:</td>
                            <td class="py-0.5" @if ($isEditable) data-editable="true" data-doc-field="counselor_name" @endif>{{ $record->counselor_name }}</td>
                        </tr>
                        <tr>
                            <td class="w-40 py-0.5 align-top">Asisten Psikolog</td>
                            <td class="w-4 py-0.5 align-top">:</td>
                            <td class="py-0.5" @if ($isEditable) data-editable="true" data-doc-field="assistant_name" @endif>{{ $record->assistant_psychologist_name ?: '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- III. Hasil Konseling (Tanpa Kotak) -->
        <div>
            <div class="flex items-baseline gap-2.5 font-bold">
                <span class="w-7 text-right shrink-0">III.</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_hasil_title" @endif>Hasil Konseling</span>
            </div>
            <p class="pl-9 mt-1.5 whitespace-pre-line text-justify leading-[1.65]" @if ($isEditable) data-editable="true" data-doc-field="counseling_result" @endif>{{ $record->counseling_result ?: $record->problem_description }}</p>
        </div>

        <!-- IV. Kesimpulan (Tanpa Kotak) -->
        <div>
            <div class="flex items-baseline gap-2.5 font-bold">
                <span class="w-7 text-right shrink-0">IV.</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_kesimpulan_title" @endif>Kesimpulan</span>
            </div>
            <p class="pl-9 mt-1.5 whitespace-pre-line text-justify leading-[1.65]" @if ($isEditable) data-editable="true" data-doc-field="counseling_summary" @endif>{{ $record->counseling_summary }}</p>
        </div>

        <!-- V. Tindak Lanjut / Rencana (Tanpa Kotak) -->
        <div>
            <div class="flex items-baseline gap-2.5 font-bold">
                <span class="w-7 text-right shrink-0">V.</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_rencana_title" @endif>Tindak Lanjut / Rencana</span>
            </div>
            <div class="pl-9 mt-1.5 space-y-2 text-justify leading-[1.65]">
                <p class="whitespace-pre-line" @if ($isEditable) data-editable="true" data-doc-field="handling_action" @endif>{{ $record->handling_action }}</p>
                @if ($record->follow_up)
                    <p class="whitespace-pre-line" @if ($isEditable) data-editable="true" data-doc-field="follow_up" @endif>{{ $record->follow_up }}</p>
                @endif
            </div>
        </div>

        <!-- VI. Dokumentasi -->
        <div>
            <div class="flex items-baseline gap-2.5 font-bold">
                <span class="w-7 text-right shrink-0">VI.</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_dokumentasi_title" @endif>Dokumentasi</span>
            </div>
            <div class="pl-9 mt-2">
                @if (! empty($record->documentation_photos))
                    <div class="grid grid-cols-2 gap-4">
                        @foreach ($record->documentation_photos as $photoPath)
                            <div class="text-center break-inside-avoid">
                                <img src="{{ asset('storage/' . $photoPath) }}"
                                     alt="Dokumentasi #{{ $loop->iteration }}"
                                     class="w-full max-h-48 object-contain mx-auto">
                            </div>
                        @endforeach
                    </div>
                @else
                    <p @if ($isEditable) data-editable="true" data-doc-field="documentation_empty" @endif>-</p>
                @endif
            </div>
        </div>

        <!-- VII. Penutup & Tanda Tangan -->
        <div class="pt-1 break-inside-avoid">
            <div class="flex items-baseline gap-2.5 font-bold">
                <span class="w-7 text-right shrink-0">VII.</span>
                <span @if ($isEditable) data-editable="true" data-doc-field="sec_penutup_title" @endif>Penutup</span>
            </div>
            <p class="pl-9 mt-1.5 mb-7 text-justify leading-[1.65]" @if ($isEditable) data-editable="true" data-doc-field="closing_text" @endif>Demikian laporan bimbingan konseling ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>

            <table class="w-full border-0 text-[12pt] text-center">
                <tbody>
                    <tr>
                        <td class="w-[38%]"></td>
                        <td class="w-[18%]"></td>
                        <td class="w-[44%] py-0.5 align-middle">
                            Bogor, <span data-print-signature-date @if ($isEditable) data-editable="true" data-doc-field="signature_date" @endif>{{ $activeSignatureDate }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="align-top pt-1">
                            <p @if ($isEditable) data-editable="true" data-doc-field="psychologist_title" @endif>Psikolog STIN</p>
                            <div class="h-16"></div>
                            <p @if ($isEditable) data-editable="true" data-doc-field="psychologist_sign_name" @endif>({{ $record->counselor_name }})</p>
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
