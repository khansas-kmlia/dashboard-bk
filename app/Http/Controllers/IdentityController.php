<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIdentityRequest;
use App\Models\CounselingRecord;
use App\Models\Identity;
use App\Models\ProdiItem;
use App\Services\ExcelExportService;
use App\Services\OfficialDocumentExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;

class IdentityController extends Controller
{
    /**
     * Display the segmented identity registration form and registered directory.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $prodiFilter = $request->string('prodi')->trim()->toString();
        $tingkatFilter = $request->string('tingkat')->trim()->toString();

        $records = Identity::query()
            ->filter([
                'search' => $search,
                'prodi' => $prodiFilter,
                'tingkat' => $tingkatFilter,
            ])
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $recordIds = $records->getCollection()->pluck('id')->all();
        $nitMap = [];
        if ($recordIds !== []) {
            $nitRows = CounselingRecord::query()
                ->whereIn('identity_id', $recordIds)
                ->whereNotNull('student_id_number')
                ->where('student_id_number', '!=', '')
                ->orderBy('id')
                ->get(['identity_id', 'student_id_number']);

            foreach ($nitRows as $nitRow) {
                $nitMap[(int) $nitRow->identity_id] = trim((string) $nitRow->student_id_number);
            }
        }

        return view('bk.identitas', [
            'records' => $records,
            'nitMap' => $nitMap,
            'search' => $search,
            'prodiFilter' => $prodiFilter,
            'tingkatFilter' => $tingkatFilter,
        ]);
    }

    /**
     * Store a newly created identity record.
     */
    public function store(StoreIdentityRequest $request): RedirectResponse
    {
        $data = $this->normalizeNestedLists($request->validated());
        $identity = Identity::create($data);

        return redirect()
            ->route('bk.identitas.show', $identity)
            ->with('success', "Data identitas {$identity->full_name} berhasil disimpan.");
    }

    /**
     * Display a complete printable dossier for an identity.
     */
    public function show(Identity $identity): View
    {
        return view('bk.identitas_show', [
            'identity' => $identity,
            'nit' => $this->resolveNitForPrint($identity),
        ]);
    }

