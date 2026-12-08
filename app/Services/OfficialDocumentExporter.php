<?php

namespace App\Services;

use App\Models\CounselingRecord;
use App\Models\Identity;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class OfficialDocumentExporter
{
    /**
     * Approximate Times-Roman character widths per 1000 em for ASCII 32..126.
     *
     * @var array<int, int>
     */
    private const TIMES_WIDTHS = [
        32 => 250, 33 => 333, 34 => 408, 35 => 500, 36 => 500, 37 => 833, 38 => 778, 39 => 333,
        40 => 333, 41 => 333, 42 => 500, 43 => 564, 44 => 250, 45 => 333, 46 => 250, 47 => 278,
        48 => 500, 49 => 500, 50 => 500, 51 => 500, 52 => 500, 53 => 500, 54 => 500, 55 => 500,
        56 => 500, 57 => 500, 58 => 278, 59 => 278, 60 => 564, 61 => 564, 62 => 564, 63 => 444,
        64 => 921, 65 => 722, 66 => 667, 67 => 667, 68 => 722, 69 => 611, 70 => 556, 71 => 722,
        72 => 722, 73 => 333, 74 => 389, 75 => 722, 76 => 611, 77 => 889, 78 => 722, 79 => 722,
        80 => 556, 81 => 722, 82 => 667, 83 => 556, 84 => 611, 85 => 722, 86 => 722, 87 => 944,
        88 => 722, 89 => 722, 90 => 611, 91 => 333, 92 => 278, 93 => 333, 94 => 469, 95 => 500,
        96 => 333, 97 => 444, 98 => 500, 99 => 444, 100 => 500, 101 => 444, 102 => 333, 103 => 500,
        104 => 500, 105 => 278, 106 => 278, 107 => 500, 108 => 278, 109 => 778, 110 => 500, 111 => 500,
        112 => 500, 113 => 500, 114 => 333, 115 => 389, 116 => 278, 117 => 500, 118 => 500, 119 => 722,
        120 => 500, 121 => 500, 122 => 444, 123 => 480, 124 => 200, 125 => 480, 126 => 541,
    ];

    /**
     * Build a unified document structure for an individual counseling case sheet.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function buildCaseDocument(
        CounselingRecord $record,
        string $letterNumber,
        string $signatureDate,
        string $headOfUnitName,
        array $overrides = []
    ): array {
        $realName = $record->identity->full_name ?? $record->student_name;
        $coverName = $record->identity->cover_name ?? $record->student_id_number;
        $genderLabel = $record->identity->gender ?? ($record->gender === 'P' ? 'Perempuan' : 'Laki-laki');
        $prodiBase = $record->student_class ?: ($record->homeroom_teacher === 'Pegawai' ? 'Pegawai' : '-');
        $prodiLabel = $record->student_grade ? "{$prodiBase} ({$record->student_grade})" : $prodiBase;

        $pick = fn (string $key, string $default): string => $this->pickText($overrides, $key, $default);

        $planLines = [];
        $handlingText = $pick('handling_action', (string) $record->handling_action);
        if ($handlingText !== '') {
            $planLines[] = $handlingText;
        }
        $followUpText = $pick('follow_up', (string) ($record->follow_up ?? ''));
        if ($followUpText !== '') {
            $planLines[] = $followUpText;
        }
        if ($planLines === []) {
            $planLines[] = '-';
        }

        $photoPaths = [];
        $publicStorageBase = realpath(storage_path('app/public'));
        if ($publicStorageBase !== false) {
            foreach ($record->documentation_photos ?? [] as $relativePath) {
                $candidate = storage_path('app/public/'.ltrim((string) $relativePath, '/\\'));
                $realCandidate = realpath($candidate);
                if (
                    $realCandidate !== false
                    && is_file($realCandidate)
                    && str_starts_with($realCandidate, $publicStorageBase.DIRECTORY_SEPARATOR)
                ) {
                    $photoPaths[] = $realCandidate;
                }
            }
        }

        $sections = [
            [
                'roman' => 'I.',
                'title' => $pick('sec_identitas_title', 'Identitas'),
                'type' => 'kv_table',
                'rows' => [
                    ['Nama Asli', $pick('real_name', $realName)],
                    ['Nama Cover', $pick('cover_name', (string) $coverName)],
                    ['Jenis Kelamin', $pick('gender_label', $genderLabel)],
                    ['Prodi', $pick('prodi_label', $prodiLabel)],
                ],
            ],
            [
                'roman' => 'II.',
                'title' => $pick('sec_konselor_title', 'Konselor'),
                'type' => 'kv_table',
                'rows' => [
                    ['Psikolog', $pick('counselor_name', (string) $record->counselor_name)],
                    ['Asisten Psikolog', $pick('assistant_name', (string) ($record->assistant_psychologist_name ?: '-'))],
                ],
            ],
            [
                'roman' => 'III.',
                'title' => $pick('sec_hasil_title', 'Hasil Konseling'),
                'type' => 'paragraphs',
                'paragraphs' => [
                    $pick('counseling_result', (string) ($record->counseling_result ?: $record->problem_description)),
                ],
            ],
            [
                'roman' => 'IV.',
                'title' => $pick('sec_kesimpulan_title', 'Kesimpulan'),
                'type' => 'paragraphs',
                'paragraphs' => [
                    $pick('counseling_summary', (string) $record->counseling_summary),
                ],
            ],
            [
                'roman' => 'V.',
                'title' => $pick('sec_rencana_title', 'Tindak Lanjut / Rencana'),
                'type' => 'paragraphs',
                'paragraphs' => $planLines,
            ],
            [
                'roman' => 'VI.',
                'title' => $pick('sec_dokumentasi_title', 'Dokumentasi'),
                'type' => 'photos',
                'photos' => $photoPaths,
                'fallback_text' => $pick('documentation_empty', '-'),
            ],
            [
                'roman' => 'VII.',
                'title' => $pick('sec_penutup_title', 'Penutup'),
                'type' => 'paragraphs',
                'paragraphs' => [
                    $pick('closing_text', 'Demikian laporan bimbingan konseling ini dibuat untuk dapat dipergunakan sebagaimana mestinya.'),
                ],
            ],
        ];

        return [
            'letter_number' => $letterNumber,
            'top_meta_rows' => [
                ['Hari / Tanggal', $pick('counseling_date_text', $record->counseling_date->locale('id')->translatedFormat('l, d F Y'))],
            ],
            'title' => null,
            'subtitle' => null,
            'intro' => null,
            'sections' => $sections,
            'signature' => [
                'date_text' => $pick('signature_date', $signatureDate),
                'left_title' => $pick('psychologist_title', 'Psikolog STIN'),
                'left_name' => $pick('psychologist_sign_name', '(' . $record->counselor_name . ')'),
                'right_title' => $pick('head_title', 'Kepala Unit Bimbingan Konseling'),
                'right_name' => $pick('head_sign_name', '(' . ($headOfUnitName ?: '_______________') . ')'),
            ],
        ];
    }

    /**
     * Build a unified document structure for a periodic BK report, respecting role permissions.
     *
     * @param  array<string, mixed>  $reportData
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function buildPeriodDocument(
        array $reportData,
        string $letterNumber,
        string $signatureDate,
        bool $includeCaseDetails,
        array $overrides = []
    ): array {
        $periodTypeLabel = (string) ($reportData['periodTypeLabel'] ?? 'Per Bulan');
        $monthLabel = (string) ($reportData['monthLabel'] ?? '');
        $prevMonthLabel = (string) ($reportData['prevMonthLabel'] ?? '');
        $selectedCategory = (string) ($reportData['selectedCategory'] ?? '');
        $reportSummary = $reportData['reportSummary'];
        $varietyBreakdown = $reportData['varietyBreakdown'] ?? [];
        $severityBreakdown = $reportData['severityBreakdown'] ?? [];
        $classBreakdown = $reportData['classBreakdown'] ?? [];
        /** @var Collection<int, CounselingRecord> $records */
        $records = $includeCaseDetails ? ($reportData['records'] ?? collect()) : collect();

        $pick = fn (string $key, string $default): string => $this->pickText($overrides, $key, $default);

        $diff = (int) ($reportSummary['diff_from_prev'] ?? 0);
        $diffFormatted = ($diff > 0 ? '+' : '') . $diff;
        $statusText = ($reportSummary['resolved_count'] ?? 0) . ' Selesai, '
            . ($reportSummary['monitoring_count'] ?? 0) . ' Dalam Pemantauan'
            . ((($reportSummary['other_count'] ?? 0) > 0) ? ', ' . $reportSummary['other_count'] . ' Status Lain' : '');

        $summaryRows = [
            ['Mode Periode Laporan', $pick('period_mode_text', "{$periodTypeLabel} ({$monthLabel})")],
            ['Kategori Masalah', $pick('period_category_text', $selectedCategory !== '' ? $selectedCategory : 'Semua Kategori')],
            ['Jumlah Kasus Tercatat', $pick('period_total_cases', ($reportSummary['total_cases'] ?? 0) . " Kasus ({$diffFormatted} dibanding {$prevMonthLabel})")],
            ['Status Penanganan', $pick('period_status_text', $statusText)],
        ];

        if ($includeCaseDetails) {
            $summaryRows[] = ['Jumlah Konseli Terlayani', $pick('period_unique_students', ($reportSummary['unique_students'] ?? 0) . ' Personil')];
        }

        $varietyRows = [];
        foreach (array_values($varietyBreakdown) as $index => $row) {
            $varietyRows[] = [
                (string) ($index + 1),
                (string) $row['category'],
                (string) $row['count'],
                (string) $row['percentage'] . '%',
                (string) $row['resolved'],
                (string) $row['monitoring'],
            ];
        }

        $severityRows = [];
        foreach ($severityBreakdown as $sev) {
            $severityRows[] = [
                (string) $sev['label'],
                (string) $sev['count'] . ' (' . $sev['percentage'] . '%)',
            ];
        }

        $classRows = [];
        foreach ($classBreakdown as $cls) {
            $classRows[] = [
                (string) $cls['class'],
                (string) $cls['count'] . ' (' . $cls['percentage'] . '%)',
            ];
        }
        if ($classRows === []) {
            $classRows[] = ['Belum ada data', '-'];
        }

        $sections = [
            [
                'roman' => 'I.',
                'title' => $pick('sec_summary_title', 'Ringkasan Statistik Layanan Konseling'),
                'type' => 'kv_table',
                'rows' => $summaryRows,
            ],
            [
                'roman' => 'II.',
                'title' => $pick('sec_variety_title', 'Rekapitulasi Kategori Masalah' . ($selectedCategory !== '' ? " ({$selectedCategory})" : '')),
                'type' => 'grid_table',
                'headers' => ['No', 'Kategori Masalah', 'Jumlah', 'Proporsi', 'Selesai', 'Pemantauan'],
                'widths' => [7, 41, 12, 13, 12, 15],
                'alignments' => ['center', 'left', 'center', 'center', 'center', 'center'],
                'rows' => $varietyRows,
            ],
            [
                'roman' => 'III.',
                'title' => $pick('sec_urgensi_title', 'Tingkat Urgensi & Sebaran per Prodi'),
                'type' => 'dual_tables',
                'left' => [
                    'headers' => ['Tingkat Urgensi', 'Jumlah (%)'],
                    'widths' => [60, 40],
                    'alignments' => ['left', 'center'],
                    'rows' => $severityRows,
                ],
                'right' => [
                    'headers' => ['Prodi / Unit', 'Jumlah (%)'],
                    'widths' => [60, 40],
                    'alignments' => ['left', 'center'],
                    'rows' => $classRows,
                ],
            ],
        ];

        if ($includeCaseDetails) {
            $caseRows = [];
            foreach ($records->values() as $index => $record) {
                $prodiStr = (string) ($record->student_class ?: $record->homeroom_teacher)
                    . ($record->student_grade ? " ({$record->student_grade})" : '');
                $actionStr = (string) $record->handling_action
                    . ($record->follow_up ? "\nRencana: {$record->follow_up}" : '');
                $summaryStr = (string) $record->counseling_summary
                    . "\nPsikolog: {$record->counselor_name}"
                    . ($record->assistant_psychologist_name ? "\nAsisten: {$record->assistant_psychologist_name}" : '');

                $caseRows[] = [
                    (string) ($index + 1),
                    "{$record->student_name}\n{$prodiStr}",
                    "{$record->case_category->value}\n{$record->case_title}",
                    $record->counseling_date->locale('id')->translatedFormat('d M Y'),
                    $actionStr,
                    $summaryStr,
                    $record->status->value,
                ];
            }

            $sections[] = [
                'roman' => 'IV.',
                'title' => $pick('sec_cases_title', 'Daftar Rincian Kasus & Layanan Konseling'),
                'type' => $caseRows === [] ? 'paragraphs' : 'grid_table',
                'headers' => ['No', 'Identitas', 'Kategori & Masalah', 'Tanggal', 'Tindak Lanjut & Rencana', 'Kesimpulan & Psikolog', 'Status'],
                'widths' => [5, 16, 17, 11, 20, 20, 11],
                'alignments' => ['center', 'left', 'left', 'center', 'left', 'left', 'center'],
                'rows' => $caseRows,
                'paragraphs' => ['Tidak ada catatan konseling pada periode dan kategori yang dipilih.'],
            ];
        }

        $sections[] = [
            'roman' => $includeCaseDetails ? 'V.' : 'IV.',
            'title' => $pick('sec_penutup_title', 'Penutup'),
            'type' => 'paragraphs',
            'paragraphs' => [
                $pick(
                    'closing_text',
                    'Demikian laporan ' . strtolower($periodTypeLabel) . ' layanan bimbingan dan konseling ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya.'
                ),
            ],
        ];

        $defaultSubtitle = 'PERIODE: ' . strtoupper($monthLabel)
            . ($selectedCategory !== '' ? ' - KATEGORI: ' . strtoupper($selectedCategory) : '');
        $defaultIntro = 'Dengan hormat, bersama ini kami sampaikan laporan rekapitulasi pelaksanaan layanan Bimbingan dan Konseling Unit Bimbingan Konseling Sekolah Tinggi Intelijen Negara untuk periode '
            . strtolower($periodTypeLabel) . " ({$monthLabel})"
            . ($selectedCategory !== '' ? " khusus pada kategori masalah {$selectedCategory}" : '')
            . ' berdasarkan catatan tanggal konseling yang telah dilaksanakan.';

        $headName = (string) ($reportData['headOfUnitName'] ?? '_______________');
        $psychName = (string) ($reportData['primaryPsychologistName'] ?? 'Bella Kissela, M. Psi., Psikolog.');

        return [
            'letter_number' => $letterNumber,
            'top_meta_rows' => [],
            'title' => $pick('report_title', 'LAPORAN ' . strtoupper($periodTypeLabel) . ' BIMBINGAN KONSELING'),
            'subtitle' => $pick('report_subtitle', $defaultSubtitle),
            'intro' => $pick('report_intro', $defaultIntro),
            'sections' => $sections,
            'signature' => [
                'date_text' => $pick('signature_date', $signatureDate),
                'left_title' => $pick('psychologist_title', 'Psikolog STIN'),
                'left_name' => $pick('psychologist_sign_name', '(' . $psychName . ')'),
                'right_title' => $pick('head_title', 'Kepala Unit Bimbingan Konseling'),
                'right_name' => $pick('head_sign_name', '(' . ($headName ?: '_______________') . ')'),
            ],
        ];
    }

    /**
     * Render a structured official document into valid Word (.docx) binary bytes.
     *
     * @param  array<string, mixed>  $doc
     */
    public function renderDocx(array $doc): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'bk_docx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara DOCX.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal menginisialisasi arsip DOCX.');
        }

        $mediaFiles = [];
        $logoPath = public_path('images/logo-stin.png');
        $logoRelId = null;
        if (is_file($logoPath)) {
            $logoRelId = 'rId2';
            $mediaFiles[] = [
                'rid' => $logoRelId,
                'target' => 'media/logo_stin.png',
                'source' => $logoPath,
                'ext' => 'png',
            ];
        }

        $nextRelNum = 3;
        foreach ($doc['sections'] as &$section) {
            if (($section['type'] ?? '') === 'photos') {
                $photoRefs = [];
                foreach ($section['photos'] ?? [] as $photoFile) {
                    if (! is_file($photoFile)) {
                        continue;
                    }
                    $ext = strtolower(pathinfo($photoFile, PATHINFO_EXTENSION) ?: 'jpg');
                    if (! in_array($ext, ['png', 'jpg', 'jpeg', 'gif'], true)) {
                        $ext = 'jpg';
                    }
                    $rid = 'rId' . $nextRelNum;
                    $target = "media/doc_photo_{$nextRelNum}.{$ext}";
                    $nextRelNum++;
                    $mediaFiles[] = [
                        'rid' => $rid,
                        'target' => $target,
                        'source' => $photoFile,
                        'ext' => $ext,
                    ];
                    $photoRefs[] = ['rid' => $rid, 'path' => $photoFile];
                }
                $section['photo_refs'] = $photoRefs;
            }
        }
        unset($section);

        $zip->addFromString('[Content_Types].xml', $this->buildDocxContentTypes($mediaFiles));
        $zip->addFromString('_rels/.rels', $this->buildRootRels());
        $zip->addFromString('word/_rels/document.xml.rels', $this->buildDocumentRels($mediaFiles));
        $zip->addFromString('word/styles.xml', $this->buildDocxStyles());
        $zip->addFromString('word/document.xml', $this->buildDocxBodyXml($doc, $logoRelId));

        foreach ($mediaFiles as $media) {
            $zip->addFile($media['source'], 'word/' . $media['target']);
        }

        $zip->close();

        $binary = (string) file_get_contents($tempPath);
        @unlink($tempPath);

        return $binary;
    }

    /**
     * Render a structured official document into valid multi-page A4 PDF binary bytes.
     *
     * @param  array<string, mixed>  $doc
     */
    public function renderPdf(array $doc): string
    {
        // Strict ISO 216 A4 Portrait (210mm x 297mm = 595.28pt x 841.89pt)
        $pageWidth = 595.28;
        $pageHeight = 841.89;
        $marginX = 42.52;
        $marginTop = 42.52;
        $marginBottom = 48.0;
        $contentWidth = $pageWidth - (2 * $marginX);

        $pages = [];
        $currentOps = [];
        $y = $pageHeight - $marginTop;
        $embeddedImages = [];
        $imageCounter = 0;

        $registerImage = function (string $filePath) use (&$embeddedImages, &$imageCounter): ?array {
            $info = $this->preparePdfJpeg($filePath);
            if ($info === null) {
                return null;
            }
            $imageCounter++;
            $alias = "/Im{$imageCounter}";
            $embeddedImages[$alias] = $info;

            return ['alias' => $alias, 'width' => $info['width'], 'height' => $info['height']];
        };

        $startNewPage = function () use (&$pages, &$currentOps, &$y, $pageHeight, $marginTop): void {
            $pages[] = implode("\n", $currentOps);
            $currentOps = [];
            $y = $pageHeight - $marginTop;
        };

        $ensureSpace = function (float $neededHeight) use (&$y, $marginBottom, $startNewPage): void {
            if (($y - $neededHeight) < $marginBottom) {
                $startNewPage();
            }
        };

        // --- KOP SURAT ---
        $logoImage = null;
        $logoPath = public_path('images/logo-stin.png');
        if (is_file($logoPath)) {
            $logoImage = $registerImage($logoPath);
        }

        $kopTop = $y;
        $logoSize = 60.0;
        if ($logoImage !== null) {
            $logoBottomY = $kopTop - $logoSize;
            $currentOps[] = sprintf(
                'q %.2F 0 0 %.2F %.2F %.2F cm %s Do Q',
                $logoSize,
                $logoSize,
                $marginX,
                $logoBottomY,
                $logoImage['alias']
            );
        }

        // Center Kop Lines
        $centerX = $marginX + 70.0;
        $centerWidth = $contentWidth - 150.0;
        $kopLines = [
            'UNIT BIMBINGAN KONSELING',
            'SEKOLAH TINGGI INTELIJEN NEGARA',
            'NO: ' . $doc['letter_number'],
        ];
        $kopLineY = $kopTop - 14.0;
        foreach ($kopLines as $kopLine) {
            $currentOps[] = $this->pdfCenteredText($kopLine, $centerX, $centerWidth, $kopLineY, 11.5, true);
            $kopLineY -= 16.5;
        }

        // Top-right RAHASIA box
        $boxWidth = 72.0;
        $boxHeight = 20.0;
        $boxX = $pageWidth - $marginX - $boxWidth;
        $boxY = $kopTop - $boxHeight - 2.0;
        $currentOps[] = sprintf('0.8 w 0 0 0 RG 0 0 0 rg %.2F %.2F %.2F %.2F re S', $boxX, $boxY, $boxWidth, $boxHeight);
        $currentOps[] = $this->pdfCenteredText('RAHASIA', $boxX, $boxWidth, $boxY + 5.5, 11.0, true);

        // 3pt bottom rule
        $ruleY = min($kopTop - $logoSize - 6.0, $kopLineY - 2.0);
        $currentOps[] = sprintf('3 w 0 0 0 RG %.2F %.2F m %.2F %.2F l S 1 w', $marginX, $ruleY, $pageWidth - $marginX, $ruleY);
        $y = $ruleY - 18.0;

        // Top metadata rows (e.g. Hari / Tanggal)
        foreach ($doc['top_meta_rows'] ?? [] as $row) {
            $ensureSpace(18.0);
            $currentOps[] = $this->pdfText((string) $row[0], $marginX, $y, 11.5, true);
            $currentOps[] = $this->pdfText(':', $marginX + 102.0, $y, 11.5, true);
            $wrapped = $this->wrapTextToWidth((string) $row[1], $contentWidth - 115.0, 11.5, false);
            foreach ($wrapped as $idx => $line) {
                if ($idx > 0) {
                    $y -= 15.0;
                    $ensureSpace(15.0);
                }
                $currentOps[] = $this->pdfText($line, $marginX + 114.0, $y, 11.5, false);
            }
            $y -= 18.0;
        }

        // Title & Subtitle (Period Reports)
        if (! empty($doc['title'])) {
            $ensureSpace(38.0);
            $currentOps[] = $this->pdfCenteredText((string) $doc['title'], $marginX, $contentWidth, $y, 12.0, true);
            $titleW = $this->measurePdfText((string) $doc['title'], 12.0, true);
            $ulStart = $marginX + (($contentWidth - $titleW) / 2);
            $currentOps[] = sprintf('0.8 w %.2F %.2F m %.2F %.2F l S', $ulStart, $y - 2.5, $ulStart + $titleW, $y - 2.5);
            $y -= 16.0;
            if (! empty($doc['subtitle'])) {
                $currentOps[] = $this->pdfCenteredText((string) $doc['subtitle'], $marginX, $contentWidth, $y, 11.0, true);
                $y -= 20.0;
            }
        }

        // Intro Paragraph
        if (! empty($doc['intro'])) {
            foreach ($this->wrapTextToWidth((string) $doc['intro'], $contentWidth, 11.5, false) as $line) {
                $ensureSpace(16.0);
                $currentOps[] = $this->pdfText($line, $marginX, $y, 11.5, false);
                $y -= 16.0;
            }
            $y -= 6.0;
        }

        // Sections (every section calculates keep-with-next space BEFORE drawing its heading so no heading is ever orphaned)
        $sectionList = array_values($doc['sections']);
        $sectionCount = count($sectionList);
        $usablePageHeight = $pageHeight - $marginTop - $marginBottom;
        $signatureBlockHeight = 132.0;

        foreach ($sectionList as $sectionIndex => $section) {
            $secIndent = $marginX + 26.0;
            $secWidth = $contentWidth - 26.0;
            $type = $section['type'] ?? 'paragraphs';
            $isLastSection = ($sectionIndex === $sectionCount - 1);
            $headingStep = in_array($type, ['grid_table', 'dual_tables'], true) ? 11.0 : 17.0;

            $minKeepHeight = $this->estimateSectionMinimumKeepHeight(
                $section,
                $secWidth,
                $contentWidth,
                $headingStep,
                $isLastSection ? $signatureBlockHeight : 0.0,
                $usablePageHeight
            );

            $ensureSpace($minKeepHeight);

            $currentOps[] = $this->pdfText((string) $section['roman'], $marginX, $y, 11.5, true);
            $currentOps[] = $this->pdfText((string) $section['title'], $marginX + 26.0, $y, 11.5, true);
            $y -= $headingStep;

            if ($type === 'kv_table') {
                foreach ($section['rows'] as $row) {
                    $label = (string) $row[0];
                    $valLines = $this->wrapTextToWidth((string) $row[1], $secWidth - 135.0, 11.5, false);
                    $needed = max(16.0, count($valLines) * 15.5);
                    $ensureSpace($needed);
                    $currentOps[] = $this->pdfText($label, $secIndent, $y, 11.5, false);
                    $currentOps[] = $this->pdfText(':', $secIndent + 122.0, $y, 11.5, false);
                    foreach ($valLines as $idx => $vLine) {
                        if ($idx > 0) {
                            $y -= 15.0;
                        }
                        $currentOps[] = $this->pdfText($vLine, $secIndent + 132.0, $y, 11.5, false);
                    }
                    $y -= 16.5;
                }
                $y -= 10.0;
            } elseif ($type === 'paragraphs') {
                foreach ($section['paragraphs'] as $paragraph) {
                    $subLines = preg_split('/\r\n|\r|\n/', (string) $paragraph) ?: [''];
                    foreach ($subLines as $sub) {
                        $wrapped = trim($sub) === '' ? [''] : $this->wrapTextToWidth($sub, $secWidth, 11.5, false);
                        foreach ($wrapped as $wLine) {
                            $ensureSpace(16.0);
                            if ($wLine !== '') {
                                $currentOps[] = $this->pdfText($wLine, $secIndent, $y, 11.5, false);
                            }
                            $y -= 15.5;
                        }
                    }
                    $y -= 5.0;
                }
                $y -= 6.0;
            } elseif ($type === 'photos') {
                $photos = $section['photos'] ?? [];
                if ($photos === []) {
                    $ensureSpace(16.0);
                    $currentOps[] = $this->pdfText((string) ($section['fallback_text'] ?? '-'), $secIndent, $y, 11.5, false);
                    $y -= 18.0;
                } else {
                    $colW = ($secWidth - 14.0) / 2.0;
                    $maxImgH = 125.0;
                    for ($i = 0; $i < count($photos); $i += 2) {
                        $ensureSpace($maxImgH + 14.0);
                        for ($c = 0; $c < 2; $c++) {
                            if (! isset($photos[$i + $c])) {
                                continue;
                            }
                            $img = $registerImage($photos[$i + $c]);
                            if ($img === null) {
                                continue;
                            }
                            $scale = min($colW / max(1, $img['width']), $maxImgH / max(1, $img['height']));
                            $drawW = $img['width'] * $scale;
                            $drawH = $img['height'] * $scale;
                            $drawX = $secIndent + ($c * ($colW + 14.0)) + (($colW - $drawW) / 2.0);
                            $drawY = $y - $drawH;
                            $currentOps[] = sprintf(
                                'q %.2F 0 0 %.2F %.2F %.2F cm %s Do Q',
                                $drawW,
                                $drawH,
                                $drawX,
                                $drawY,
                                $img['alias']
                            );
                        }
                        $y -= ($maxImgH + 12.0);
                    }
                }
            } elseif ($type === 'grid_table') {
                $isWideTable = count($section['headers']) >= 7;
                $tableStartX = $isWideTable ? $marginX : $secIndent;
                $tableWidth = $isWideTable ? $contentWidth : $secWidth;
                $y = $this->drawPdfTable(
                    $tableStartX,
                    $tableWidth,
                    $y,
                    $marginBottom,
                    $section['headers'],
                    $section['rows'],
                    $section['widths'],
                    $section['alignments'],
                    $currentOps,
                    $startNewPage,
                    $y
                );
                $y -= 18.0;
            } elseif ($type === 'dual_tables') {
                $gap = 12.0;
                $halfW = ($secWidth - $gap) / 2.0;
                $dualTopY = $y;
                $leftTracker = $dualTopY;
                $rightTracker = $dualTopY;

                $yLeft = $this->drawPdfTable(
                    $secIndent,
                    $halfW,
                    $dualTopY,
                    $marginBottom,
                    $section['left']['headers'],
                    $section['left']['rows'],
                    $section['left']['widths'],
                    $section['left']['alignments'],
                    $currentOps,
                    $startNewPage,
                    $leftTracker
                );
                $yRight = $this->drawPdfTable(
                    $secIndent + $halfW + $gap,
                    $halfW,
                    $dualTopY,
                    $marginBottom,
                    $section['right']['headers'],
                    $section['right']['rows'],
                    $section['right']['widths'],
                    $section['right']['alignments'],
                    $currentOps,
                    $startNewPage,
                    $rightTracker
                );
                $y = min($yLeft, $yRight) - 18.0;
            }
        }

        // --- SIGNATURE BLOCK ---
        $sig = $doc['signature'];
        $ensureSpace(125.0);
        $y -= 10.0;
        $leftSigX = $marginX + 10.0;
        $sigColW = 195.0;
        $rightSigX = $pageWidth - $marginX - $sigColW;

        $currentOps[] = $this->pdfCenteredText('Bogor, ' . $sig['date_text'], $rightSigX, $sigColW, $y, 11.5, false);
        $y -= 18.0;
        $currentOps[] = $this->pdfCenteredText((string) $sig['left_title'], $leftSigX, $sigColW, $y, 11.5, false);
        $currentOps[] = $this->pdfCenteredText((string) $sig['right_title'], $rightSigX, $sigColW, $y, 11.5, false);
        $y -= 58.0;
        $currentOps[] = $this->pdfCenteredText((string) $sig['left_name'], $leftSigX, $sigColW, $y, 11.5, false);
        $currentOps[] = $this->pdfCenteredText((string) $sig['right_name'], $rightSigX, $sigColW, $y, 11.5, false);

        $pages[] = implode("\n", $currentOps);

        // Append subtle A4 page numbering footer ("Halaman X dari Y") on each page
        $totalPages = count($pages);
        foreach ($pages as $pageIdx => $stream) {
            $footerLabel = 'Halaman '.($pageIdx + 1).' dari '.$totalPages;
            $labelW = $this->measurePdfText($footerLabel, 8.5, false);
            $footerX = $pageWidth - $marginX - $labelW;
            $footerOps = sprintf(
                "0.4 0.4 0.4 rg\n%s\n0 0 0 rg",
                $this->pdfText($footerLabel, $footerX, 24.0, 8.5, false)
            );
            $pages[$pageIdx] = $stream."\n".$footerOps;
        }

        return $this->compilePdfDocument($pages, $embeddedImages, $pageWidth, $pageHeight);
    }

    /**
     * Compute the minimum vertical space required before a section heading so the heading
     * is never orphaned from its content (or signature block on the final closing section).
     *
     * @param  array<string, mixed>  $section
     */
    private function estimateSectionMinimumKeepHeight(
        array $section,
        float $secWidth,
        float $contentWidth,
        float $headingStep,
        float $trailingSignatureHeight,
        float $usablePageHeight
    ): float {
        $type = $section['type'] ?? 'paragraphs';
        $needed = $headingStep + 24.0;

        if ($type === 'kv_table') {
            $rowsHeight = 0.0;
            foreach ($section['rows'] ?? [] as $row) {
                $valLines = $this->wrapTextToWidth((string) ($row[1] ?? ''), $secWidth - 135.0, 11.5, false);
                $rowsHeight += max(16.5, (count($valLines) * 15.0) + 1.5);
            }
            $needed = $headingStep + min($rowsHeight, 260.0);
        } elseif ($type === 'paragraphs') {
            $paraHeight = 0.0;
            foreach ($section['paragraphs'] ?? [] as $paragraph) {
                $subLines = preg_split('/\r\n|\r|\n/', (string) $paragraph) ?: [''];
                foreach ($subLines as $sub) {
                    $wrapped = trim($sub) === '' ? [''] : $this->wrapTextToWidth($sub, $secWidth, 11.5, false);
                    $paraHeight += count($wrapped) * 15.5;
                }
                $paraHeight += 5.0;
            }
            $base = $headingStep + min($paraHeight, 120.0);
            if ($trailingSignatureHeight > 0.0 && ($headingStep + $paraHeight + $trailingSignatureHeight) <= $usablePageHeight) {
                $needed = $headingStep + $paraHeight + $trailingSignatureHeight;
            } else {
                $needed = $base;
            }
        } elseif ($type === 'photos') {
            $photos = $section['photos'] ?? [];
            $needed = $headingStep + ($photos === [] ? 24.0 : 140.0);
        } elseif ($type === 'grid_table') {
            $headers = $section['headers'] ?? [];
            $rows = array_values($section['rows'] ?? []);
            $widths = $section['widths'] ?? [];
            $tableW = count($headers) >= 7 ? $contentWidth : $secWidth;

            $fullTableH = $this->estimatePdfTableHeight($tableW, $headers, $rows, $widths);
            if (count($rows) <= 10 && ($headingStep + $fullTableH) <= min(360.0, $usablePageHeight)) {
                // Keep compact summary tables (e.g., Section II) completely intact with their heading
                $needed = $headingStep + $fullTableH;
            } else {
                // For larger tables (e.g., Section IV), always keep heading + table header + at least first row together
                $firstRowSlice = $rows !== [] ? [$rows[0]] : [];
                $needed = $headingStep + $this->estimatePdfTableHeight($tableW, $headers, $firstRowSlice, $widths);
            }
        } elseif ($type === 'dual_tables') {
            $halfW = ($secWidth - 12.0) / 2.0;
            $leftEst = $this->estimatePdfTableHeight(
                $halfW,
                $section['left']['headers'],
                $section['left']['rows'],
                $section['left']['widths']
            );
            $rightEst = $this->estimatePdfTableHeight(
                $halfW,
                $section['right']['headers'],
                $section['right']['rows'],
                $section['right']['widths']
            );
            $needed = $headingStep + max($leftEst, $rightEst);
        }

        return min($needed, $usablePageHeight - 4.0);
    }

    /**
     * Estimate total rendered height of a PDF table so side-by-side dual tables stay aligned.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, int|float>  $widthsPct
     */
    private function estimatePdfTableHeight(float $tableWidth, array $headers, array $rows, array $widthsPct): float
    {
        $isWide = count($headers) >= 7;
        $fontSize = $isWide ? 8.0 : 9.5;
        $lineH = $isWide ? 10.5 : 12.5;
        $padX = $isWide ? 3.5 : 5.0;
        $padY = $isWide ? 4.5 : 5.0;

        $colWidths = [];
        $sumPct = max(1.0, (float) array_sum($widthsPct));
        foreach ($widthsPct as $pct) {
            $colWidths[] = ($pct / $sumPct) * $tableWidth;
        }

        $measureRow = function (array $cells, bool $isHeader) use ($colWidths, $fontSize, $lineH, $padX, $padY): float {
            $maxLines = 1;
            foreach ($cells as $idx => $cellText) {
                $availW = max(10.0, ($colWidths[$idx] ?? 40.0) - (2 * $padX));
                $cnt = 0;
                foreach (preg_split('/\r\n|\r|\n/', (string) $cellText) ?: [''] as $part) {
                    $cnt += count(trim($part) === '' ? [''] : $this->wrapTextToWidth($part, $availW, $fontSize, $isHeader));
                }
                $maxLines = max($maxLines, $cnt);
            }

            return ($maxLines * $lineH) + (2 * $padY);
        };

        $total = $measureRow($headers, true);
        foreach ($rows as $row) {
            $total += $measureRow($row, false);
        }

        return $total;
    }

    /**
     * Draw a bordered multi-row table in PDF and handle page breaks cleanly.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, int|float>  $widthsPct
     * @param  array<int, string>  $alignments
     * @param  array<int, string>  &$currentOps
     */
    private function drawPdfTable(
        float $startX,
        float $tableWidth,
        float $startY,
        float $marginBottom,
        array $headers,
        array $rows,
        array $widthsPct,
        array $alignments,
        array &$currentOps,
        callable $startNewPage,
        float &$pageYTracker
    ): float {
        $isWide = count($headers) >= 7;
        $fontSize = $isWide ? 8.0 : 9.5;
        $lineH = $isWide ? 10.5 : 12.5;
        $padX = $isWide ? 3.5 : 5.0;
        $padY = $isWide ? 4.5 : 5.0;

        $colWidths = [];
        $sumPct = max(1.0, (float) array_sum($widthsPct));
        foreach ($widthsPct as $pct) {
            $colWidths[] = ($pct / $sumPct) * $tableWidth;
        }

        $drawRow = function (array $cells, bool $isHeader, float $rowY, bool $shaded = false) use (
            &$currentOps,
            $startX,
            $colWidths,
            $alignments,
            $fontSize,
            $lineH,
            $padX,
            $padY
        ): float {
            $wrappedCols = [];
            $maxLines = 1;
            foreach ($cells as $idx => $cellText) {
                $availW = max(10.0, ($colWidths[$idx] ?? 40.0) - (2 * $padX));
                $lines = [];
                foreach (preg_split('/\r\n|\r|\n/', (string) $cellText) ?: [''] as $part) {
                    $w = trim($part) === '' ? [''] : $this->wrapTextToWidth($part, $availW, $fontSize, $isHeader);
                    foreach ($w as $wl) {
                        $lines[] = $wl;
                    }
                }
                if ($lines === []) {
                    $lines = [''];
                }
                $wrappedCols[] = $lines;
                $maxLines = max($maxLines, count($lines));
            }

            $rowHeight = ($maxLines * $lineH) + (2 * $padY);
            $topY = $rowY;
            $bottomY = $topY - $rowHeight;
            $cursorX = $startX;

            foreach ($colWidths as $idx => $colW) {
                if ($isHeader) {
                    $currentOps[] = sprintf('0.91 0.94 0.97 rg %.2F %.2F %.2F %.2F re f 0 0 0 rg', $cursorX, $bottomY, $colW, $rowHeight);
                } elseif ($shaded) {
                    $currentOps[] = sprintf('0.985 0.99 0.996 rg %.2F %.2F %.2F %.2F re f 0 0 0 rg', $cursorX, $bottomY, $colW, $rowHeight);
                }

                $borderW = $isHeader ? 0.6 : 0.45;
                $currentOps[] = sprintf('%.2F w 0.15 0.15 0.15 RG %.2F %.2F %.2F %.2F re S 0 0 0 RG', $borderW, $cursorX, $bottomY, $colW, $rowHeight);

                $linesForCell = $wrappedCols[$idx] ?? [''];
                $align = $isHeader ? 'center' : ($alignments[$idx] ?? 'left');

                if ($isHeader) {
                    $blockH = count($linesForCell) * $lineH;
                    $vOffset = max($padY, ($rowHeight - $blockH) / 2.0);
                    $textY = $topY - $vOffset - $fontSize + 1.5;
                } else {
                    $textY = $topY - $padY - $fontSize + 1.5;
                }

                foreach ($linesForCell as $line) {
                    if ($line !== '') {
                        if ($align === 'center') {
                            $currentOps[] = $this->pdfCenteredText($line, $cursorX + $padX, max(4.0, $colW - (2 * $padX)), $textY, $fontSize, $isHeader);
                        } else {
                            $currentOps[] = $this->pdfText($line, $cursorX + $padX, $textY, $fontSize, $isHeader);
                        }
                    }
                    $textY -= $lineH;
                }

                $cursorX += $colW;
            }

            return $bottomY;
        };

        $curY = $startY;
        $firstSlice = $rows !== [] ? [$rows[0]] : [];
        $minStartH = $this->estimatePdfTableHeight($tableWidth, $headers, $firstSlice, $widthsPct);
        if (($curY - $minStartH) < $marginBottom) {
            $startNewPage();
            $curY = $pageYTracker;
        }
        $curY = $drawRow($headers, true, $curY, false);

        foreach (array_values($rows) as $rowIndex => $row) {
            $maxLines = 1;
            foreach ($row as $idx => $cellText) {
                $availW = max(10.0, ($colWidths[$idx] ?? 40.0) - (2 * $padX));
                $cnt = 0;
                foreach (preg_split('/\r\n|\r|\n/', (string) $cellText) ?: [''] as $part) {
                    $cnt += count(trim($part) === '' ? [''] : $this->wrapTextToWidth($part, $availW, $fontSize, false));
                }
                $maxLines = max($maxLines, $cnt);
            }
            $estHeight = ($maxLines * $lineH) + (2 * $padY);
            if (($curY - $estHeight) < $marginBottom) {
                $startNewPage();
                $curY = $drawRow($headers, true, $pageYTracker, false);
            }
            $curY = $drawRow($row, false, $curY, ($rowIndex % 2) === 1);
        }

        $pageYTracker = $curY;

        return $curY;
    }

    /**
     * Pick edited text override cleanly when present and non-null.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function pickText(array $overrides, string $key, string $default): string
    {
        if (! array_key_exists($key, $overrides) || $overrides[$key] === null) {
            return $default;
        }

        return trim((string) $overrides[$key]);
    }

    /**
     * Build Word (.docx) main document XML body.
     *
     * @param  array<string, mixed>  $doc
     */
    private function buildDocxBodyXml(array $doc, ?string $logoRelId): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
            . 'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
            . 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            . 'xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">';
        $xml .= '<w:body>';

        // Kop Surat 3-column borderless table
        $logoCellContent = $logoRelId !== null
            ? $this->docxImageParagraph($logoRelId, 762000, 762000, 'Logo STIN')
            : '<w:p><w:r><w:t></w:t></w:r></w:p>';

        $centerLines = [
            'UNIT BIMBINGAN KONSELING',
            'SEKOLAH TINGGI INTELIJEN NEGARA',
            'NO: ' . $doc['letter_number'],
        ];
        $centerCellXml = '';
        foreach ($centerLines as $line) {
            $centerCellXml .= '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="40" w:line="280" w:lineRule="auto"/></w:pPr>'
                . $this->docxRun($line, true, 24)
                . '</w:p>';
        }

        $xml .= '<w:tbl><w:tblPr><w:tblW w:w="9638" w:type="dxa"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:left w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:bottom w:val="single" w:sz="24" w:space="0" w:color="000000"/>'
            . '<w:right w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:insideH w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:insideV w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '</w:tblBorders>'
            . '</w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="1500"/><w:gridCol w:w="6638"/><w:gridCol w:w="1500"/></w:tblGrid>'
            . '<w:tr>'
            . '<w:tc><w:tcPr><w:tcW w:w="1500" w:type="dxa"/><w:tcMar><w:bottom w:w="100" w:type="dxa"/></w:tcMar></w:tcPr>' . $logoCellContent . '</w:tc>'
            . '<w:tc><w:tcPr><w:tcW w:w="6638" w:type="dxa"/><w:tcMar><w:bottom w:w="100" w:type="dxa"/></w:tcMar></w:tcPr>' . $centerCellXml . '</w:tc>'
            . '<w:tc><w:tcPr><w:tcW w:w="1500" w:type="dxa"/><w:vAlign w:val="top"/></w:tcPr>'
            . '<w:tbl><w:tblPr><w:tblW w:w="1400" w:type="dxa"/><w:jc w:val="right"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="8" w:space="0" w:color="000000"/>'
            . '<w:left w:val="single" w:sz="8" w:space="0" w:color="000000"/>'
            . '<w:bottom w:val="single" w:sz="8" w:space="0" w:color="000000"/>'
            . '<w:right w:val="single" w:sz="8" w:space="0" w:color="000000"/>'
            . '</w:tblBorders></w:tblPr><w:tr><w:tc><w:tcPr><w:tcW w:w="1400" w:type="dxa"/></w:tcPr>'
            . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="20" w:after="20"/></w:pPr>' . $this->docxRun('RAHASIA', true, 22) . '</w:p>'
            . '</w:tc></w:tr></w:tbl><w:p><w:r><w:t></w:t></w:r></w:p></w:tc>'
            . '</w:tr></w:tbl>';

        // Top metadata rows (e.g. Hari / Tanggal)
        if (! empty($doc['top_meta_rows'])) {
            $xml .= $this->docxSpacer(140);
            $xml .= $this->docxKeyValueTable($doc['top_meta_rows'], 0, true);
        }

        // Report Title & Subtitle
        if (! empty($doc['title'])) {
            $xml .= '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:before="180" w:after="40"/></w:pPr>'
                . $this->docxRun((string) $doc['title'], true, 25, true)
                . '</w:p>';
            if (! empty($doc['subtitle'])) {
                $xml .= '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="160"/></w:pPr>'
                    . $this->docxRun((string) $doc['subtitle'], true, 23)
                    . '</w:p>';
            }
        }

        // Opening Paragraph
        if (! empty($doc['intro'])) {
            $xml .= $this->docxParagraph((string) $doc['intro'], 0, 140, 'both');
        }

        // Roman Sections
        foreach ($doc['sections'] as $section) {
            $heading = "{$section['roman']}   {$section['title']}";
            $xml .= '<w:p><w:pPr><w:spacing w:before="160" w:after="80"/></w:pPr>'
                . $this->docxRun($heading, true, 24)
                . '</w:p>';

            $type = $section['type'] ?? 'paragraphs';
            if ($type === 'kv_table') {
                $xml .= $this->docxKeyValueTable($section['rows'], 420, false);
            } elseif ($type === 'paragraphs') {
                foreach ($section['paragraphs'] as $p) {
                    $xml .= $this->docxParagraph((string) $p, 420, 100, 'both');
                }
            } elseif ($type === 'photos') {
                $refs = $section['photo_refs'] ?? [];
                if ($refs === []) {
                    $xml .= $this->docxParagraph((string) ($section['fallback_text'] ?? '-'), 420, 100, 'left');
                } else {
                    foreach ($refs as $ref) {
                        $imgInfo = @getimagesize($ref['path']);
                        $wPx = max(1, (int) ($imgInfo[0] ?? 400));
                        $hPx = max(1, (int) ($imgInfo[1] ?? 260));
                        $maxEmuW = 3600000;
                        $emuW = $maxEmuW;
                        $emuH = (int) round(($hPx / $wPx) * $emuW);
                        $xml .= $this->docxImageParagraph($ref['rid'], $emuW, $emuH, 'Dokumentasi Konseling', 420);
                    }
                }
            } elseif ($type === 'grid_table') {
                $xml .= $this->docxBorderedTable(
                    $section['headers'],
                    $section['rows'],
                    $section['widths'],
                    $section['alignments'],
                    9200,
                    420
                );
            } elseif ($type === 'dual_tables') {
                $xml .= $this->docxBorderedTable(
                    $section['left']['headers'],
                    $section['left']['rows'],
                    $section['left']['widths'],
                    $section['left']['alignments'],
                    9200,
                    420
                );
                $xml .= $this->docxSpacer(80);
                $xml .= $this->docxBorderedTable(
                    $section['right']['headers'],
                    $section['right']['rows'],
                    $section['right']['widths'],
                    $section['right']['alignments'],
                    9200,
                    420
                );
            }
        }

        // Signature Block
        $sig = $doc['signature'];
        $xml .= $this->docxSpacer(180);
        $xml .= '<w:tbl><w:tblPr><w:tblW w:w="9638" w:type="dxa"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:left w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:bottom w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:right w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:insideH w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:insideV w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '</w:tblBorders></w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="4000"/><w:gridCol w:w="1400"/><w:gridCol w:w="4238"/></w:tblGrid>'
            . '<w:tr><w:tc><w:p><w:r><w:t></w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t></w:t></w:r></w:p></w:tc>'
            . '<w:tc><w:p><w:pPr><w:jc w:val="center"/></w:pPr>' . $this->docxRun('Bogor, ' . $sig['date_text'], false, 24) . '</w:p></w:tc></w:tr>'
            . '<w:tr>'
            . '<w:tc><w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="720"/></w:pPr>' . $this->docxRun((string) $sig['left_title'], false, 24) . '</w:p>'
            . '<w:p><w:pPr><w:jc w:val="center"/></w:pPr>' . $this->docxRun((string) $sig['left_name'], false, 24) . '</w:p></w:tc>'
            . '<w:tc><w:p><w:r><w:t></w:t></w:r></w:p></w:tc>'
            . '<w:tc><w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="720"/></w:pPr>' . $this->docxRun((string) $sig['right_title'], false, 24) . '</w:p>'
            . '<w:p><w:pPr><w:jc w:val="center"/></w:pPr>' . $this->docxRun((string) $sig['right_name'], false, 24) . '</w:p></w:tc>'
            . '</w:tr></w:tbl>';

        $xml .= '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1020" w:right="1134" w:bottom="1020" w:left="1134" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr>';
        $xml .= '</w:body></w:document>';

        return $xml;
    }

    private function docxRun(string $text, bool $bold = false, int $halfPoints = 24, bool $underline = false): string
    {
        $rPr = '<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>'
            . ($bold ? '<w:b/>' : '')
            . ($underline ? '<w:u w:val="single"/>' : '')
            . '<w:sz w:val="' . $halfPoints . '"/><w:szCs w:val="' . $halfPoints . '"/></w:rPr>';

        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [''];
        $inner = '';
        foreach ($lines as $idx => $line) {
            if ($idx > 0) {
                $inner .= '<w:br/>';
            }
            $inner .= '<w:t xml:space="preserve">' . htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</w:t>';
        }

        return '<w:r>' . $rPr . $inner . '</w:r>';
    }

    private function docxParagraph(string $text, int $leftIndentDxa = 0, int $afterTwips = 100, string $align = 'left'): string
    {
        $pPr = '<w:pPr>'
            . '<w:jc w:val="' . $align . '"/>'
            . ($leftIndentDxa > 0 ? '<w:ind w:left="' . $leftIndentDxa . '"/>' : '')
            . '<w:spacing w:after="' . $afterTwips . '" w:line="336" w:lineRule="auto"/>'
            . '</w:pPr>';

        return '<w:p>' . $pPr . $this->docxRun($text, false, 24) . '</w:p>';
    }

    private function docxSpacer(int $afterTwips = 120): string
    {
        return '<w:p><w:pPr><w:spacing w:before="0" w:after="' . $afterTwips . '"/></w:pPr><w:r><w:t></w:t></w:r></w:p>';
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $rows
     */
    private function docxKeyValueTable(array $rows, int $indentDxa, bool $boldLabel): string
    {
        $labelW = 2400;
        $colonW = 300;
        $valW = 6900 - $indentDxa;
        $totalW = $labelW + $colonW + $valW;

        $xml = '<w:tbl><w:tblPr><w:tblW w:w="' . $totalW . '" w:type="dxa"/>'
            . ($indentDxa > 0 ? '<w:tblInd w:w="' . $indentDxa . '" w:type="dxa"/>' : '')
            . '<w:tblBorders>'
            . '<w:top w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:left w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:bottom w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:right w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:insideH w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '<w:insideV w:val="none" w:sz="0" w:space="0" w:color="auto"/>'
            . '</w:tblBorders></w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="' . $labelW . '"/><w:gridCol w:w="' . $colonW . '"/><w:gridCol w:w="' . $valW . '"/></w:tblGrid>';

        foreach ($rows as $row) {
            $xml .= '<w:tr>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $labelW . '" w:type="dxa"/></w:tcPr><w:p><w:pPr><w:spacing w:after="40"/></w:pPr>' . $this->docxRun((string) $row[0], $boldLabel, 24) . '</w:p></w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $colonW . '" w:type="dxa"/></w:tcPr><w:p><w:pPr><w:spacing w:after="40"/></w:pPr>' . $this->docxRun(':', $boldLabel, 24) . '</w:p></w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $valW . '" w:type="dxa"/></w:tcPr><w:p><w:pPr><w:spacing w:after="40"/></w:pPr>' . $this->docxRun((string) $row[1], false, 24) . '</w:p></w:tc>'
                . '</w:tr>';
        }

        return $xml . '</w:tbl>';
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, int|float>  $widthsPct
     * @param  array<int, string>  $alignments
     */
    private function docxBorderedTable(
        array $headers,
        array $rows,
        array $widthsPct,
        array $alignments,
        int $totalWidthDxa,
        int $indentDxa
    ): string {
        $sumPct = max(1.0, (float) array_sum($widthsPct));
        $colWidths = [];
        $gridXml = '';
        foreach ($widthsPct as $pct) {
            $w = (int) round(($pct / $sumPct) * $totalWidthDxa);
            $colWidths[] = $w;
            $gridXml .= '<w:gridCol w:w="' . $w . '"/>';
        }

        $fontSz = count($headers) >= 7 ? 20 : 22;

        $xml = '<w:tbl><w:tblPr><w:tblW w:w="' . $totalWidthDxa . '" w:type="dxa"/>'
            . ($indentDxa > 0 ? '<w:tblInd w:w="' . $indentDxa . '" w:type="dxa"/>' : '')
            . '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            . '<w:left w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            . '<w:bottom w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            . '<w:right w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            . '<w:insideH w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            . '<w:insideV w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            . '</w:tblBorders></w:tblPr><w:tblGrid>' . $gridXml . '</w:tblGrid>';

        $xml .= '<w:tr>';
        foreach ($headers as $idx => $hText) {
            $align = $alignments[$idx] ?? 'left';
            $xml .= '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[$idx] . '" w:type="dxa"/>'
                . '<w:shd w:val="clear" w:color="auto" w:fill="F1F5F9"/>'
                . '<w:tcMar><w:top w:w="60" w:type="dxa"/><w:bottom w:w="60" w:type="dxa"/><w:left w:w="80" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tcMar></w:tcPr>'
                . '<w:p><w:pPr><w:jc w:val="' . $align . '"/><w:spacing w:after="20"/></w:pPr>'
                . $this->docxRun((string) $hText, true, $fontSz)
                . '</w:p></w:tc>';
        }
        $xml .= '</w:tr>';

        foreach ($rows as $row) {
            $xml .= '<w:tr>';
            foreach ($row as $idx => $cellText) {
                $align = $alignments[$idx] ?? 'left';
                $xml .= '<w:tc><w:tcPr><w:tcW w:w="' . ($colWidths[$idx] ?? 1000) . '" w:type="dxa"/>'
                    . '<w:tcMar><w:top w:w="60" w:type="dxa"/><w:bottom w:w="60" w:type="dxa"/><w:left w:w="80" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tcMar></w:tcPr>'
                    . '<w:p><w:pPr><w:jc w:val="' . $align . '"/><w:spacing w:after="20"/></w:pPr>'
                    . $this->docxRun((string) $cellText, false, $fontSz)
                    . '</w:p></w:tc>';
            }
            $xml .= '</w:tr>';
        }

        return $xml . '</w:tbl>';
    }

    private function docxImageParagraph(string $relId, int $cx, int $cy, string $descr, int $indentDxa = 0): string
    {
        $docPrId = abs(crc32($relId . $descr)) % 100000 + 1;
        $escDescr = htmlspecialchars($descr, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<w:p><w:pPr>' . ($indentDxa > 0 ? '<w:ind w:left="' . $indentDxa . '"/>' : '') . '<w:spacing w:after="80"/></w:pPr>'
            . '<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
            . '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/>'
            . '<wp:docPr id="' . $docPrId . '" name="' . $escDescr . '"/>'
            . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:nvPicPr><pic:cNvPr id="' . $docPrId . '" name="' . $escDescr . '"/><pic:cNvPicPr/></pic:nvPicPr>'
            . '<pic:blipFill><a:blip r:embed="' . $relId . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm>'
            . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            . '</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';
    }

    /**
     * @param  array<int, array<string, string>>  $mediaFiles
     */
    private function buildDocxContentTypes(array $mediaFiles): string
    {
        $exts = [];
        foreach ($mediaFiles as $m) {
            $exts[$m['ext']] = match ($m['ext']) {
                'png' => 'image/png',
                'gif' => 'image/gif',
                default => 'image/jpeg',
            };
        }

        $imgDefaults = '';
        foreach ($exts as $ext => $mime) {
            $imgDefaults .= '<Default Extension="' . $ext . '" ContentType="' . $mime . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . $imgDefaults
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '</Types>';
    }

    private function buildRootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';
    }

    /**
     * @param  array<int, array<string, string>>  $mediaFiles
     */
    private function buildDocumentRels(array $mediaFiles): string
    {
        $rels = '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        foreach ($mediaFiles as $m) {
            $rels .= '<Relationship Id="' . $m['rid'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="' . $m['target'] . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function buildDocxStyles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal">'
            . '<w:name w:val="Normal"/>'
            . '<w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/><w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr>'
            . '</w:style>'
            . '</w:styles>';
    }

    /**
     * Convert a PNG/JPEG file into flattened RGB baseline JPEG data for PDF embedding.
     *
     * @return array{width: int, height: int, jpeg: string}|null
     */
    private function preparePdfJpeg(string $filePath): ?array
    {
        if (! is_file($filePath) || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $raw = @file_get_contents($filePath);
        if ($raw === false) {
            return null;
        }

        $src = @imagecreatefromstring($raw);
        if ($src === false) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $canvas = imagecreatetruecolor($w, $h);
        if ($canvas === false) {
            imagedestroy($src);

            return null;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopy($canvas, $src, 0, 0, 0, 0, $w, $h);

        ob_start();
        imagejpeg($canvas, null, 92);
        $jpeg = (string) ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($src);

        return $jpeg !== '' ? ['width' => $w, 'height' => $h, 'jpeg' => $jpeg] : null;
    }

    private function normalizeForPdf(string $text): string
    {
        $normalized = str_replace(
            ['—', '–', '•', '…', '“', '”', '‘', '’', "\u{00A0}"],
            ['-', '-', '-', '...', '"', '"', "'", "'", ' '],
            $text
        );
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $normalized);
        $ascii = $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', '', $normalized);

        return preg_replace('/[^\x20-\x7E]/', '', (string) $ascii) ?? '';
    }

    private function measurePdfText(string $text, float $fontSize, bool $bold): float
    {
        $clean = $this->normalizeForPdf($text);
        $sum = 0;
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $code = ord($clean[$i]);
            $sum += self::TIMES_WIDTHS[$code] ?? 500;
        }
        $factor = $bold ? 1.05 : 1.0;

        return ($sum / 1000.0) * $fontSize * $factor;
    }

    /**
     * @return array<int, string>
     */
    private function wrapTextToWidth(string $text, float $maxWidth, float $fontSize, bool $bold): array
    {
        $clean = trim($this->normalizeForPdf($text));
        if ($clean === '') {
            return [''];
        }

        $words = preg_split('/\s+/', $clean) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : "{$current} {$word}";
            if ($this->measurePdfText($candidate, $fontSize, $bold) <= $maxWidth) {
                $current = $candidate;
            } else {
                if ($current !== '') {
                    $lines[] = $current;
                }
                if ($this->measurePdfText($word, $fontSize, $bold) > $maxWidth) {
                    $chunk = '';
                    for ($i = 0; $i < strlen($word); $i++) {
                        $nextChunk = $chunk . $word[$i];
                        if ($chunk !== '' && $this->measurePdfText($nextChunk, $fontSize, $bold) > $maxWidth) {
                            $lines[] = $chunk;
                            $chunk = $word[$i];
                        } else {
                            $chunk = $nextChunk;
                        }
                    }
                    $current = $chunk;
                } else {
                    $current = $word;
                }
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines === [] ? [''] : $lines;
    }

    /**
     * Build a binary PDF document containing the official "Form Riwayat Hidup /
     * Informasi Pribadi Taruna" for a recorded identity.
     */
    public function buildIdentityPdf(Identity $identity, ?string $nit = null): string
    {
        $pageWidth = 595.28;
        $pageHeight = 841.89;
        $marginX = 42.0;
        $contentWidth = $pageWidth - ($marginX * 2.0);
        $topY = 796.0;
        $bottomLimit = 40.0;

        $fontSize = 9.0;
        $lineHeight = 11.2;
        $cellPadX = 5.0;
        $cellPadY = 3.5;

        $pages = [''];
        $pageIndex = 0;
        $y = $topY;

        $append = function (string $cmd) use (&$pages, &$pageIndex): void {
            $pages[$pageIndex] .= $cmd . "\n";
        };

        $newPage = function () use (&$pages, &$pageIndex, &$y, $topY): void {
            $pages[] = '';
            $pageIndex++;
            $y = $topY;
        };

        $ensureSpace = function (float $needed) use (&$y, $bottomLimit, $newPage): void {
            if (($y - $needed) < $bottomLimit) {
                $newPage();
            }
        };

        $drawRect = function (float $x, float $top, float $w, float $h, ?float $fillGray = null) use ($append): void {
            $bottom = $top - $h;
            if ($fillGray !== null) {
                $append(sprintf('q %.2F %.2F %.2F rg %.2F %.2F %.2F %.2F re f Q', $fillGray, $fillGray, $fillGray, $x, $bottom, $w, $h));
            }
            $append(sprintf('q 0.00 0.00 0.00 RG 0.60 w %.2F %.2F %.2F %.2F re S Q', $x, $bottom, $w, $h));
        };

        $drawCheckmark = function (float $cx, float $cy, float $scale = 1.0) use ($append): void {
            $x1 = $cx - (3.6 * $scale);
            $y1 = $cy + (0.4 * $scale);
            $x2 = $cx - (1.0 * $scale);
            $y2 = $cy - (2.8 * $scale);
            $x3 = $cx + (4.2 * $scale);
            $y3 = $cy + (3.8 * $scale);
            $strokeW = 1.15 * $scale;
            $append(sprintf(
                'q 0.05 0.05 0.05 RG %.2F w 1 J 1 j %.2F %.2F m %.2F %.2F l %.2F %.2F l S Q',
                $strokeW,
                $x1,
                $y1,
                $x2,
                $y2,
                $x3,
                $y3
            ));
        };

        $drawTableRow = function (array $cells, float $rowHeight, ?float $fillGray = null) use ($append, $drawRect, $drawCheckmark, &$y, $fontSize, $lineHeight, $cellPadX, $cellPadY): void {
            foreach ($cells as $cell) {
                $x = (float) $cell['x'];
                $w = (float) $cell['w'];
                $drawRect($x, $y, $w, $rowHeight, $fillGray);

                if (! empty($cell['checkmark'])) {
                    $drawCheckmark($x + ($w / 2.0), $y - ($rowHeight / 2.0));
                    continue;
                }

                $lines = $cell['lines'] ?? [];
                $bold = (bool) ($cell['bold'] ?? false);
                $align = (string) ($cell['align'] ?? 'left');
                $cellFontSize = (float) ($cell['fontSize'] ?? $fontSize);

                if ($lines === []) {
                    continue;
                }

                $totalTextHeight = count($lines) * $lineHeight;
                $startBaselineY = count($lines) === 1 && ($cell['valign'] ?? 'top') === 'middle'
                    ? $y - ($rowHeight / 2.0) - ($cellFontSize * 0.32)
                    : $y - $cellPadY - $cellFontSize + 1.0;

                foreach ($lines as $idx => $line) {
                    if ($line === '') {
                        continue;
                    }
                    $ly = $startBaselineY - ($idx * $lineHeight);
                    if ($align === 'center') {
                        $append($this->pdfCenteredText($line, $x, $w, $ly, $cellFontSize, $bold));
                    } else {
                        $append($this->pdfText($line, $x + $cellPadX, $ly, $cellFontSize, $bold));
                    }
                }
            }

            $y -= $rowHeight;
        };

        $computeRowHeight = function (array $cellDefs, float $minHeight = 16.5) use ($fontSize, $lineHeight, $cellPadX, $cellPadY): array {
            $maxLines = 1;
            foreach ($cellDefs as &$cell) {
                if (! empty($cell['checkmark'])) {
                    $cell['lines'] = [];
                    continue;
                }
                $w = (float) $cell['w'] - ($cellPadX * 2.0);
                $text = (string) ($cell['text'] ?? '');
                $bold = (bool) ($cell['bold'] ?? false);
                $cellFontSize = (float) ($cell['fontSize'] ?? $fontSize);
                $lines = $this->wrapTextToWidth($text, max(10.0, $w), $cellFontSize, $bold);
                $cell['lines'] = $lines;
                $maxLines = max($maxLines, count($lines));
            }
            unset($cell);

            $height = max($minHeight, ($maxLines * $lineHeight) + ($cellPadY * 2.0) - 1.5);

            return [$cellDefs, $height];
        };

        // Centered Title Header
        $append($this->pdfCenteredText('FORM RIWAYAT HIDUP', $marginX, $contentWidth, $y, 11.5, true));
        $y -= 14.0;
        $append($this->pdfCenteredText('INFORMASI PRIBADI TARUNA', $marginX, $contentWidth, $y, 11.5, true));
        $y -= 14.0;

        // Birth Place & Date
        $birthParts = array_filter([
            trim((string) ($identity->birth_place ?? '')),
            $identity->birth_date?->format('d M Y'),
        ], fn (?string $part): bool => $part !== null && $part !== '');
        $birthDisplay = $birthParts !== [] ? implode(', ', $birthParts) : '-';

        $orDash = static function (?string $value): string {
            $trimmed = trim((string) $value);

            return $trimmed !== '' ? $trimmed : '-';
        };

        // Section 1: DATA DIRI
        [$bannerCells, $bannerH] = $computeRowHeight([[
            'x' => $marginX,
            'w' => $contentWidth,
            'text' => 'DATA DIRI',
            'bold' => true,
            'align' => 'center',
            'valign' => 'middle',
            'fontSize' => 9.5,
        ]], 17.5);
        $ensureSpace($bannerH);
        $drawTableRow($bannerCells, $bannerH, 0.90);

        $c1W = 108.0;
        $c2W = 148.0;
        $c3W = 76.0;
        $c4W = $contentWidth - $c1W - $c2W - $c3W;

        $dataDiriRows = [
            ['1.  Nama Lengkap', $orDash($identity->full_name), '7.  Alamat', $orDash($identity->address)],
            ['2.  Nama Cover', $orDash($identity->cover_name), '8.  Nomor WA', $orDash($identity->whatsapp_number)],
            ['3.  Tempat, Tgl. Lahir', $birthDisplay, '9.  E-mail', $orDash($identity->email)],
            ['4.  Jenis Kelamin', $orDash($identity->gender), '10. Prodi', $orDash($identity->prodi)],
            ['5.  Agama', $orDash($identity->religion), '11. Tingkat', $orDash($identity->tingkat)],
            ['6.  Suku Bangsa', $orDash($identity->ethnicity), '12. NIT', $orDash($nit)],
        ];

        foreach ($dataDiriRows as $row) {
            [$cells, $h] = $computeRowHeight([
                ['x' => $marginX, 'w' => $c1W, 'text' => $row[0], 'valign' => 'middle'],
                ['x' => $marginX + $c1W, 'w' => $c2W, 'text' => $row[1], 'valign' => 'middle'],
                ['x' => $marginX + $c1W + $c2W, 'w' => $c3W, 'text' => $row[2], 'valign' => 'middle'],
                ['x' => $marginX + $c1W + $c2W + $c3W, 'w' => $c4W, 'text' => $row[3], 'valign' => 'middle'],
            ], 16.5);
            $ensureSpace($h);
            $drawTableRow($cells, $h);
        }

        // Sibling statement
        $y -= 13.0;
        $childOrder = $identity->child_order !== null ? (string) $identity->child_order : '-';
        $totalSiblings = $identity->total_siblings !== null ? (string) $identity->total_siblings : '-';
        $ensureSpace(18.0);
        $append($this->pdfText(
            "Saya adalah anak ke {$childOrder} dari {$totalSiblings} bersaudara.",
            $marginX,
            $y,
            9.5,
            false
        ));
        $y -= 9.0;

        // Section 2: RIWAYAT PENDIDIKAN
        $eduWidths = [30.0, 72.0, 249.28, 80.0, 80.0];
        $eduX = [
            $marginX,
            $marginX + $eduWidths[0],
            $marginX + $eduWidths[0] + $eduWidths[1],
            $marginX + $eduWidths[0] + $eduWidths[1] + $eduWidths[2],
            $marginX + $eduWidths[0] + $eduWidths[1] + $eduWidths[2] + $eduWidths[3],
        ];

        [$eduBanner, $eduBannerH] = $computeRowHeight([[
            'x' => $marginX,
            'w' => $contentWidth,
            'text' => 'RIWAYAT PENDIDIKAN',
            'bold' => true,
            'align' => 'center',
            'valign' => 'middle',
            'fontSize' => 9.5,
        ]], 17.5);
        [$eduHeader, $eduHeaderH] = $computeRowHeight([
            ['x' => $eduX[0], 'w' => $eduWidths[0], 'text' => 'No.', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $eduX[1], 'w' => $eduWidths[1], 'text' => 'Jenjang', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $eduX[2], 'w' => $eduWidths[2], 'text' => 'Nama Lembaga Pendidikan', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $eduX[3], 'w' => $eduWidths[3], 'text' => 'Tahun Masuk', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $eduX[4], 'w' => $eduWidths[4], 'text' => 'Tahun Lulus', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
        ], 17.0);
        $ensureSpace($eduBannerH + $eduHeaderH + 17.0);
        $drawTableRow($eduBanner, $eduBannerH, 0.90);
        $drawTableRow($eduHeader, $eduHeaderH, 0.90);

        $educations = collect($identity->educations ?? [])
            ->filter(fn (mixed $item): bool => is_array($item))
            ->values();

        if ($educations->isEmpty()) {
            $educations = collect([
                ['level' => 'SD', 'institution' => '-', 'entry_year' => '-', 'graduation_year' => '-'],
                ['level' => 'SMP', 'institution' => '-', 'entry_year' => '-', 'graduation_year' => '-'],
                ['level' => 'SMA', 'institution' => '-', 'entry_year' => '-', 'graduation_year' => '-'],
            ]);
        }

        foreach ($educations as $idx => $edu) {
            [$cells, $h] = $computeRowHeight([
                ['x' => $eduX[0], 'w' => $eduWidths[0], 'text' => ($idx + 1) . '.', 'align' => 'center', 'valign' => 'middle'],
                ['x' => $eduX[1], 'w' => $eduWidths[1], 'text' => $orDash((string) ($edu['level'] ?? '')), 'valign' => 'middle'],
                ['x' => $eduX[2], 'w' => $eduWidths[2], 'text' => $orDash((string) ($edu['institution'] ?? '')), 'valign' => 'middle'],
                ['x' => $eduX[3], 'w' => $eduWidths[3], 'text' => $orDash((string) ($edu['entry_year'] ?? '')), 'align' => 'center', 'valign' => 'middle'],
                ['x' => $eduX[4], 'w' => $eduWidths[4], 'text' => $orDash((string) ($edu['graduation_year'] ?? '')), 'align' => 'center', 'valign' => 'middle'],
            ], 16.5);
            if (($y - $h) < $bottomLimit) {
                $newPage();
                $drawTableRow($eduHeader, $eduHeaderH, 0.90);
            }
            $drawTableRow($cells, $h);
        }

        $y -= 9.0;

        // Section 3: IDENTITAS KELUARGA
        $famWidths = [115.28, 198.0, 198.0];
        $famX = [$marginX, $marginX + $famWidths[0], $marginX + $famWidths[0] + $famWidths[1]];

        [$famBanner, $famBannerH] = $computeRowHeight([[
            'x' => $marginX,
            'w' => $contentWidth,
            'text' => 'IDENTITAS KELUARGA',
            'bold' => true,
            'align' => 'center',
            'valign' => 'middle',
            'fontSize' => 9.5,
        ]], 17.5);
        [$famHeader, $famHeaderH] = $computeRowHeight([
            ['x' => $famX[0], 'w' => $famWidths[0], 'text' => 'Data Keluarga', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $famX[1], 'w' => $famWidths[1], 'text' => 'Ayah', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $famX[2], 'w' => $famWidths[2], 'text' => 'Ibu', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
        ], 17.0);
        $ensureSpace($famBannerH + $famHeaderH + 17.0);
        $drawTableRow($famBanner, $famBannerH, 0.90);
        $drawTableRow($famHeader, $famHeaderH, 0.90);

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

        foreach ($familyRows as [$label, $fatherVal, $motherVal]) {
            [$cells, $h] = $computeRowHeight([
                ['x' => $famX[0], 'w' => $famWidths[0], 'text' => $label, 'valign' => 'middle'],
                ['x' => $famX[1], 'w' => $famWidths[1], 'text' => $orDash($fatherVal !== null ? (string) $fatherVal : ''), 'valign' => 'middle'],
                ['x' => $famX[2], 'w' => $famWidths[2], 'text' => $orDash($motherVal !== null ? (string) $motherVal : ''), 'valign' => 'middle'],
            ], 16.5);
            if (($y - $h) < $bottomLimit) {
                $newPage();
                $drawTableRow($famHeader, $famHeaderH, 0.90);
            }
            $drawTableRow($cells, $h);
        }

        $y -= 9.0;

        // Section 4: RIWAYAT KESEHATAN FISIK DAN PSIKOLOGIS
        $hlWidths = [68.0, 26.0, 186.0, 36.0, 32.0, 163.28];
        $hlX = [
            $marginX,
            $marginX + $hlWidths[0],
            $marginX + $hlWidths[0] + $hlWidths[1],
            $marginX + $hlWidths[0] + $hlWidths[1] + $hlWidths[2],
            $marginX + $hlWidths[0] + $hlWidths[1] + $hlWidths[2] + $hlWidths[3],
            $marginX + $hlWidths[0] + $hlWidths[1] + $hlWidths[2] + $hlWidths[3] + $hlWidths[4],
        ];

        [$hlBanner, $hlBannerH] = $computeRowHeight([[
            'x' => $marginX,
            'w' => $contentWidth,
            'text' => 'RIWAYAT KESEHATAN FISIK DAN PSIKOLOGIS',
            'bold' => true,
            'align' => 'center',
            'valign' => 'middle',
            'fontSize' => 9.5,
        ]], 17.5);
        [$hlHeader, $hlHeaderH] = $computeRowHeight([
            ['x' => $hlX[0], 'w' => $hlWidths[0], 'text' => 'Aspek', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $hlX[1], 'w' => $hlWidths[1], 'text' => 'No.', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $hlX[2], 'w' => $hlWidths[2], 'text' => 'Pertanyaan', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $hlX[3], 'w' => $hlWidths[3], 'text' => 'Tidak', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $hlX[4], 'w' => $hlWidths[4], 'text' => 'Ya', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
            ['x' => $hlX[5], 'w' => $hlWidths[5], 'text' => 'Keterangan (bila Ya)', 'bold' => true, 'align' => 'center', 'valign' => 'middle'],
        ], 17.0);

        $ensureSpace($hlBannerH + $hlHeaderH + 22.0);
        $drawTableRow($hlBanner, $hlBannerH, 0.90);
        $drawTableRow($hlHeader, $hlHeaderH, 0.90);

        $normalizedHealth = Identity::normalizeHealthHistory($identity->health_history);
        $groupedQuestions = [];
        foreach (Identity::HEALTH_HISTORY_QUESTIONS as $key => $meta) {
            $aspect = (string) ($meta['aspect'] ?? 'Fisik');
            $groupedQuestions[$aspect][] = [
                'key' => $key,
                'number' => (int) ($meta['no'] ?? 0),
                'question' => (string) ($meta['question'] ?? ''),
            ];
        }

        foreach ($groupedQuestions as $aspect => $questions) {
            $groupTopY = $y;
            $groupHeight = 0.0;

            foreach ($questions as $qMeta) {
                $entry = $normalizedHealth[$qMeta['key']] ?? ['answer' => null, 'notes' => null];
                $answer = (string) ($entry['answer'] ?? '');
                $note = $answer === 'Ya'
                    ? $orDash((string) ($entry['notes'] ?? ''))
                    : trim((string) ($entry['notes'] ?? ''));

                [$cells, $h] = $computeRowHeight([
                    ['x' => $hlX[1], 'w' => $hlWidths[1], 'text' => $qMeta['number'] . '.', 'align' => 'center', 'valign' => 'middle'],
                    ['x' => $hlX[2], 'w' => $hlWidths[2], 'text' => $qMeta['question'], 'valign' => 'middle'],
                    ['x' => $hlX[3], 'w' => $hlWidths[3], 'checkmark' => ($answer === 'Tidak')],
                    ['x' => $hlX[4], 'w' => $hlWidths[4], 'checkmark' => ($answer === 'Ya')],
                    ['x' => $hlX[5], 'w' => $hlWidths[5], 'text' => $note, 'valign' => 'middle'],
                ], 16.5);

                if (($y - $h) < ($bottomLimit + 18.0)) {
                    if ($groupHeight > 0.0) {
                        $drawRect($hlX[0], $groupTopY, $hlWidths[0], $groupHeight);
                        $midY = $groupTopY - ($groupHeight / 2.0) - ($fontSize * 0.32);
                        $append($this->pdfCenteredText($aspect, $hlX[0], $hlWidths[0], $midY, $fontSize, true));
                    }
                    $newPage();
                    $drawTableRow($hlHeader, $hlHeaderH, 0.90);
                    $groupTopY = $y;
                    $groupHeight = 0.0;
                }

                $drawTableRow($cells, $h);
                $groupHeight += $h;
            }

            if ($groupHeight > 0.0) {
                $drawRect($hlX[0], $groupTopY, $hlWidths[0], $groupHeight);
                $midY = $groupTopY - ($groupHeight / 2.0) - ($fontSize * 0.32);
                $append($this->pdfCenteredText($aspect, $hlX[0], $hlWidths[0], $midY, $fontSize, true));
            }
        }

        // Italic Footer Note with vector checkmark
        $y -= 13.0;
        $ensureSpace(16.0);
        $prefixNote = 'Beri tanda centang (';
        $suffixNote = ') pada kolom Tidak atau Ya; bila Ya, jelaskan singkat.';
        $noteSize = 9.0;
        $prefixWidth = $this->measurePdfText($prefixNote, $noteSize, false);
        $checkGap = 11.0;

        $append($this->pdfText($prefixNote, $marginX, $y, $noteSize, false, true));
        $drawCheckmark($marginX + $prefixWidth + ($checkGap / 2.0), $y + 2.8, 0.85);
        $append($this->pdfText($suffixNote, $marginX + $prefixWidth + $checkGap, $y, $noteSize, false, true));

        return $this->compilePdfDocument($pages, [], $pageWidth, $pageHeight);
    }

    private function pdfEscape(string $text): string
    {
        $ascii = $this->normalizeForPdf($text);

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    private function pdfText(string $text, float $x, float $y, float $size, bool $bold, bool $italic = false): string
    {
        $font = $bold ? '/F2' : ($italic ? '/F3' : '/F1');

        return sprintf('BT %s %.2F Tf %.2F %.2F Td (%s) Tj ET', $font, $size, $x, $y, $this->pdfEscape($text));
    }

    private function pdfCenteredText(string $text, float $boxX, float $boxW, float $y, float $size, bool $bold): string
    {
        $tw = $this->measurePdfText($text, $size, $bold);
        $x = $boxX + max(0.0, ($boxW - $tw) / 2.0);

        return $this->pdfText($text, $x, $y, $size, $bold);
    }

    /**
     * Compile PDF 1.4 objects, xref table, and trailer.
     *
     * @param  array<int, string>  $pagesContent
     * @param  array<string, array{width: int, height: int, jpeg: string}>  $images
     */
    private function compilePdfDocument(array $pagesContent, array $images, float $pageWidth, float $pageHeight): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = ''; // Placeholder for /Pages
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic /Encoding /WinAnsiEncoding >>';

        $nextObj = 6;
        $xObjectEntries = [];
        foreach ($images as $alias => $img) {
            $objId = $nextObj++;
            $len = strlen($img['jpeg']);
            $objects[$objId] = "<< /Type /XObject /Subtype /Image /Width {$img['width']} /Height {$img['height']} "
                . "/ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length {$len} >>\n"
                . "stream\n{$img['jpeg']}\nendstream";
            $xObjectEntries[] = "{$alias} {$objId} 0 R";
        }

        $xObjDict = $xObjectEntries !== [] ? ' /XObject << ' . implode(' ', $xObjectEntries) . ' >>' : '';
        $resources = "<< /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >>{$xObjDict} >>";

        $pageRefs = [];
        foreach ($pagesContent as $stream) {
            $contentId = $nextObj++;
            $pageId = $nextObj++;
            $len = strlen($stream);
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}\nendstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 "
                . sprintf('%.2F %.2F', $pageWidth, $pageHeight)
                . '] /CropBox [0 0 '
                . sprintf('%.2F %.2F', $pageWidth, $pageHeight)
                . "] /Resources {$resources} /Contents {$contentId} 0 R >>";
            $pageRefs[] = "{$pageId} 0 R";
        }

        $count = count($pageRefs);
        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageRefs) . "] /Count {$count} >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $total = count($objects) + 1;
        $pdf .= "xref\n0 {$total}\n0000000000 65535 f \n";
        for ($i = 1; $i < $total; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$total} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}
