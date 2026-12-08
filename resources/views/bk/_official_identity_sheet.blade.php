@php
    $birthParts = array_filter([
        trim((string) ($identity->birth_place ?? '')),
        $identity->birth_date?->format('d M Y'),
    ], fn (?string $part): bool => $part !== null && $part !== '');
    $birthDisplay = $birthParts !== [] ? implode(', ', $birthParts) : '-';

    $educations = collect($identity->educations ?? [])
        ->filter(fn (mixed $row): bool => is_array($row))
        ->values();

    if ($educations->isEmpty()) {
        $educations = collect([
            ['level' => 'SD', 'institution' => '-', 'entry_year' => '-', 'graduation_year' => '-'],
            ['level' => 'SMP', 'institution' => '-', 'entry_year' => '-', 'graduation_year' => '-'],
            ['level' => 'SMA', 'institution' => '-', 'entry_year' => '-', 'graduation_year' => '-'],
        ]);
    }

    $familyRows = [
        ['Nama', $identity->father_name, $identity->mother_name],
        ['Usia', $identity->father_age, $identity->mother_age],
        ['Pendidikan', $identity->father_education, $identity->mother_education],
        ['Agama', $identity->father_religion, $identity->mother_religion],
        ['Suku Bangsa', $identity->father_ethnicity, $identity->mother_ethnicity],
        ['Pekerjaan', $identity->father_occupation, $identity->mother_occupation],
        ['Perkawinan ke', $identity->father_marriage_order, $identity->mother_marriage_order],
        ['Alamat', $identity->father_address, $identity->mother_address],
    ];

    $healthHistory = \App\Models\Identity::normalizeHealthHistory($identity->health_history);
    $groupedHealthQuestions = [];
    foreach (\App\Models\Identity::HEALTH_HISTORY_QUESTIONS as $key => $meta) {
        $groupedHealthQuestions[$meta['aspect']][] = [
            'key' => $key,
            'number' => $meta['no'],
            'question' => $meta['question'],
        ];
    }

    $orDash = static function (mixed $value): string {
        $text = trim((string) $value);

        return $text !== '' ? $text : '-';
    };
@endphp

@once
    @include('bk._official_identity_sheet_styles')
@endonce