    /**
     * Download the recorded identity sheet as a formatted A4 PDF document.
     */
    public function downloadPdf(Identity $identity, OfficialDocumentExporter $exporter): HttpResponse
    {
        $nit = $this->resolveNitForPrint($identity);
        $content = $exporter->buildIdentityPdf($identity, $nit);
        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', trim((string) ($identity->full_name ?: 'taruna')));
        $cleanSlug = strtolower(trim((string) $slug, '-')) ?: 'taruna';
        $filename = 'riwayat-hidup-' . $cleanSlug . '.pdf';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function resolveNitForPrint(Identity $identity): ?string
    {
        $nit = CounselingRecord::query()
            ->where('identity_id', $identity->id)
            ->latest('id')
            ->value('student_id_number');

        return is_string($nit) && trim($nit) !== '' ? trim($nit) : null;
    }

    /**
     * Show the form for editing an existing identity.
     */
    public function edit(Identity $identity): View
    {
        return view('bk.identitas_edit', [
            'identity' => $identity,
        ]);
    }

    /**
     * Update the specified identity in storage.
     */
    public function update(StoreIdentityRequest $request, Identity $identity): RedirectResponse
    {
        $data = $this->normalizeNestedLists($request->validated());
        $identity->update($data);

        return redirect()
            ->route('bk.identitas.show', $identity)
            ->with('success', "Data identitas {$identity->full_name} berhasil diperbarui.");
    }

    /**
     * Remove the specified identity from storage.
     */
    public function destroy(Identity $identity): RedirectResponse
    {
        $name = $identity->full_name;
        $identity->delete();

        return redirect()
            ->route('bk.identitas')
            ->with('success', "Data identitas {$name} berhasil dihapus.");
    }

    /**
     * Export registered identities as Excel (.xlsx) (Super Admin, Psikologi & Staff).
     */
    public function exportCsv(Request $request, ExcelExportService $excel): HttpResponse
    {
        $records = Identity::query()
            ->filter([
                'search' => $request->string('search')->trim()->toString(),
                'prodi' => $request->string('prodi')->trim()->toString(),
                'tingkat' => $request->string('tingkat')->trim()->toString(),
            ])
            ->orderBy('id')
            ->get();

        $rows = [];
        foreach ($records as $index => $identity) {
            $rows[] = [
                $index + 1,
                $identity->full_name,
                $identity->cover_name ?: '-',
                $identity->birth_place ?: '-',
                $identity->birth_date?->format('Y-m-d') ?: '-',
                $identity->gender,
                $identity->religion ?: '-',
                $identity->ethnicity ?: '-',
                $identity->address ?: '-',
                $identity->whatsapp_number ?: '-',
                $identity->email ?: '-',
                $identity->prodi ?: '-',
                $identity->tingkat ?: '-',
                $identity->father_name ?: '-',
                $identity->father_age,
                $identity->father_education ?: '-',
                $identity->father_religion ?: '-',
                $identity->father_ethnicity ?: '-',
                $identity->father_occupation ?: '-',
                $identity->father_marriage_order,
                $identity->father_children_count,
                $identity->father_address ?: '-',
                $identity->mother_name ?: '-',
                $identity->mother_age,
                $identity->mother_education ?: '-',
                $identity->mother_religion ?: '-',
                $identity->mother_ethnicity ?: '-',
                $identity->mother_occupation ?: '-',
                $identity->mother_marriage_order,
                $identity->mother_children_count,
                $identity->mother_address ?: '-',
                $identity->child_order,
                $identity->total_siblings,
                $this->formatSiblingsSummary($identity->siblings ?? []),
                $this->formatEducationsSummary($identity->educations ?? []),
                $this->formatHealthHistorySummary($identity->health_history ?? []),
            ];
        }

        $filename = 'Data-Identitas-C-AJI-'.now()->format('Y-m-d').'.xlsx';

        return $excel->downloadXlsx($filename, 'Data Identitas', $this->identityExcelHeaders(), $rows);
    }

    /**
     * Download an import-ready Excel (.xlsx) template for Identity data (Super Admin, Psikologi & Staff).
     */
    public function downloadTemplate(ExcelExportService $excel): HttpResponse
    {
        $sampleProdi = ProdiItem::names()[0] ?? 'Agen';
        $exampleRow = [
            'Nama Contoh Taruna',
            'Samaran Contoh',
            'Jakarta',
            '2005-04-12',
            'Laki-laki',
            'Islam',
            'Jawa',
            'Jl. Contoh Alamat No. 10',
            '081234567890',
            'contoh@caji.ac.id',
            $sampleProdi,
            'Muda',
            'Bpk. Contoh Ayah',
            50,
            'D4 / S1',
            'Islam',
            'Jawa',
            'Pegawai Negeri Sipil',
            1,
            2,
            'Jl. Contoh Alamat No. 10',
            'Ibu Contoh Ibu',
            47,
            'D4 / S1',
            'Islam',
            'Sunda',
            'Guru',
            1,
            2,
            'Jl. Contoh Alamat No. 10',
            1,
            2,
            '[]',
            '[]',
            '{}',
        ];

        $headers = array_slice($this->identityExcelHeaders(), 1);

        return $excel->downloadXlsx('Template-Import-Identitas-C-AJI.xlsx', 'Template Identitas', $headers, [$exampleRow]);
    }

    /**
     * Import Identity records from an uploaded Excel (.xlsx) file (Super Admin, Psikologi & Staff).
     */
    public function importCsv(Request $request, ExcelExportService $excel): RedirectResponse
    {
        $request->validate([
            'import_file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ], [
            'import_file.required' => 'Pilih file Excel (.xlsx) data identitas terlebih dahulu.',
            'import_file.mimes' => 'Format file harus berupa Excel (.xlsx).',
            'import_file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $parsed = $excel->readXlsxFile($request->file('import_file'), $this->identityHeaderAliases());
        if ($parsed['error'] !== null) {
            return redirect()->route('bk.identitas')->with('error', $parsed['error']);
        }

        $allowedProdi = ProdiItem::names();
        $created = 0;
        $updated = 0;
        $rowErrors = [];

        foreach ($parsed['rows'] as $row) {
            $result = $this->buildImportedIdentityPayload($row['data'], $excel, $allowedProdi);
            if ($result['error'] !== null) {
                $rowErrors[] = "Baris {$row['line']}: {$result['error']}";
                continue;
            }

            $payload = $result['data'];
            $lookup = ! empty($payload['cover_name'])
                ? ['full_name' => $payload['full_name'], 'cover_name' => $payload['cover_name']]
                : ['full_name' => $payload['full_name']];

            $existingIdentity = Identity::where($lookup)->first();
            if ($existingIdentity) {
                if ($payload['siblings'] === null) {
                    $payload['siblings'] = $existingIdentity->siblings ?? [];
                }
                if ($payload['educations'] === null) {
                    $payload['educations'] = $existingIdentity->educations ?? [];
                }
                if ($payload['health_history'] === null) {
                    $payload['health_history'] = $existingIdentity->health_history ?? Identity::normalizeHealthHistory([]);
                }
                $existingIdentity->update($payload);
                $updated++;
                continue;
            }

            $payload['siblings'] = $payload['siblings'] ?? [];
            $payload['educations'] = $payload['educations'] ?? [];
            $payload['health_history'] = $payload['health_history'] ?? Identity::normalizeHealthHistory([]);
            Identity::create($payload);
            $created++;
        }

        $totalSuccess = $created + $updated;
        if ($totalSuccess === 0) {
            return redirect()
                ->route('bk.identitas')
                ->with('error', 'Tidak ada data identitas yang berhasil diimpor.')
                ->with('import_warnings', array_slice($rowErrors, 0, 10));
        }

        $redirect = redirect()
            ->route('bk.identitas')
            ->with('success', "Impor Identitas selesai: {$created} data baru ditambahkan, {$updated} data diperbarui.");

        if ($rowErrors !== []) {
            $redirect->with('import_warnings', array_slice($rowErrors, 0, 10));
        }

        return $redirect;
    }

    /**
     * Re-index nested JSON arrays so storage preserves sequential lists.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeNestedLists(array $data): array
    {
        $data['siblings'] = array_values($data['siblings'] ?? []);
        $data['educations'] = array_values($data['educations'] ?? []);
        $data['health_history'] = Identity::normalizeHealthHistory($data['health_history'] ?? []);

        return $data;
    }

    /**
     * Ordered human-readable Excel column headers for Identity export.
     *
     * @return list<string>
     */
    private function identityExcelHeaders(): array
    {
        return [
            'No',
            'Nama Lengkap',
            'Nama Cover',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Jenis Kelamin',
            'Agama',
            'Suku',
            'Alamat',
            'No. WhatsApp',
            'Email',
            'Prodi',
            'Tingkat',
            'Nama Ayah',
            'Usia Ayah',
            'Pendidikan Ayah',
            'Agama Ayah',
            'Suku Ayah',
            'Pekerjaan Ayah',
            'Pernikahan Ke (Ayah)',
            'Jumlah Anak (Ayah)',
            'Alamat Ayah',
            'Nama Ibu',
            'Usia Ibu',
            'Pendidikan Ibu',
            'Agama Ibu',
            'Suku Ibu',
            'Pekerjaan Ibu',
            'Pernikahan Ke (Ibu)',
            'Jumlah Anak (Ibu)',
            'Alamat Ibu',
            'Anak Ke',
            'Jumlah Bersaudara',
            'Data Saudara',
            'Riwayat Pendidikan',
            'Riwayat Kesehatan',
        ];
    }

    /**
     * Format siblings list cleanly for Excel readability.
     *
     * @param  array<int, array<string, mixed>>  $siblings
     */
    private function formatSiblingsSummary(array $siblings): string
    {
        if ($siblings === []) {
            return '-';
        }

        $items = [];
        foreach ($siblings as $index => $sibling) {
            $name = trim((string) ($sibling['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $meta = array_filter([
                trim((string) ($sibling['sibling_status'] ?? '')),
                trim((string) ($sibling['gender'] ?? '')),
                isset($sibling['age']) && $sibling['age'] !== '' ? $sibling['age'].' thn' : '',
                trim((string) ($sibling['occupation'] ?? '')),
            ]);
            $items[] = ($index + 1).'. '.$name.($meta !== [] ? ' ('.implode(', ', $meta).')' : '');
        }

        return $items !== [] ? implode("\n", $items) : '-';
    }

    /**
     * Format education history list cleanly for Excel readability.
     *
     * @param  array<int, array<string, mixed>>  $educations
     */
    private function formatEducationsSummary(array $educations): string
    {
        if ($educations === []) {
            return '-';
        }

        $items = [];
        foreach ($educations as $index => $edu) {
            $level = trim((string) ($edu['level'] ?? ''));
            $inst = trim((string) ($edu['institution_name'] ?? ''));
            if ($level === '' && $inst === '') {
                continue;
            }
            $years = ((string) ($edu['entry_year'] ?? '') !== '' || (string) ($edu['graduation_year'] ?? '') !== '')
                ? ' ('.($edu['entry_year'] ?? '?').'-'.($edu['graduation_year'] ?? '?').')'
                : '';
            $items[] = ($index + 1).'. '.trim($level.': '.$inst, ': ').$years;
        }

        return $items !== [] ? implode("\n", $items) : '-';
    }

    /**
     * Format physical & psychological health history cleanly for Excel readability.
     *
     * @param  array<string, mixed>  $healthHistory
     */
    private function formatHealthHistorySummary(array $healthHistory): string
    {
        $normalized = Identity::normalizeHealthHistory($healthHistory);
        $items = [];

        foreach (Identity::HEALTH_HISTORY_QUESTIONS as $key => $meta) {
            $answer = $normalized[$key]['answer'] ?? null;
            if ($answer === null) {
                continue;
            }
            $notes = $normalized[$key]['notes'] ?? null;
            $items[] = "{$meta['no']}. {$meta['question']}: {$answer}".($notes ? " ({$notes})" : '');
        }

        return $items !== [] ? implode("\n", $items) : '-';
    }

    /**
     * Ordered CSV column headers for Identity template/import.
     *
     * @return list<string>
     */
    private function identityCsvHeaders(): array
    {
        return [
            'full_name',
            'cover_name',
            'birth_place',
            'birth_date',
            'gender',
            'religion',
            'ethnicity',
            'address',
            'whatsapp_number',
            'email',
            'prodi',
            'tingkat',
            'father_name',
            'father_age',
            'father_education',
            'father_religion',
            'father_ethnicity',
            'father_occupation',
            'father_marriage_order',
            'father_children_count',
            'father_address',
            'mother_name',
            'mother_age',
            'mother_education',
            'mother_religion',
            'mother_ethnicity',
            'mother_occupation',
            'mother_marriage_order',
            'mother_children_count',
            'mother_address',
            'child_order',
            'total_siblings',
            'siblings_json',
            'educations_json',
            'health_history_json',
        ];
    }

    /**
     * Accepted Excel header aliases (English canonical & Indonesian labels).
     *
     * @return array<string, string>
     */
    private function identityHeaderAliases(): array
    {
        $aliases = [];
        foreach ($this->identityCsvHeaders() as $column) {
            $aliases[$column] = $column;
        }

        return array_merge($aliases, [
            'nama lengkap' => 'full_name',
            'nama cover' => 'cover_name',
            'tempat lahir' => 'birth_place',
            'tanggal lahir' => 'birth_date',
            'jenis kelamin' => 'gender',
            'agama' => 'religion',
            'suku' => 'ethnicity',
            'alamat' => 'address',
            'no whatsapp' => 'whatsapp_number',
            'no. whatsapp' => 'whatsapp_number',
            'whatsapp' => 'whatsapp_number',
            'tingkat' => 'tingkat',
            'prodi' => 'prodi',
            'nama ayah' => 'father_name',
            'usia ayah' => 'father_age',
            'pendidikan ayah' => 'father_education',
            'agama ayah' => 'father_religion',
            'suku ayah' => 'father_ethnicity',
            'pekerjaan ayah' => 'father_occupation',
            'pernikahan ke (ayah)' => 'father_marriage_order',
            'jumlah anak (ayah)' => 'father_children_count',
            'alamat ayah' => 'father_address',
            'nama ibu' => 'mother_name',
            'usia ibu' => 'mother_age',
            'pendidikan ibu' => 'mother_education',
            'agama ibu' => 'mother_religion',
            'suku ibu' => 'mother_ethnicity',
            'pekerjaan ibu' => 'mother_occupation',
            'pernikahan ke (ibu)' => 'mother_marriage_order',
            'jumlah anak (ibu)' => 'mother_children_count',
            'alamat ibu' => 'mother_address',
            'anak ke' => 'child_order',
            'jumlah bersaudara' => 'total_siblings',
            'data saudara' => 'siblings_json',
            'riwayat pendidikan' => 'educations_json',
            'riwayat kesehatan' => 'health_history_json',
        ]);
    }

    /**
     * Validate and normalize one Excel row for Identity import.
     *
     * @param  array<string, string>  $raw
     * @param  list<string>  $allowedProdi
     * @return array{data: array<string, mixed>, error: ?string}
     */
    private function buildImportedIdentityPayload(array $raw, ExcelExportService $excel, array $allowedProdi): array
    {
        $fullName = trim((string) ($raw['full_name'] ?? ''));
        if ($fullName === '') {
            return ['data' => [], 'error' => 'Nama lengkap (full_name) wajib diisi.'];
        }

        $genderRaw = strtolower(trim((string) ($raw['gender'] ?? '')));
        $gender = match ($genderRaw) {
            'l', 'laki-laki', 'laki laki' => 'Laki-laki',
            'p', 'perempuan' => 'Perempuan',
            default => null,
        };
        if ($gender === null) {
            return ['data' => [], 'error' => 'Jenis kelamin (gender) harus Laki-laki atau Perempuan.'];
        }

        $birthDateRaw = trim((string) ($raw['birth_date'] ?? ''));
        $birthDate = $birthDateRaw !== '' && $birthDateRaw !== '-' ? $excel->parseFlexibleDate($birthDateRaw) : null;
        if ($birthDateRaw !== '' && $birthDateRaw !== '-' && $birthDate === null) {
            return ['data' => [], 'error' => "Format tanggal lahir '{$birthDateRaw}' tidak valid (gunakan YYYY-MM-DD)."];
        }

        $prodi = trim((string) ($raw['prodi'] ?? ''));
        if ($prodi !== '' && $prodi !== '-' && ! in_array($prodi, $allowedProdi, true)) {
            return ['data' => [], 'error' => "Prodi '{$prodi}' tidak terdaftar di pilihan Prodi."];
        }

        $tingkat = trim((string) ($raw['tingkat'] ?? ''));
        if ($tingkat !== '' && $tingkat !== '-' && ! in_array($tingkat, Identity::TINGKAT_OPTIONS, true)) {
            return ['data' => [], 'error' => "Tingkat '{$tingkat}' tidak valid."];
        }

        $email = trim((string) ($raw['email'] ?? ''));
        if ($email !== '' && $email !== '-' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['data' => [], 'error' => "Format email '{$email}' tidak valid."];
        }

        $childOrder = $this->nullableInt($raw['child_order'] ?? null);
        $totalSiblings = $this->nullableInt($raw['total_siblings'] ?? null);
        if ($childOrder !== null && $totalSiblings !== null && $childOrder > $totalSiblings) {
            return ['data' => [], 'error' => 'Urutan anak (child_order) tidak boleh melebihi jumlah bersaudara (total_siblings).'];
        }

        $siblings = $this->decodeOptionalJsonList($raw['siblings_json'] ?? null);
        $educations = $this->decodeOptionalJsonList($raw['educations_json'] ?? null);
        $healthHistory = $this->decodeOptionalJsonObject($raw['health_history_json'] ?? null);
        if ($siblings === false || $educations === false || $healthHistory === false) {
            return ['data' => [], 'error' => 'Format JSON pada Data Saudara, Riwayat Pendidikan, atau Riwayat Kesehatan tidak valid.'];
        }

        return [
            'error' => null,
            'data' => [
                'full_name' => $fullName,
                'cover_name' => $this->nullableText($raw['cover_name'] ?? null),
                'birth_place' => $this->nullableText($raw['birth_place'] ?? null),
                'birth_date' => $birthDate,
                'gender' => $gender,
                'religion' => $this->validatedOptionalOption($raw['religion'] ?? null, Identity::RELIGION_OPTIONS),
                'ethnicity' => $this->nullableText($raw['ethnicity'] ?? null),
                'address' => $this->nullableText($raw['address'] ?? null),
                'whatsapp_number' => $this->nullableText($raw['whatsapp_number'] ?? null),
                'email' => $email !== '' && $email !== '-' ? $email : null,
                'prodi' => $prodi !== '' && $prodi !== '-' ? $prodi : null,
                'tingkat' => $tingkat !== '' && $tingkat !== '-' ? $tingkat : null,
                'father_name' => $this->nullableText($raw['father_name'] ?? null),
                'father_age' => $this->nullableInt($raw['father_age'] ?? null),
                'father_education' => $this->validatedOptionalOption($raw['father_education'] ?? null, Identity::EDUCATION_LEVEL_OPTIONS),
                'father_religion' => $this->validatedOptionalOption($raw['father_religion'] ?? null, Identity::RELIGION_OPTIONS),
                'father_ethnicity' => $this->nullableText($raw['father_ethnicity'] ?? null),
                'father_occupation' => $this->nullableText($raw['father_occupation'] ?? null),
                'father_marriage_order' => $this->nullableInt($raw['father_marriage_order'] ?? null),
                'father_children_count' => $this->nullableInt($raw['father_children_count'] ?? null),
                'father_address' => $this->nullableText($raw['father_address'] ?? null),
                'mother_name' => $this->nullableText($raw['mother_name'] ?? null),
                'mother_age' => $this->nullableInt($raw['mother_age'] ?? null),
                'mother_education' => $this->validatedOptionalOption($raw['mother_education'] ?? null, Identity::EDUCATION_LEVEL_OPTIONS),
                'mother_religion' => $this->validatedOptionalOption($raw['mother_religion'] ?? null, Identity::RELIGION_OPTIONS),
                'mother_ethnicity' => $this->nullableText($raw['mother_ethnicity'] ?? null),
                'mother_occupation' => $this->nullableText($raw['mother_occupation'] ?? null),
                'mother_marriage_order' => $this->nullableInt($raw['mother_marriage_order'] ?? null),
                'mother_children_count' => $this->nullableInt($raw['mother_children_count'] ?? null),
                'mother_address' => $this->nullableText($raw['mother_address'] ?? null),
                'child_order' => $childOrder,
                'total_siblings' => $totalSiblings,
                'siblings' => $siblings,
                'educations' => $educations,
                'health_history' => is_array($healthHistory) ? Identity::normalizeHealthHistory($healthHistory) : null,
            ],
        ];
    }

    private function nullableText(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        return ($trimmed === '' || $trimmed === '-') ? null : $trimmed;
    }

    private function nullableInt(?string $value): ?int
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '' || $trimmed === '-' || ! is_numeric($trimmed)) {
            return null;
        }

        return max(0, (int) $trimmed);
    }

    /**
     * @param  list<string>  $allowed
     */
    private function validatedOptionalOption(?string $value, array $allowed): ?string
    {
        $cleaned = $this->nullableText($value);
        if ($cleaned === null) {
            return null;
        }

        return in_array($cleaned, $allowed, true) ? $cleaned : null;
    }

    /**
     * Decode JSON list when cell contains a JSON array, preserve null when formatted summary text is supplied, or false when malformed JSON.
     *
     * @return list<array<string, mixed>>|null|false
     */
    private function decodeOptionalJsonList(?string $value): array|null|false
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        if (! str_starts_with($trimmed, '[')) {
            return null;
        }

        $decoded = json_decode($trimmed, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return false;
        }

        return array_values(array_filter($decoded, 'is_array'));
    }

    /**
     * Decode JSON object for health history when supplied, preserve null on formatted summary text, or false when malformed JSON.
     *
     * @return array<string, mixed>|null|false
     */
    private function decodeOptionalJsonObject(?string $value): array|null|false
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        if (! str_starts_with($trimmed, '{')) {
            return null;
        }

        $decoded = json_decode($trimmed, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return false;
        }

        return $decoded;
    }
}

