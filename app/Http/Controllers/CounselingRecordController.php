<?php

namespace App\Http\Controllers;

use App\Enums\CaseSeverity;
use App\Enums\CaseStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreCounselingRecordRequest;
use App\Models\CaseCategoryItem;
use App\Models\CaseStatusItem;
use App\Models\CounselingRecord;
use App\Models\Identity;
use App\Models\ProdiItem;
use App\Models\PsychologistItem;
use App\Models\ReportPrintLog;
use App\Models\User;
use App\Services\OfficialDocumentExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CounselingRecordController extends Controller
{
    /**
     * Display the executive BK Dashboard overview.
     * Non-Psikologi accounts only receive general non-medical operational statistics.
     */
    public function dashboard(Request $request): View
    {
        $now = Carbon::now();
        $activeMonth = $now->format('Y-m');
        $activeMonthLabel = $now->locale('id')->translatedFormat('F Y');
        $canViewMedical = $request->user()?->canAccessRekap() ?? false;

        $generalStats = [
            'identities_total' => Identity::count(),
            'prodi_total' => ProdiItem::count(),
            'psychologists_total' => PsychologistItem::allResolved()->count(),
            'users_total' => User::count(),
            'prodi_breakdown' => Identity::query()
                ->selectRaw("COALESCE(NULLIF(prodi, ''), 'Pegawai') as prodi_label, count(*) as total")
                ->groupBy('prodi_label')
                ->orderByDesc('total')
                ->pluck('total', 'prodi_label')
                ->all(),
            'gender_breakdown' => Identity::query()
                ->selectRaw('gender, count(*) as total')
                ->groupBy('gender')
                ->pluck('total', 'gender')
                ->all(),
        ];

        if (! $canViewMedical) {
            return view('bk.dashboard', [
                'canViewMedical' => false,
                'generalStats' => $generalStats,
                'stats' => [],
                'categorySummary' => [],
                'recentRecords' => collect(),
                'priorityRecords' => collect(),
                'activeMonth' => $activeMonth,
                'activeMonthLabel' => $activeMonthLabel,
            ]);
        }

        $allCategories = CaseCategoryItem::allResolved();

        $monthlyQuery = CounselingRecord::query()
            ->whereYear('counseling_date', (int) $now->year)
            ->whereMonth('counseling_date', (int) $now->month);

        $monthlyTotal = (clone $monthlyQuery)->count();

        $prevMonthDate = (clone $now)->subMonth();
        $prevMonthTotal = CounselingRecord::query()
            ->whereYear('counseling_date', (int) $prevMonthDate->year)
            ->whereMonth('counseling_date', (int) $prevMonthDate->month)
            ->count();

        $monthlyByCategory = (clone $monthlyQuery)
            ->selectRaw('case_category, count(*) as total')
            ->groupBy('case_category')
            ->pluck('total', 'case_category')
            ->all();

        $categorySummary = [];
        foreach ($allCategories as $category) {
            $count = (int) ($monthlyByCategory[$category->value] ?? 0);
            $categorySummary[] = [
                'enum' => $category,
                'label' => $category->value,
                'count' => $count,
                'percentage' => $monthlyTotal > 0 ? round(($count / $monthlyTotal) * 100, 1) : 0.0,
            ];
        }

        usort($categorySummary, fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        $stats = [
            'total_all' => CounselingRecord::count(),
            'monthly_total' => $monthlyTotal,
            'prev_month_total' => $prevMonthTotal,
            'monthly_diff' => $monthlyTotal - $prevMonthTotal,
            'monthly_monitoring' => (clone $monthlyQuery)->where('status', CaseStatus::Monitoring->value)->count(),
            'monthly_resolved' => (clone $monthlyQuery)->where('status', CaseStatus::Resolved->value)->count(),
            'monthly_other' => (clone $monthlyQuery)->whereNotIn('status', [CaseStatus::Monitoring->value, CaseStatus::Resolved->value])->count(),
            'active_open_all' => CounselingRecord::where('status', '!=', CaseStatus::Resolved->value)->count(),
            'distinct_categories_this_month' => count(array_filter($categorySummary, fn (array $item): bool => $item['count'] > 0)),
            'total_categories' => $allCategories->count(),
        ];

        $recentRecords = CounselingRecord::query()
            ->orderByDesc('counseling_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $priorityRecords = CounselingRecord::query()
            ->where('status', '!=', CaseStatus::Resolved->value)
            ->orderByRaw("CASE WHEN severity = 'Berat' THEN 1 WHEN severity = 'Sedang' THEN 2 ELSE 3 END")
            ->orderByDesc('counseling_date')
            ->limit(4)
            ->get();

        return view('bk.dashboard', [
            'canViewMedical' => true,
            'generalStats' => $generalStats,
            'stats' => $stats,
            'categorySummary' => $categorySummary,
            'recentRecords' => $recentRecords,
            'priorityRecords' => $priorityRecords,
            'activeMonth' => $activeMonth,
            'activeMonthLabel' => $activeMonthLabel,
        ]);
    }

    /**
     * Display the dedicated Rekap Data Kasus & Pencarian page (Psikologi only).
     */
    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'category' => $request->string('category')->trim()->toString(),
            'date' => $request->string('date')->trim()->toString(),
            'month' => $request->string('month')->trim()->toString(),
            'status' => $request->string('status')->trim()->toString(),
            'severity' => $request->string('severity')->trim()->toString(),
            'class' => $request->string('class')->trim()->toString(),
            'grade' => $request->string('grade')->trim()->toString(),
        ];

        $filteredQuery = CounselingRecord::query()->filter($filters);

        $filterSummary = [
            'total_found' => (clone $filteredQuery)->count(),
            'monitoring_count' => (clone $filteredQuery)->where('status', CaseStatus::Monitoring->value)->count(),
            'resolved_count' => (clone $filteredQuery)->where('status', CaseStatus::Resolved->value)->count(),
        ];

        $records = $filteredQuery
            ->orderByDesc('counseling_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('bk.index', [
            'records' => $records,
            'filters' => $filters,
            'filterSummary' => $filterSummary,
            'categories' => CaseCategoryItem::allResolved(),
            'statuses' => CaseStatusItem::allResolved(),
            'severities' => CaseSeverity::cases(),
            'availableClasses' => ProdiItem::names(),
            'availableGrades' => ['Mula/Pratama', 'Muda', 'Madya', 'Utama'],
        ]);
    }

    /**
     * Show the form for creating a new counseling record (Super Admin & Psikologi).
     */
    public function create(): View
    {
        return view('bk.create', [
            'identities' => Identity::query()->orderBy('full_name')->get(),
            'categories' => CaseCategoryItem::allResolved(),
            'statuses' => CaseStatusItem::allResolved(),
            'severities' => CaseSeverity::cases(),
            'psychologists' => PsychologistItem::psychologistNames(),
            'assistantPsychologists' => PsychologistItem::assistantNames(),
        ]);
    }

    /**
     * Store a newly created counseling record in storage (Super Admin & Psikologi).
     */
    public function store(StoreCounselingRecordRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['remove_photos']);
        $data['incident_date'] = $data['counseling_date'];
        $data['documentation_photos'] = $this->syncUploadedPhotos($request);

        $record = CounselingRecord::create($data);

        if ($request->user()?->canAccessRekap()) {
            return redirect()
                ->route('bk.show', $record)
                ->with('success', "Data kasus & konseling untuk {$record->student_name} ({$record->case_code}) berhasil disimpan.");
        }

        return redirect()
            ->route('bk.create')
            ->with('success', "Pencatatan kasus & konseling berhasil disimpan ({$record->case_code}). Demi kerahasiaan rekam medis, rincian maupun ikhtisar kasus tidak ditampilkan kembali pada akun Staff Administrasi.");
    }

    /**
     * Display the specified counseling record (Super Admin & Psikologi).
     */
    public function show(Request $request, CounselingRecord $counselingRecord): View
    {
        $counselingRecord->load(['identity', 'printLogs']);

        $studentHistory = CounselingRecord::query()
            ->where(function ($query) use ($counselingRecord): void {
                $query->where('student_id_number', $counselingRecord->student_id_number)
                    ->orWhere('student_name', $counselingRecord->student_name);
            })
            ->where('id', '!=', $counselingRecord->id)
            ->orderByDesc('counseling_date')
            ->get();

        $now = $this->resolveRealtimeMoment($request);
        $nextPrintPreview = ReportPrintLog::previewNextNumber($now);
        $latestPrintLog = $counselingRecord->printLogs->first();
        $signatureDate = $now->copy()->locale('id')->translatedFormat('d F Y');

        return view('bk.show', [
            'record' => $counselingRecord,
            'studentHistory' => $studentHistory,
            'nextPrintPreview' => $nextPrintPreview,
            'latestPrintLog' => $latestPrintLog,
            'signatureDate' => $signatureDate,
            'headOfUnitName' => $this->resolveHeadOfUnitName(),
        ]);
    }

    /**
     * Display the printable official STIN BK report letter for a counseling record.
     */
    public function printReport(Request $request, CounselingRecord $counselingRecord): View
    {
        $counselingRecord->load(['identity', 'printLogs']);

        $activeLog = $request->filled('log')
            ? ReportPrintLog::query()
                ->where('counseling_record_id', $counselingRecord->id)
                ->find($request->integer('log'))
            : null;

        $now = $this->resolveRealtimeMoment($request);
        $nextPrintPreview = ReportPrintLog::previewNextNumber($now);
        $signatureDate = ($activeLog?->printed_at ?? $now)->copy()->locale('id')->translatedFormat('d F Y');

        return view('bk.print', [
            'record' => $counselingRecord,
            'activeLog' => $activeLog,
            'nextPrintPreview' => $nextPrintPreview,
            'signatureDate' => $signatureDate,
            'headOfUnitName' => $this->resolveHeadOfUnitName(),
            'autoPrint' => $request->boolean('auto'),
        ]);
    }

    /**
     * Resolve the print moment using real-time client local calendar values when supplied,
     * falling back to the server's Carbon::now().
     */
    private function resolveRealtimeMoment(Request $request): Carbon
    {
        $now = Carbon::now();

        $clientYear = $request->integer('client_year');
        $clientMonth = $request->integer('client_month');

        if ($clientYear >= 2000 && $clientYear <= 2100 && $clientMonth >= 1 && $clientMonth <= 12) {
            $maxDay = Carbon::createFromDate($clientYear, $clientMonth, 1)->daysInMonth;
            $clientDay = $request->integer('client_day', $now->day);
            $safeDay = max(1, min($maxDay, $clientDay));

            return Carbon::create(
                $clientYear,
                $clientMonth,
                $safeDay,
                $now->hour,
                $now->minute,
                $now->second,
                config('app.timezone')
            );
        }

        return $now;
    }

    /**
     * Resolve the Head of Unit (Atasan role) full name for the signature block.
     */
    private function resolveHeadOfUnitName(): ?string
    {
        return User::query()
            ->where('role', UserRole::Atasan->value)
            ->orderBy('id')
            ->value('name');
    }

    /**
     * Record a print event with a sequential monthly letter number and return details.
     */
    public function storePrintLog(Request $request, CounselingRecord $counselingRecord): RedirectResponse|JsonResponse
    {
        $moment = $this->resolveRealtimeMoment($request);
        $log = ReportPrintLog::recordPrint($counselingRecord, $request->user(), $moment);
        $signatureDate = $log->printed_at->copy()->locale('id')->translatedFormat('d F Y');

        if ($request->expectsJson()) {
            return response()->json([
                'log_id' => $log->id,
                'letter_number' => $log->letter_number,
                'monthly_sequence' => $log->monthly_sequence,
                'print_month' => $log->print_month,
                'print_year' => $log->print_year,
                'month_roman' => ReportPrintLog::monthToRoman($log->print_month),
                'signature_date' => $signatureDate,
                'printed_at_display' => $log->printed_at->copy()->locale('id')->translatedFormat('d F Y H:i'),
            ]);
        }

        return redirect()->route('bk.print', [
            'counselingRecord' => $counselingRecord,
            'log' => $log->id,
            'auto' => 1,
        ]);
    }

    /**
     * Download the official STIN BK case letter as Word (.docx) or PDF (.pdf).
     */
    public function downloadCaseReport(
        Request $request,
        CounselingRecord $counselingRecord,
        OfficialDocumentExporter $exporter
    ): HttpResponse {
        $counselingRecord->load(['identity', 'printLogs']);

        $activeLog = $request->filled('log')
            ? ReportPrintLog::query()
                ->where('counseling_record_id', $counselingRecord->id)
                ->find($request->integer('log'))
            : null;

        if (! $activeLog) {
            $moment = $this->resolveRealtimeMoment($request);
            $activeLog = ReportPrintLog::recordPrint($counselingRecord, $request->user(), $moment);
        }

        $signatureDate = $activeLog->printed_at->copy()->locale('id')->translatedFormat('d F Y');
        $overrides = $this->extractDocumentOverrides($request);

        $doc = $exporter->buildCaseDocument(
            $counselingRecord,
            $activeLog->letter_number,
            $signatureDate,
            $this->resolveHeadOfUnitName() ?: '_______________',
            $overrides
        );

        $format = strtolower($request->string('format', 'pdf')->trim()->toString());
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $counselingRecord->case_code) ?: 'kasus';

        return $this->makeDocumentDownloadResponse($exporter, $doc, $format, "Surat-BK-{$safeCode}");
    }

    /**
     * Show the form for editing the specified counseling record (Super Admin & Psikologi).
     */
    public function edit(CounselingRecord $counselingRecord): View
    {
        return view('bk.edit', [
            'record' => $counselingRecord,
            'identities' => Identity::query()->orderBy('full_name')->get(),
            'categories' => CaseCategoryItem::allResolved(),
            'statuses' => CaseStatusItem::allResolved(),
            'severities' => CaseSeverity::cases(),
            'psychologists' => PsychologistItem::psychologistNames(),
            'assistantPsychologists' => PsychologistItem::assistantNames(),
        ]);
    }

    /**
     * Update the specified counseling record in storage (Super Admin & Psikologi).
     */
    public function update(StoreCounselingRecordRequest $request, CounselingRecord $counselingRecord): RedirectResponse
    {
        $data = $request->validated();
        unset($data['remove_photos']);
        $data['incident_date'] = $data['counseling_date'];
        $data['documentation_photos'] = $this->syncUploadedPhotos(
            $request,
            $counselingRecord->documentation_photos ?? []
        );

        $counselingRecord->update($data);

        return redirect()
            ->route('bk.show', $counselingRecord)
            ->with('success', "Data kasus & konseling {$counselingRecord->student_name} berhasil diperbarui.");
    }

    /**
     * Remove the specified counseling record from storage (Super Admin & Psikologi).
     */
    public function destroy(CounselingRecord $counselingRecord): RedirectResponse
    {
        $studentName = $counselingRecord->student_name;
        $caseCode = $counselingRecord->case_code;

        foreach ($counselingRecord->documentation_photos ?? [] as $photoPath) {
            Storage::disk('public')->delete($photoPath);
        }

        $counselingRecord->delete();

        return redirect()
            ->route('bk.index')
            ->with('success', "Data kasus {$caseCode} ({$studentName}) berhasil dihapus.");
    }

    /**
     * Store newly uploaded documentation photos and remove any deleted ones.
     *
     * @param  list<string>  $existingPaths
     * @return list<string>
     */
    private function syncUploadedPhotos(Request $request, array $existingPaths = []): array
    {
        $removePaths = $request->input('remove_photos', []);
        if (! is_array($removePaths)) {
            $removePaths = [];
        }

        $kept = [];
        foreach ($existingPaths as $path) {
            if (in_array($path, $removePaths, true)) {
                Storage::disk('public')->delete($path);
            } else {
                $kept[] = $path;
            }
        }

        if ($request->hasFile('documentation_photos')) {
            foreach ($request->file('documentation_photos') as $file) {
                if ($file && $file->isValid()) {
                    $kept[] = $file->store('counseling-photos', 'public');
                }
            }
        }

        return array_values($kept);
    }

    /**
     * Build shared period & category-filtered report view data across web & official print views.
     *
     * @return array<string, mixed>
     */
    private function buildPeriodReportData(Request $request): array
    {
        $period = $this->resolveReportPeriod($request);
        $canViewCaseDetails = $request->user()?->canAccessRekap() ?? false;
        $dateField = 'counseling_date';

        $selectedCategory = $request->string('category')->trim()->toString();
        $allCategories = CaseCategoryItem::allResolved();

        $allPeriodRecords = CounselingRecord::query()
            ->whereDate($dateField, '>=', $period['start_date']->toDateString())
            ->whereDate($dateField, '<=', $period['end_date']->toDateString())
            ->orderBy($dateField)
            ->orderBy('student_name')
            ->get();

        $scopedRecords = $selectedCategory !== ''
            ? $allPeriodRecords->filter(fn (CounselingRecord $r): bool => $r->case_category->value === $selectedCategory)->values()
            : $allPeriodRecords;

        $filteredRecords = $canViewCaseDetails ? $scopedRecords : collect();

        $prevPeriodQuery = CounselingRecord::query()
            ->whereDate($dateField, '>=', $period['prev_start_date']->toDateString())
            ->whereDate($dateField, '<=', $period['prev_end_date']->toDateString());

        if ($selectedCategory !== '') {
            $prevPeriodQuery->where('case_category', $selectedCategory);
        }

        $prevPeriodTotal = $prevPeriodQuery->count();

        $totalCases = $scopedRecords->count();
        $diffFromPrev = $totalCases - $prevPeriodTotal;

        $categoriesForBreakdown = $selectedCategory !== ''
            ? $allCategories->filter(fn (CaseCategoryItem $c): bool => $c->value === $selectedCategory)->values()
            : $allCategories;

        $varietyBreakdown = [];
        foreach ($categoriesForBreakdown as $category) {
            $categoryRecords = $scopedRecords->filter(
                fn (CounselingRecord $record): bool => $record->case_category->value === $category->value
            );
            $count = $categoryRecords->count();
            $resolvedCount = $categoryRecords->filter(
                fn (CounselingRecord $record): bool => $record->status->value === CaseStatus::Resolved->value
            )->count();
            $monitoringCount = $categoryRecords->filter(
                fn (CounselingRecord $record): bool => $record->status->value === CaseStatus::Monitoring->value
            )->count();
            $otherCount = $categoryRecords->filter(
                fn (CounselingRecord $record): bool => ! in_array($record->status->value, [CaseStatus::Monitoring->value, CaseStatus::Resolved->value], true)
            )->count();

            $varietyBreakdown[] = [
                'enum' => $category,
                'category' => $category->value,
                'count' => $count,
                'percentage' => $totalCases > 0 ? round(($count / $totalCases) * 100, 1) : 0.0,
                'resolved' => $resolvedCount,
                'monitoring' => $monitoringCount,
                'other' => $otherCount,
                'sample_titles' => $canViewCaseDetails ? $categoryRecords->pluck('case_title')->take(3)->values()->all() : [],
            ];
        }

        usort($varietyBreakdown, fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        $activeCategoriesCount = count(array_filter($varietyBreakdown, fn (array $item): bool => $item['count'] > 0));
        $dominantCategory = $totalCases > 0 && ! empty($varietyBreakdown) && $varietyBreakdown[0]['count'] > 0
            ? $varietyBreakdown[0]
            : null;

        $classBreakdown = $scopedRecords
            ->groupBy(fn (CounselingRecord $record): string => $record->student_class ?: ($record->homeroom_teacher === 'Pegawai' ? 'Pegawai' : 'Lainnya'))
            ->map(fn ($items, string $className): array => [
                'class' => $className,
                'count' => $items->count(),
                'percentage' => $totalCases > 0 ? round(($items->count() / $totalCases) * 100, 1) : 0.0,
            ])
            ->sortByDesc('count')
            ->values()
            ->all();

        $severityBreakdown = [];
        foreach (CaseSeverity::cases() as $severity) {
            $count = $scopedRecords->filter(fn (CounselingRecord $r): bool => $r->severity === $severity)->count();
            $severityBreakdown[] = [
                'enum' => $severity,
                'label' => $severity->value,
                'count' => $count,
                'percentage' => $totalCases > 0 ? round(($count / $totalCases) * 100, 1) : 0.0,
            ];
        }

        $reportSummary = [
            'total_cases' => $totalCases,
            'prev_month_total' => $prevPeriodTotal,
            'diff_from_prev' => $diffFromPrev,
            'unique_students' => $canViewCaseDetails ? $scopedRecords->pluck('student_id_number')->unique()->count() : 0,
            'active_categories_count' => $activeCategoriesCount,
            'total_categories_available' => $allCategories->count(),
            'resolved_count' => $scopedRecords->filter(fn (CounselingRecord $r): bool => $r->status->value === CaseStatus::Resolved->value)->count(),
            'monitoring_count' => $scopedRecords->filter(fn (CounselingRecord $r): bool => $r->status->value === CaseStatus::Monitoring->value)->count(),
            'other_count' => $scopedRecords->filter(fn (CounselingRecord $r): bool => ! in_array($r->status->value, [CaseStatus::Monitoring->value, CaseStatus::Resolved->value], true))->count(),
            'dominant_category' => $dominantCategory,
        ];

        $now = $this->resolveRealtimeMoment($request);
        $currentYear = $now->year;
        $availableYears = range($currentYear + 1, max(2022, $currentYear - 5));

        return [
            'canViewCaseDetails' => $canViewCaseDetails,
            'periodType' => $period['period_type'],
            'periodTypeLabel' => $period['period_type_label'],
            'periodUnitText' => $period['period_unit_text'],
            'selectedMonth' => $period['selected_month'],
            'selectedYear' => $period['selected_year'],
            'selectedQuarter' => $period['selected_quarter'],
            'selectedSemester' => $period['selected_semester'],
            'availableYears' => $availableYears,
            'monthLabel' => $period['period_label'],
            'prevMonthLabel' => $period['prev_period_label'],
            'dateField' => $dateField,
            'selectedCategory' => $selectedCategory,
            'categories' => $allCategories,
            'reportSummary' => $reportSummary,
            'varietyBreakdown' => $varietyBreakdown,
            'classBreakdown' => $classBreakdown,
            'severityBreakdown' => $severityBreakdown,
            'records' => $filteredRecords,
            'nextPeriodPrintPreview' => ReportPrintLog::previewNextNumber($now, ReportPrintLog::TYPE_PERIOD_REPORT),
            'signatureDate' => $now->copy()->locale('id')->translatedFormat('d F Y'),
            'headOfUnitName' => $this->resolveHeadOfUnitName(),
            'primaryPsychologistName' => PsychologistItem::names()[0] ?? 'Bella Kissela, M. Psi., Psikolog.',
        ];
    }

    /**
     * Display the BK report across Monthly, Quarterly, Semester, or Yearly periods (Super Admin, Psikologi, Atasan).
     */
    public function monthlyReport(Request $request): View
    {
        return view('bk.report', $this->buildPeriodReportData($request));
    }

    /**
     * Display the printable official STIN periodic BK report (Monthly, Quarterly, Semester, or Yearly).
     */
    public function printPeriodReport(Request $request): View
    {
        $data = $this->buildPeriodReportData($request);

        $activeLog = $request->filled('log')
            ? ReportPrintLog::query()
                ->where('report_type', ReportPrintLog::TYPE_PERIOD_REPORT)
                ->find($request->integer('log'))
            : null;

        if ($activeLog) {
            $data['signatureDate'] = $activeLog->printed_at->copy()->locale('id')->translatedFormat('d F Y');
        }

        $data['activeLog'] = $activeLog;
        $data['autoPrint'] = $request->boolean('auto');

        return view('bk.report_print', $data);
    }

    /**
     * Record a print event for a periodic BK report and return automatic monthly R/LAPORAN number.
     */
    public function storePeriodPrintLog(Request $request): RedirectResponse|JsonResponse
    {
        $period = $this->resolveReportPeriod($request);
        $selectedCategory = $request->string('category')->trim()->toString();
        $periodSummaryLabel = $period['period_type_label'].' — '.$period['period_label']
            .($selectedCategory !== '' ? " (Kategori: {$selectedCategory})" : '');

        $moment = $this->resolveRealtimeMoment($request);
        $log = ReportPrintLog::recordPeriodPrint($periodSummaryLabel, $request->user(), $moment);
        $signatureDate = $log->printed_at->copy()->locale('id')->translatedFormat('d F Y');

        if ($request->expectsJson()) {
            return response()->json([
                'log_id' => $log->id,
                'letter_number' => $log->letter_number,
                'monthly_sequence' => $log->monthly_sequence,
                'print_month' => $log->print_month,
                'print_year' => $log->print_year,
                'month_roman' => ReportPrintLog::monthToRoman($log->print_month),
                'signature_date' => $signatureDate,
                'period_label' => $periodSummaryLabel,
            ]);
        }

        return redirect()->route('bk.report.print', [
            'period_type' => $period['period_type'],
            'month' => $period['selected_month'],
            'year' => $period['selected_year'],
            'quarter' => $period['selected_quarter'],
            'semester' => $period['selected_semester'],
            'category' => $selectedCategory,
            'log' => $log->id,
            'auto' => 1,
        ]);
    }

    /**
     * Download the periodic BK report as Word (.docx) or PDF (.pdf), scoped strictly by user role.
     */
    public function downloadPeriodReport(Request $request, OfficialDocumentExporter $exporter): HttpResponse
    {
        $reportData = $this->buildPeriodReportData($request);
        $period = $this->resolveReportPeriod($request);
        $selectedCategory = (string) ($reportData['selectedCategory'] ?? '');

        $activeLog = $request->filled('log')
            ? ReportPrintLog::query()
                ->where('report_type', ReportPrintLog::TYPE_PERIOD_REPORT)
                ->find($request->integer('log'))
            : null;

        if (! $activeLog) {
            $periodSummaryLabel = $period['period_type_label'] . ' — ' . $period['period_label']
                . ($selectedCategory !== '' ? " (Kategori: {$selectedCategory})" : '');
            $moment = $this->resolveRealtimeMoment($request);
            $activeLog = ReportPrintLog::recordPeriodPrint($periodSummaryLabel, $request->user(), $moment);
        }

        $signatureDate = $activeLog->printed_at->copy()->locale('id')->translatedFormat('d F Y');
        $includeCaseDetails = $request->user()?->canAccessRekap() ?? false;
        $overrides = $this->extractDocumentOverrides($request);

        $doc = $exporter->buildPeriodDocument(
            $reportData,
            $activeLog->letter_number,
            $signatureDate,
            $includeCaseDetails,
            $overrides
        );

        $format = strtolower($request->string('format', 'pdf')->trim()->toString());

        return $this->makeDocumentDownloadResponse($exporter, $doc, $format, "Laporan-BK-{$period['filename_slug']}");
    }

    /**
     * Parse optional edited preview field overrides sent from the browser print editor.
     *
     * @return array<string, string>
     */
    private function extractDocumentOverrides(Request $request): array
    {
        $raw = $request->input('overrides');
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $key => $value) {
            if (is_string($key) && (is_string($value) || is_numeric($value))) {
                $clean[$key] = (string) $value;
            }
        }

        return $clean;
    }

    /**
     * Generate binary DOCX or PDF download response with appropriate MIME type and attachment headers.
     *
     * @param  array<string, mixed>  $doc
     */
    private function makeDocumentDownloadResponse(
        OfficialDocumentExporter $exporter,
        array $doc,
        string $format,
        string $baseFilename
    ): HttpResponse {
        $resolvedFormat = in_array($format, ['docx', 'pdf'], true) ? $format : 'pdf';

        if ($resolvedFormat === 'docx') {
            $content = $exporter->renderDocx($doc);
            $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        } else {
            $content = $exporter->renderPdf($doc);
            $mime = 'application/pdf';
        }

        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="' . $baseFilename . '.' . $resolvedFormat . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Export BK report records as CSV for the selected period (Psikologi only).
     */
    public function exportMonthlyCsv(Request $request): StreamedResponse
    {
        $period = $this->resolveReportPeriod($request);
        $dateField = 'counseling_date';

        $selectedCategory = $request->string('category')->trim()->toString();

        $query = CounselingRecord::query()
            ->whereDate($dateField, '>=', $period['start_date']->toDateString())
            ->whereDate($dateField, '<=', $period['end_date']->toDateString())
            ->orderBy($dateField);

        if ($selectedCategory !== '') {
            $query->where('case_category', $selectedCategory);
        }

        $records = $query->get();

        $filename = "Laporan-BK-{$period['filename_slug']}.csv";

        return response()->streamDownload(function () use ($records): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Kasus',
                'Nama Lengkap',
                'NIT',
                'Jabatan',
                'Prodi',
                'Tingkat',
                'L/P',
                'Kontak Orang Tua',
                'Kategori Case',
                'Judul Masalah',
                'Deskripsi Masalah',
                'Hasil Konseling',
                'Urgensi',
                'Tindak Lanjut',
                'Rencana',
                'Tanggal Konseling',
                'Kesimpulan (Rangkuman Hasil Konseling)',
                'Psikolog',
                'Asisten Psikolog',
                'Status',
            ]);

            foreach ($records as $record) {
                fputcsv($handle, [
                    $record->case_code,
                    $record->student_name,
                    $record->student_id_number,
                    $record->homeroom_teacher,
                    $record->student_class ?: '-',
                    $record->student_grade ?: '-',
                    $record->gender,
                    $record->parent_contact,
                    $record->case_category->value,
                    $record->case_title,
                    $record->problem_description,
                    $record->counseling_result,
                    $record->severity->value,
                    $record->handling_action,
                    $record->follow_up,
                    $record->counseling_date->format('Y-m-d'),
                    $record->counseling_summary,
                    $record->counselor_name,
                    $record->assistant_psychologist_name,
                    $record->status->value,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Resolve start/end dates and descriptive labels for Monthly, Quarterly, Semester, or Yearly reports.
     *
     * @return array{
     *     period_type: string,
     *     period_type_label: string,
     *     period_unit_text: string,
     *     selected_month: string,
     *     selected_year: int,
     *     selected_quarter: int,
     *     selected_semester: int,
     *     start_date: Carbon,
     *     end_date: Carbon,
     *     prev_start_date: Carbon,
     *     prev_end_date: Carbon,
     *     period_label: string,
     *     prev_period_label: string,
     *     filename_slug: string
     * }
     */
    private function resolveReportPeriod(Request $request): array
    {
        $now = Carbon::now();
        $periodType = $request->string('period_type', 'bulanan')->trim()->toString();
        if (! in_array($periodType, ['bulanan', 'triwulan', 'semester', 'tahunan'], true)) {
            $periodType = 'bulanan';
        }

        $selectedMonth = $request->string('month')->trim()->toString();
        if (empty($selectedMonth) || ! preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = $now->format('Y-m');
        }

        $selectedYear = (int) $request->input('year', $now->year);
        if ($selectedYear < 2000 || $selectedYear > 2100) {
            $selectedYear = $now->year;
        }

        $defaultQuarter = (int) ceil($now->month / 3);
        $selectedQuarter = (int) $request->input('quarter', $defaultQuarter);
        if ($selectedQuarter < 1 || $selectedQuarter > 4) {
            $selectedQuarter = $defaultQuarter;
        }

        $defaultSemester = $now->month <= 6 ? 1 : 2;
        $selectedSemester = (int) $request->input('semester', $defaultSemester);
        if ($selectedSemester < 1 || $selectedSemester > 2) {
            $selectedSemester = $defaultSemester;
        }

        if ($periodType === 'triwulan') {
            $startMonth = (($selectedQuarter - 1) * 3) + 1;
            $startDate = Carbon::createFromDate($selectedYear, $startMonth, 1)->startOfDay();
            $endDate = (clone $startDate)->addMonths(2)->endOfMonth();
            $prevStart = (clone $startDate)->subMonths(3)->startOfMonth();
            $prevEnd = (clone $prevStart)->addMonths(2)->endOfMonth();

            $quarterNames = [
                1 => 'Triwulan I (Jan - Mar)',
                2 => 'Triwulan II (Apr - Jun)',
                3 => 'Triwulan III (Jul - Sep)',
                4 => 'Triwulan IV (Okt - Des)',
            ];
            $prevQuarter = $selectedQuarter === 1 ? 4 : $selectedQuarter - 1;
            $prevYear = $selectedQuarter === 1 ? $selectedYear - 1 : $selectedYear;

            return [
                'period_type' => 'triwulan',
                'period_type_label' => 'Per Triwulan',
                'period_unit_text' => '1 Triwulan',
                'selected_month' => $selectedMonth,
                'selected_year' => $selectedYear,
                'selected_quarter' => $selectedQuarter,
                'selected_semester' => $selectedSemester,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'prev_start_date' => $prevStart,
                'prev_end_date' => $prevEnd,
                'period_label' => "{$quarterNames[$selectedQuarter]} {$selectedYear}",
                'prev_period_label' => "Triwulan {$prevQuarter} {$prevYear}",
                'filename_slug' => "Triwulan-{$selectedQuarter}-{$selectedYear}",
            ];
        }

        if ($periodType === 'semester') {
            $startMonth = $selectedSemester === 1 ? 1 : 7;
            $startDate = Carbon::createFromDate($selectedYear, $startMonth, 1)->startOfDay();
            $endDate = (clone $startDate)->addMonths(5)->endOfMonth();
            $prevStart = (clone $startDate)->subMonths(6)->startOfMonth();
            $prevEnd = (clone $prevStart)->addMonths(5)->endOfMonth();

            $semesterLabel = $selectedSemester === 1 ? 'Semester I (Jan - Jun)' : 'Semester II (Jul - Des)';
            $prevSemesterLabel = $selectedSemester === 1 ? 'Semester II '.($selectedYear - 1) : "Semester I {$selectedYear}";

            return [
                'period_type' => 'semester',
                'period_type_label' => 'Per Semester',
                'period_unit_text' => '1 Semester',
                'selected_month' => $selectedMonth,
                'selected_year' => $selectedYear,
                'selected_quarter' => $selectedQuarter,
                'selected_semester' => $selectedSemester,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'prev_start_date' => $prevStart,
                'prev_end_date' => $prevEnd,
                'period_label' => "{$semesterLabel} {$selectedYear}",
                'prev_period_label' => $prevSemesterLabel,
                'filename_slug' => "Semester-{$selectedSemester}-{$selectedYear}",
            ];
        }

        if ($periodType === 'tahunan') {
            $startDate = Carbon::createFromDate($selectedYear, 1, 1)->startOfDay();
            $endDate = Carbon::createFromDate($selectedYear, 12, 31)->endOfDay();
            $prevStart = Carbon::createFromDate($selectedYear - 1, 1, 1)->startOfDay();
            $prevEnd = Carbon::createFromDate($selectedYear - 1, 12, 31)->endOfDay();

            return [
                'period_type' => 'tahunan',
                'period_type_label' => 'Tahunan',
                'period_unit_text' => '1 Tahun',
                'selected_month' => $selectedMonth,
                'selected_year' => $selectedYear,
                'selected_quarter' => $selectedQuarter,
                'selected_semester' => $selectedSemester,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'prev_start_date' => $prevStart,
                'prev_end_date' => $prevEnd,
                'period_label' => "Tahun {$selectedYear}",
                'prev_period_label' => 'Tahun '.($selectedYear - 1),
                'filename_slug' => "Tahunan-{$selectedYear}",
            ];
        }

        [$year, $month] = explode('-', $selectedMonth);
        $currentDate = Carbon::createFromDate((int) $year, (int) $month, 1)->startOfDay();
        $prevDate = (clone $currentDate)->subMonth();

        return [
            'period_type' => 'bulanan',
            'period_type_label' => 'Per Bulan',
            'period_unit_text' => '1 Bulan',
            'selected_month' => $selectedMonth,
            'selected_year' => $selectedYear,
            'selected_quarter' => $selectedQuarter,
            'selected_semester' => $selectedSemester,
            'start_date' => $currentDate,
            'end_date' => (clone $currentDate)->endOfMonth(),
            'prev_start_date' => (clone $prevDate)->startOfMonth(),
            'prev_end_date' => (clone $prevDate)->endOfMonth(),
            'period_label' => $currentDate->locale('id')->translatedFormat('F Y'),
            'prev_period_label' => $prevDate->locale('id')->translatedFormat('F Y'),
            'filename_slug' => "Bulanan-{$selectedMonth}",
        ];
    }
}