<div class="identity-official-sheet" aria-label="Formulir Riwayat Hidup Informasi Pribadi Taruna">
    <div class="sheet-title">
        <div>FORM RIWAYAT HIDUP</div>
        <div>INFORMASI PRIBADI TARUNA</div>
    </div>

    {{-- Bagian 1: DATA DIRI --}}
    <table>
        <colgroup>
            <col style="width: 21%;">
            <col style="width: 29%;">
            <col style="width: 16%;">
            <col style="width: 34%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="4" class="section-banner">DATA DIRI</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1. Nama Lengkap</td>
                <td>{{ $orDash($identity->full_name) }}</td>
                <td>7. Alamat</td>
                <td>{{ $orDash($identity->address) }}</td>
            </tr>
            <tr>
                <td>2. Nama Cover</td>
                <td>{{ $orDash($identity->cover_name) }}</td>
                <td>8. Nomor WA</td>
                <td>{{ $orDash($identity->whatsapp_number) }}</td>
            </tr>
            <tr>
                <td>3. Tempat, Tgl. Lahir</td>
                <td>{{ $birthDisplay }}</td>
                <td>9. E-mail</td>
                <td>{{ $orDash($identity->email) }}</td>
            </tr>
            <tr>
                <td>4. Jenis Kelamin</td>
                <td>{{ $orDash($identity->gender) }}</td>
                <td>10. Prodi</td>
                <td>{{ $orDash($identity->prodi) }}</td>
            </tr>
            <tr>
                <td>5. Agama</td>
                <td>{{ $orDash($identity->religion) }}</td>
                <td>11. Tingkat</td>
                <td>{{ $orDash($identity->tingkat) }}</td>
            </tr>
            <tr>
                <td>6. Suku Bangsa</td>
                <td>{{ $orDash($identity->ethnicity) }}</td>
                <td>12. NIT</td>
                <td>{{ $orDash($nit) }}</td>
            </tr>
        </tbody>
    </table>

    <p class="sibling-line">
        Saya adalah anak ke {{ $identity->child_order ?? '-' }} dari {{ $identity->total_siblings ?? '-' }} bersaudara.
    </p>

    {{-- Bagian 2: RIWAYAT PENDIDIKAN --}}
    <table>
        <colgroup>
            <col style="width: 7%;">
            <col style="width: 15%;">
            <col style="width: 48%;">
            <col style="width: 15%;">
            <col style="width: 15%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="5" class="section-banner">RIWAYAT PENDIDIKAN</th>
            </tr>
            <tr>
                <th class="col-header">No.</th>
                <th class="col-header">Jenjang</th>
                <th class="col-header">Nama Lembaga Pendidikan</th>
                <th class="col-header">Tahun Masuk</th>
                <th class="col-header">Tahun Lulus</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($educations as $idx => $edu)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}.</td>
                    <td>{{ $orDash($edu['level'] ?? '') }}</td>
                    <td>{{ $orDash($edu['institution'] ?? '') }}</td>
                    <td style="text-align: center;">{{ $orDash($edu['entry_year'] ?? '') }}</td>
                    <td style="text-align: center;">{{ $orDash($edu['graduation_year'] ?? '') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Bagian 3: IDENTITAS KELUARGA --}}
    <table>
        <colgroup>
            <col style="width: 24%;">
            <col style="width: 38%;">
            <col style="width: 38%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="3" class="section-banner">IDENTITAS KELUARGA</th>
            </tr>
            <tr>
                <th class="col-header">Data Keluarga</th>
                <th class="col-header">Ayah</th>
                <th class="col-header">Ibu</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($familyRows as [$label, $fatherVal, $motherVal])
                <tr>
                    <td>{{ $label }}</td>
                    <td>{{ $orDash($fatherVal) }}</td>
                    <td>{{ $orDash($motherVal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Bagian 4: RIWAYAT KESEHATAN FISIK DAN PSIKOLOGIS --}}
    <table>
        <colgroup>
            <col style="width: 14%;">
            <col style="width: 6%;">
            <col style="width: 36%;">
            <col style="width: 8%;">
            <col style="width: 7%;">
            <col style="width: 29%;">
        </colgroup>
        <thead>
            <tr>
                <th colspan="6" class="section-banner">RIWAYAT KESEHATAN FISIK DAN PSIKOLOGIS</th>
            </tr>
            <tr>
                <th class="col-header">Aspek</th>
                <th class="col-header">No.</th>
                <th class="col-header">Pertanyaan</th>
                <th class="col-header">Tidak</th>
                <th class="col-header">Ya</th>
                <th class="col-header">Keterangan (bila Ya)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($groupedHealthQuestions as $aspect => $questions)
                @foreach ($questions as $qIdx => $q)
                    @php
                        $entry = $healthHistory[$q['key']] ?? ['answer' => null, 'notes' => null];
                        $answer = (string) ($entry['answer'] ?? '');
                        $note = trim((string) ($entry['notes'] ?? ''));
                    @endphp
                    <tr>
                        @if ($qIdx === 0)
                            <td rowspan="{{ count($questions) }}" style="text-align: center; font-weight: 700;">
                                {{ $aspect }}
                            </td>
                        @endif
                        <td style="text-align: center;">{{ $q['number'] }}.</td>
                        <td>{{ $q['question'] }}</td>
                        <td style="text-align: center;">
                            @if ($answer === 'Tidak')
                                <span class="check-mark">&#10003;</span>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            @if ($answer === 'Ya')
                                <span class="check-mark">&#10003;</span>
                            @endif
                        </td>
                        <td>{{ $answer === 'Ya' ? $orDash($note) : $note }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <p class="footer-note">
        Beri tanda centang (&radic;) pada kolom Tidak atau Ya; bila Ya, jelaskan singkat.
    </p>
</div>
