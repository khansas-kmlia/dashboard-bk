<?php

namespace App\Http\Controllers;

use App\Enums\CaseSeverity;
use App\Enums\CaseStatus;
use App\Http\Requests\StoreCounselingRecordRequest;
use App\Models\CaseCategoryItem;
use App\Models\CaseStatusItem;
use App\Models\CounselingRecord;
use App\Models\Identity;
use App\Models\ProdiItem;
use App\Models\PsychologistItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CounselingRecordController extends Controller
{
    /**
     * Display the executive BK Dashboard overview.
     */
    public function dashboard(): View
    {
        $now = Carbon::now();
        $activeMonth = $now->format('Y-m');
        $activeMonthLabel = $now->locale('id')->translatedFormat('F Y');
        $allCategories = CaseCategoryItem::allResolved();

        $monthlyQuery = CounselingRecord::query()
            ->whereYear('incident_date', (int) $now->year)
            ->whereMonth('incident_date', (int) $now->month);

        $monthlyTotal = (clone $monthlyQuery)->count();

        $prevMonthDate = (clone $now)->subMonth();
        $prevMonthTotal = CounselingRecord::query()
            ->whereYear('incident_date', (int) $prevMonthDate->year)
            ->whereMonth('incident_date', (int) $prevMonthDate->month)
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
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $priorityRecords = CounselingRecord::query()
            ->where('status', '!=', CaseStatus::Resolved->value)
            ->orderByRaw("CASE WHEN severity = 'Berat' THEN 1 WHEN severity = 'Sedang' THEN 2 ELSE 3 END")
            ->orderByDesc('incident_date')
            ->limit(4)
            ->get();

        return view('bk.dashboard', [
            'stats' => $stats,
            'categorySummary' => $categorySummary,
            'recentRecords' => $recentRecords,
            'priorityRecords' => $priorityRecords,
            'activeMonth' => $activeMonth,
            'activeMonthLabel' => $activeMonthLabel,
        ]);
    }

    /**
     * Display the dedicated Rekap Data Kasus & Pencarian page (Accessible by all authenticated roles).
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
            'date_field' => $request->string('date_field', 'incident_date')->trim()->toString(),
        ];

        $filteredQuery = CounselingRecord::query()->filter($filters);

        $filterSummary = [
            'total_found' => (clone $filteredQuery)->count(),
            'monitoring_count' => (clone $filteredQuery)->where('status', CaseStatus::Monitoring->value)->count(),
            'resolved_count' => (clone $filteredQuery)->where('status', CaseStatus::Resolved->value)->count(),
        ];

        $records = $filteredQuery
            ->orderByDesc('incident_date')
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
        $data['documentation_photos'] = $this->syncUploadedPhotos($request);

        $record = CounselingRecord::create($data);

        return redirect()
            ->route('bk.show', $record)
            ->with('success', "Data kasus & konseling untuk {$record->student_name} ({$record->case_code}) berhasil disimpan.");
    }

    /**
     * Display the specified counseling record (All authenticated roles can view detail rekap).
     */
    public function show(CounselingRecord $counselingRecord): View
    {
        $counselingRecord->load('identity');

        $studentHistory = CounselingRecord::query()
            ->where(function ($query) use ($counselingRecord): void {
                $query->where('student_id_number', $counselingRecord->student_id_number)
                    ->orWhere('student_name', $counselingRecord->student_name);
            })
            ->where('id', '!=', $counselingRecord->id)
            ->orderByDesc('incident_date')
            ->get();

        return view('bk.show', [
            'record' => $counselingRecord,
            'studentHistory' => $studentHistory,
        ]);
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
     * Display the BK report across Monthly, Quarterly, Semester, or Yearly periods (Super Admin, Psikologi, Atasan).
     */
    public function monthlyReport(Request $request): View
    {
        $period = $this->resolveReportPeriod($request);

        $dateField = $request->string('date_field', 'incident_date')->trim()->toString() === 'counseling_date'
            ? 'counseling_date'
            : 'incident_date';

        $selectedCategory = $request->string('category')->trim()->toString();
        $allCategories = CaseCategoryItem::allResolved();

        $allPeriodRecords = CounselingRecord::query()
            ->whereDate($dateField, '>=', $period['start_date']->toDateString())
            ->whereDate($dateField, '<=', $period['end_date']->toDateString())
            ->orderBy($dateField)
            ->orderBy('student_name')
            ->get();

        $filteredRecords = $selectedCategory !== ''
            ? $allPeriodRecords->filter(fn (CounselingRecord $r): bool => $r->case_category->value === $selectedCategory)->values()
            : $allPeriodRecords;

        $prevPeriodTotal = CounselingRecord::query()
            ->whereDate($dateField, '>=', $period['prev_start_date']->toDateString())
            ->whereDate($dateField, '<=', $period['prev_end_date']->toDateString())
            ->count();

        $totalCases = $allPeriodRecords->count();
        $diffFromPrev = $totalCases - $prevPeriodTotal;

        $varietyBreakdown = [];
        foreach ($allCategories as $category) {
            $categoryRecords = $allPeriodRecords->filter(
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
                'sample_titles' => $categoryRecords->pluck('case_title')->take(3)->values()->all(),
            ];
        }

        usort($varietyBreakdown, fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        $activeCategoriesCount = count(array_filter($varietyBreakdown, fn (array $item): bool => $item['count'] > 0));
        $dominantCategory = $totalCases > 0 && ! empty($varietyBreakdown) && $varietyBreakdown[0]['count'] > 0
            ? $varietyBreakdown[0]
            : null;

        $classBreakdown = $allPeriodRecords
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
            $count = $allPeriodRecords->filter(fn (CounselingRecord $r): bool => $r->severity === $severity)->count();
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
            'unique_students' => $allPeriodRecords->pluck('student_id_number')->unique()->count(),
            'active_categories_count' => $activeCategoriesCount,
            'total_categories_available' => $allCategories->count(),
            'resolved_count' => $allPeriodRecords->filter(fn (CounselingRecord $r): bool => $r->status->value === CaseStatus::Resolved->value)->count(),
            'monitoring_count' => $allPeriodRecords->filter(fn (CounselingRecord $r): bool => $r->status->value === CaseStatus::Monitoring->value)->count(),
            'other_count' => $allPeriodRecords->filter(fn (CounselingRecord $r): bool => ! in_array($r->status->value, [CaseStatus::Monitoring->value, CaseStatus::Resolved->value], true))->count(),
            'dominant_category' => $dominantCategory,
        ];

        $currentYear = Carbon::now()->year;
        $availableYears = range($currentYear + 1, max(2022, $currentYear - 5));

        return view('bk.report', [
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
        ]);
    }

    /**
     * Export BK report records as CSV for the selected period (Super Admin, Psikologi, Atasan).
     */
    public function exportMonthlyCsv(Request $request): StreamedResponse
    {
        $period = $this->resolveReportPeriod($request);

        $dateField = $request->string('date_field', 'incident_date')->trim()->toString() === 'counseling_date'
            ? 'counseling_date'
            : 'incident_date';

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
                'Tanggal Kejadian',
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
                    $record->incident_date->format('Y-m-d'),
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
