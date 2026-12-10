<?php

namespace Tests\Feature;

use App\Enums\CaseCategory;
use App\Enums\CaseSeverity;
use App\Enums\CaseStatus;
use App\Enums\UserRole;
use App\Models\CaseStatusItem;
use App\Models\CounselingRecord;
use App\Models\CounselingSchedule;
use App\Models\Identity;
use App\Models\ProdiItem;
use App\Models\PsychologistItem;
use App\Models\ReportPrintLog;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CounselingRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_counseling_records_and_monthly_summary(): void
    {
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);

        $record = CounselingRecord::factory()->create([
            'student_name' => 'Aditya Pratama Putra',
            'case_title' => 'Konseling Rahasia Medis',
            'counseling_summary' => 'Ringkasan sangat rahasia',
            'case_category' => CaseCategory::Kehadiran->value,
            'incident_date' => '2026-11-01',
            'counseling_date' => '2026-11-02',
        ]);

        // Psikologi sees counseling cases on dashboard and index without Tanggal Kejadian
        $this->actingAs($psikologi)
            ->get(route('bk.dashboard'))
            ->assertStatus(200)
            ->assertSee('Aditya Pratama Putra')
            ->assertDontSee('Tgl Kejadian');

        $this->actingAs($psikologi)
            ->get(route('bk.index'))
            ->assertStatus(200)
            ->assertSee('Aditya Pratama Putra')
            ->assertSee(CaseCategory::Kehadiran->value)
            ->assertSee(route('bk.destroy', $record), false)
            ->assertSee('Hapus')
            ->assertDontSee('Tgl Kejadian');

        $this->actingAs($psikologi)
            ->get(route('bk.show', $record))
            ->assertOk()
            ->assertSee('Psikolog:')
            ->assertDontSee('Psikolog Pendamping:');

        // SuperAdmin is restored to full access across dashboard and cases
        $this->actingAs($superAdmin)
            ->get(route('bk.dashboard'))
            ->assertOk()
            ->assertSee('Aditya Pratama Putra')
            ->assertSee('Konseling Rahasia Medis');

        $this->actingAs($superAdmin)
            ->get(route('bk.index'))
            ->assertOk()
            ->assertSee(route('bk.destroy', $record), false)
            ->assertSee('Hapus');
        $this->actingAs($superAdmin)->get(route('bk.show', $record))->assertOk();

        // Staff & Kepala Unit Bimbingan Konseling MUST NOT see confidential case details
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        foreach ([$staff, $atasan] as $restrictedUser) {
            $this->actingAs($restrictedUser)
                ->get(route('bk.dashboard'))
                ->assertOk()
                ->assertDontSee('Aditya Pratama Putra')
                ->assertDontSee('Konseling Rahasia Medis')
                ->assertDontSee('Ringkasan sangat rahasia');

            $this->actingAs($restrictedUser)->get(route('bk.index'))->assertForbidden();
            $this->actingAs($restrictedUser)->get(route('bk.show', $record))->assertForbidden();
        }
    }

    public function test_can_create_new_counseling_record(): void
    {
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);

        $payload = [
            'student_name' => 'Siti Aisyah',
            'student_id_number' => '25109901',
            'student_class' => 'Agen',
            'student_grade' => 'Muda',
            'gender' => 'P',
            'homeroom_teacher' => 'Taruna',
            'parent_contact' => '0812-1111-2222',
            'case_category' => CaseCategory::Akademik->value,
            'case_title' => 'Kesulitan adaptasi materi Matematika Peminatan',
            'problem_description' => 'Siswa mengalami kesulitan memahami konsep dasar trigonometri.',
            'severity' => CaseSeverity::Medium->value,
            'handling_action' => 'Konseling belajar individual dan pemberian modul pendamping.',
            'follow_up' => 'Koordinasi dengan guru mata pelajaran dan evaluasi pekan depan.',
            'status' => CaseStatus::Monitoring->value,
            'counseling_date' => '2026-11-02',
            'counseling_summary' => 'Siswa menyusun jadwal belajar harian dan siap mengikuti klinik akademik.',
            'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
        ];

        $response = $this->actingAs($psikologi)->post(route('bk.store'), $payload);

        $record = CounselingRecord::where('student_id_number', '25109901')->first();
        $this->assertNotNull($record);
        $response->assertRedirect(route('bk.show', $record));

        $this->assertDatabaseHas('counseling_records', [
            'student_name' => 'Siti Aisyah',
            'student_class' => 'Agen',
            'student_grade' => 'Muda',
            'homeroom_teacher' => 'Taruna',
            'case_category' => CaseCategory::Akademik->value,
            'handling_action' => 'Konseling belajar individual dan pemberian modul pendamping.',
            'counseling_summary' => 'Siswa menyusun jadwal belajar harian dan siap mengikuti klinik akademik.',
        ]);
    }

    public function test_pegawai_record_does_not_require_prodi_and_tingkat(): void
    {
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);

        $payload = [
            'student_name' => 'Drs. Hendro Wibowo',
            'student_id_number' => '198005122005011002',
            'student_class' => null,
            'student_grade' => null,
            'gender' => 'L',
            'homeroom_teacher' => 'Pegawai',
            'parent_contact' => '0812-9988-7766',
            'case_category' => CaseCategory::Karier->value,
            'case_title' => 'Konseling Pengembangan Karier Pegawai',
            'problem_description' => 'Konsultasi berkala terkait rencana tugas belajar dan sertifikasi.',
            'severity' => CaseSeverity::Low->value,
            'handling_action' => 'Asesmen kompetensi dan penyusunan peta karier.',
            'follow_up' => 'Koordinasi dengan biro SDM.',
            'status' => CaseStatus::Resolved->value,
            'counseling_date' => '2026-11-03',
            'counseling_summary' => 'Pegawai menyepakati target pengembangan kompetensi tahunan.',
            'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
        ];

        $response = $this->actingAs($psikologi)->post(route('bk.store'), $payload);

        $record = CounselingRecord::where('student_id_number', '198005122005011002')->first();
        $this->assertNotNull($record);
        $response->assertRedirect(route('bk.show', $record));

        $this->assertDatabaseHas('counseling_records', [
            'student_name' => 'Drs. Hendro Wibowo',
            'homeroom_teacher' => 'Pegawai',
            'student_class' => null,
            'student_grade' => null,
        ]);
    }

    public function test_taruna_record_requires_prodi_and_tingkat(): void
    {
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);

        // Attempt without prodi and tingkat when jabatan is Taruna
        $payload = [
            'student_name' => 'Taruna Baru',
            'student_id_number' => '25109999',
            'student_class' => null,
            'student_grade' => null,
            'gender' => 'L',
            'homeroom_teacher' => 'Taruna',
            'case_category' => CaseCategory::Kedisiplinan->value,
            'case_title' => 'Terlambat apel',
            'problem_description' => 'Deskripsi',
            'severity' => CaseSeverity::Low->value,
            'handling_action' => 'Penanganan',
            'status' => CaseStatus::Monitoring->value,
            'counseling_date' => '2026-11-03',
            'counseling_summary' => 'Rangkuman',
            'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
        ];

        $response = $this->actingAs($psikologi)->post(route('bk.store'), $payload);
        $response->assertSessionHasErrors(['student_class', 'student_grade']);
    }

    public function test_can_search_by_name_category_date_and_month(): void
    {
        $user = User::factory()->create(['role' => UserRole::Psikologi->value]);

        CounselingRecord::factory()->create([
            'student_name' => 'Bima Sakti',
            'case_category' => CaseCategory::Kedisiplinan->value,
            'incident_date' => '2026-11-02',
            'counseling_date' => '2026-11-02',
        ]);

        CounselingRecord::factory()->create([
            'student_name' => 'Citra Kirana',
            'case_category' => CaseCategory::Karier->value,
            'incident_date' => '2026-10-15',
            'counseling_date' => '2026-10-16',
        ]);

        // Search by name
        $this->actingAs($user)
            ->get(route('bk.index', ['search' => 'Bima']))
            ->assertOk()
            ->assertSee('Bima Sakti')
            ->assertDontSee('Citra Kirana');

        // Filter by category
        $this->actingAs($user)
            ->get(route('bk.index', ['category' => CaseCategory::Karier->value]))
            ->assertOk()
            ->assertSee('Citra Kirana')
            ->assertDontSee('Bima Sakti');

        // Filter by specific date
        $this->actingAs($user)
            ->get(route('bk.index', ['date' => '2026-11-02']))
            ->assertOk()
            ->assertSee('Bima Sakti')
            ->assertDontSee('Citra Kirana');

        // Filter by month
        $this->actingAs($user)
            ->get(route('bk.index', ['month' => '2026-10']))
            ->assertOk()
            ->assertSee('Citra Kirana')
            ->assertDontSee('Bima Sakti');
    }

    public function test_monthly_report_calculates_total_cases_and_problem_variety(): void
    {
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        CounselingRecord::factory()->count(2)->create([
            'case_category' => CaseCategory::Kedisiplinan->value,
            'incident_date' => '2026-11-01',
            'counseling_date' => '2026-11-02',
            'status' => CaseStatus::Resolved->value,
        ]);

        CounselingRecord::factory()->create([
            'student_name' => 'Rahasia Konseli',
            'case_title' => 'Detail Rahasia Perundungan',
            'case_category' => CaseCategory::SosialPerundungan->value,
            'incident_date' => '2026-11-02',
            'counseling_date' => '2026-11-02',
            'status' => CaseStatus::Monitoring->value,
        ]);

        CounselingRecord::factory()->create([
            'student_name' => 'Siswa Bulan Lalu',
            'case_category' => CaseCategory::Akademik->value,
            'incident_date' => '2026-10-10',
            'counseling_date' => '2026-10-11',
        ]);

        $response = $this->actingAs($psikologi)->get(route('bk.report', ['month' => '2026-11']));

        $response->assertOk()
            ->assertSee('Rahasia Konseli')
            ->assertDontSee('Tanggal Kejadian');
        $response->assertViewHas('reportSummary', function (array $summary): bool {
            return $summary['total_cases'] === 3
                && $summary['active_categories_count'] === 2
                && $summary['resolved_count'] === 2
                && $summary['monitoring_count'] === 1;
        });

        $csvResponse = $this->actingAs($psikologi)->get(route('bk.report.csv', ['month' => '2026-11']));
        $csvResponse->assertOk();

        // Kepala Unit Bimbingan Konseling only sees aggregate summary on report, never case details or CSV export
        $this->actingAs($atasan)
            ->get(route('bk.report', ['month' => '2026-11']))
            ->assertOk()
            ->assertDontSee('Rahasia Konseli')
            ->assertDontSee('Detail Rahasia Perundungan');
        $this->actingAs($atasan)->get(route('bk.report.csv', ['month' => '2026-11']))->assertForbidden();
    }

    public function test_role_based_access_control_matches_requirements(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);
        $record = CounselingRecord::factory()->create();

        // 1. Super Admin has full access across all features, cases, prints, masters, and accounts
        $this->actingAs($superAdmin)->get(route('bk.identitas'))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.report'))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.report.print'))->assertOk();
        $this->actingAs($superAdmin)->get(route('users.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('categories.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.create'))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.show', $record))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.edit', $record))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.print', $record))->assertOk();
        $this->actingAs($superAdmin)->postJson(route('bk.print.store', $record))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.report.csv'))->assertOk();

        // 2. Psikologi can manage cases, case sheets, periodic reports & categories (not user accounts)
        $this->actingAs($psikologi)->get(route('bk.identitas'))->assertOk();
        $this->actingAs($psikologi)->get(route('bk.index'))->assertOk();
        $this->actingAs($psikologi)->get(route('bk.create'))->assertOk();
        $this->actingAs($psikologi)->get(route('bk.show', $record))->assertOk();
        $this->actingAs($psikologi)->get(route('bk.edit', $record))->assertOk();
        $this->actingAs($psikologi)->get(route('bk.print', $record))->assertOk();
        $this->actingAs($psikologi)->get(route('bk.report'))->assertOk();
        $this->actingAs($psikologi)->get(route('bk.report.csv'))->assertOk();
        $this->actingAs($psikologi)->get(route('users.index'))->assertForbidden();

        // 3. Staff can input new counseling cases, manage Identitas & view aggregate reports,
        //    but CANNOT view back ANY case overview or detail (not even the record Staff just created)
        $this->actingAs($staff)->get(route('bk.identitas'))->assertOk();
        $this->actingAs($staff)
            ->get(route('bk.create'))
            ->assertOk()
            ->assertSee('Kembali ke Dashboard')
            ->assertDontSee('Lihat Rekap Kasus');

        $staffStoreResponse = $this->actingAs($staff)->post(route('bk.store'), [
            'student_name' => 'Taruna Diinput Staff',
            'student_id_number' => '99887766',
            'student_class' => 'Siber',
            'student_grade' => 'Muda',
            'gender' => 'L',
            'homeroom_teacher' => 'Taruna',
            'case_category' => CaseCategory::Akademik->value,
            'case_title' => 'Kasus Rahasia Input Staff',
            'problem_description' => 'Deskripsi Masalah Diinput Staff',
            'severity' => CaseSeverity::Medium->value,
            'handling_action' => 'Penanganan Awal Diinput Staff',
            'follow_up' => 'Rencana Lanjutan Diinput Staff',
            'status' => CaseStatus::Monitoring->value,
            'counseling_date' => '2026-11-18',
            'counseling_summary' => 'Kesimpulan Rahasia Input Staff',
            'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
        ]);
        $staffStoreResponse->assertRedirect(route('bk.create'));
        $staffStoreResponse->assertSessionHas('success');
        $this->assertStringNotContainsString('Taruna Diinput Staff', (string) session('success'));

        $staffCreatedRecord = CounselingRecord::where('student_id_number', '99887766')->firstOrFail();

        $this->actingAs($staff)->get(route('bk.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('bk.show', $record))->assertForbidden();
        $this->actingAs($staff)->get(route('bk.show', $staffCreatedRecord))->assertForbidden();
        $this->actingAs($staff)->get(route('bk.edit', $staffCreatedRecord))->assertForbidden();
        $this->actingAs($staff)->get(route('bk.print', $staffCreatedRecord))->assertForbidden();
        $this->actingAs($staff)->get(route('bk.download', $staffCreatedRecord))->assertForbidden();
        $this->actingAs($staff)->get(route('bk.report.csv'))->assertForbidden();
        $this->actingAs($staff)->get(route('users.index'))->assertForbidden();

        $this->actingAs($staff)
            ->get(route('bk.dashboard'))
            ->assertOk()
            ->assertSee('Catat Kasus Baru')
            ->assertDontSee('Taruna Diinput Staff')
            ->assertDontSee('Kasus Rahasia Input Staff')
            ->assertDontSee('Kesimpulan Rahasia Input Staff');

        $this->actingAs($staff)
            ->get(route('bk.report'))
            ->assertOk()
            ->assertDontSee($record->student_name)
            ->assertDontSee($record->case_title)
            ->assertDontSee($record->counseling_summary)
            ->assertDontSee('Taruna Diinput Staff')
            ->assertDontSee('Kasus Rahasia Input Staff')
            ->assertDontSee('Contoh Kasus Periode Ini')
            ->assertDontSee('Daftar Rincian Kasus');

        $this->actingAs($staff)
            ->get(route('bk.report.print'))
            ->assertOk()
            ->assertDontSee($record->student_name)
            ->assertDontSee($record->case_title)
            ->assertDontSee($record->counseling_summary)
            ->assertDontSee('Taruna Diinput Staff')
            ->assertDontSee('Daftar Rincian Kasus');

        // 4. Kepala Unit Bimbingan Konseling can ONLY access general aggregate report, NEVER cases or print
        $this->actingAs($atasan)->get(route('bk.report'))->assertOk();
        $this->actingAs($atasan)->get(route('bk.index'))->assertForbidden();
        $this->actingAs($atasan)->get(route('bk.show', $record))->assertForbidden();
        $this->actingAs($atasan)->get(route('bk.print', $record))->assertForbidden();
        $this->actingAs($atasan)->get(route('bk.report.csv'))->assertForbidden();
        $this->actingAs($atasan)->get(route('bk.identitas'))->assertForbidden();
        $this->actingAs($atasan)->get(route('bk.create'))->assertForbidden();
        $this->actingAs($atasan)->get(route('users.index'))->assertForbidden();
    }

    public function test_admin_can_manage_case_categories_and_sync_existing_cases(): void
    {
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);

        // Create a new category
        $this->actingAs($psikologi)
            ->post(route('categories.store'), [
                'name' => 'Kesehatan Mental & Emosi',
                'color' => 'teal',
                'description' => 'Konseling kesehatan mental dan manajemen stres siswa',
            ])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('case_categories', [
            'name' => 'Kesehatan Mental & Emosi',
            'color' => 'teal',
        ]);

        // Create a record using the new custom category
        $record = CounselingRecord::factory()->create([
            'case_category' => 'Kesehatan Mental & Emosi',
        ]);

        $category = \App\Models\CaseCategoryItem::where('name', 'Kesehatan Mental & Emosi')->firstOrFail();

        $this->actingAs($psikologi)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee(route('categories.edit', $category), false)
            ->assertSee('Edit');

        $this->actingAs($psikologi)
            ->get(route('categories.edit', $category))
            ->assertOk()
            ->assertSee('Edit Kategori Case')
            ->assertSee('Kesehatan Mental & Emosi')
            ->assertSee(route('categories.update', $category), false);

        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $this->actingAs($staff)
            ->get(route('categories.edit', $category))
            ->assertForbidden();

        // Rename the category and verify existing record is automatically synchronized
        $this->actingAs($psikologi)
            ->put(route('categories.update', $category), [
                'name' => 'Psikologis & Kesehatan Mental',
                'color' => 'purple',
                'description' => 'Diperbarui',
            ])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('counseling_records', [
            'id' => $record->id,
            'case_category' => 'Psikologis & Kesehatan Mental',
        ]);
    }

    public function test_segmented_identity_can_be_created_viewed_updated_and_deleted(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        // Atasan cannot access identitas page
        $this->actingAs($atasan)->get(route('bk.identitas'))->assertForbidden();

        // Validation: child_order cannot exceed total_siblings
        $this->actingAs($staff)
            ->post(route('bk.identitas.store'), [
                'full_name' => 'Uji Urutan Anak',
                'gender' => 'Laki-laki',
                'child_order' => 4,
                'total_siblings' => 2,
            ])
            ->assertSessionHasErrors(['child_order']);

        // Create full 4-segment identity
        $payload = [
            'full_name' => 'Bayu Segara',
            'cover_name' => 'Elang Biru',
            'birth_place' => 'Bandung',
            'birth_date' => '2004-03-10',
            'gender' => 'Laki-laki',
            'religion' => 'Islam',
            'ethnicity' => 'Sunda',
            'address' => 'Jl. Dago No. 10, Bandung',
            'whatsapp_number' => '081299001122',
            'email' => 'bayu.segara@example.com',
            'prodi' => 'Siber',
            'tingkat' => 'Madya',
            'father_name' => 'Bpk. Gunawan',
            'father_age' => 55,
            'father_education' => 'D4 / S1',
            'father_religion' => 'Islam',
            'father_ethnicity' => 'Sunda',
            'father_occupation' => 'PNS',
            'father_marriage_order' => 1,
            'father_children_count' => 2,
            'father_address' => 'Jl. Dago No. 10, Bandung',
            'mother_name' => 'Ibu Kartini',
            'mother_age' => 51,
            'mother_education' => 'SMA / SMK / Sederajat',
            'mother_religion' => 'Islam',
            'mother_ethnicity' => 'Jawa',
            'mother_occupation' => 'Ibu Rumah Tangga',
            'mother_marriage_order' => 1,
            'mother_children_count' => 2,
            'mother_address' => 'Jl. Dago No. 10, Bandung',
            'child_order' => 1,
            'total_siblings' => 2,
            'siblings' => [
                [
                    'name' => 'Bayu Segara',
                    'gender' => 'Laki-laki',
                    'age' => 22,
                    'education' => 'SMA / SMK / Sederajat',
                    'religion' => 'Islam',
                    'ethnicity' => 'Sunda',
                    'occupation' => 'Taruna',
                    'sibling_status' => 'Diri Sendiri',
                    'address' => 'Asrama',
                    'notes' => 'Anak ke-1',
                ],
                [
                    'name' => 'Larasati',
                    'gender' => 'Perempuan',
                    'age' => 18,
                    'education' => 'SMA / SMK / Sederajat',
                    'religion' => 'Islam',
                    'ethnicity' => 'Sunda',
                    'occupation' => 'Mahasiswa',
                    'sibling_status' => 'Kandung',
                    'address' => 'Bandung',
                    'notes' => 'Adik kandung',
                ],
                // Completely blank row should be ignored gracefully
                [
                    'name' => '',
                    'gender' => '',
                ],
            ],
            'educations' => [
                [
                    'level' => 'SMA / SMK / MA / Sederajat',
                    'institution_name' => 'SMA Negeri 3 Bandung',
                    'entry_year' => 2019,
                    'graduation_year' => 2022,
                ],
            ],
            'health_history' => [
                'chronic_illness' => ['answer' => 'Tidak', 'notes' => ''],
                'hospitalized_or_surgery' => ['answer' => 'Ya', 'notes' => 'Operasi usus buntu tahun 2021'],
                'allergy' => ['answer' => 'Ya', 'notes' => 'Alergi debu dan udang'],
                'routine_medication' => ['answer' => 'Tidak', 'notes' => ''],
                'psychologist_visit' => ['answer' => 'Tidak', 'notes' => ''],
                'severe_trauma' => ['answer' => 'Tidak', 'notes' => ''],
                'severe_problem' => ['answer' => 'Ya', 'notes' => 'Tekanan penyesuaian semester baru'],
                'family_mental_disorder' => ['answer' => 'Tidak', 'notes' => ''],
            ],
        ];

        $response = $this->actingAs($staff)->post(route('bk.identitas.store'), $payload);
        $identity = Identity::where('full_name', 'Bayu Segara')->first();
        $this->assertNotNull($identity);
        $response->assertRedirect(route('bk.identitas.show', $identity));

        $this->assertSame('Elang Biru', $identity->cover_name);
        $this->assertSame('Bpk. Gunawan', $identity->father_name);
        $this->assertSame('Ibu Kartini', $identity->mother_name);
        $this->assertCount(2, $identity->siblings);
        $this->assertCount(1, $identity->educations);
        $this->assertSame('Ya', $identity->health_history['hospitalized_or_surgery']['answer']);
        $this->assertSame('Operasi usus buntu tahun 2021', $identity->health_history['hospitalized_or_surgery']['notes']);
        $this->assertSame('Tidak', $identity->health_history['chronic_illness']['answer']);
        $this->assertNull($identity->health_history['chronic_illness']['notes']);

        // Show page renders all 5 segments including Riwayat Kesehatan Fisik dan Psikologis
        $this->actingAs($staff)
            ->get(route('bk.identitas.show', $identity))
            ->assertOk()
            ->assertSee('Bayu Segara')
            ->assertSee('Elang Biru')
            ->assertSee('Bpk. Gunawan')
            ->assertSee('Ibu Kartini')
            ->assertSee('Larasati')
            ->assertSee('SMA Negeri 3 Bandung')
            ->assertSee('RIWAYAT KESEHATAN FISIK DAN PSIKOLOGIS')
            ->assertSee('Operasi usus buntu tahun 2021')
            ->assertSee('Alergi debu dan udang')
            ->assertSee('Riwayat gangguan jiwa di keluarga');

        // Edit & update
        $this->actingAs($staff)
            ->get(route('bk.identitas.edit', $identity))
            ->assertOk()
            ->assertSee('Bayu Segara');

        $payload['cover_name'] = 'Rajawali Biru';
        $this->actingAs($staff)
            ->put(route('bk.identitas.update', $identity), $payload)
            ->assertRedirect(route('bk.identitas.show', $identity));

        $this->assertDatabaseHas('identities', [
            'id' => $identity->id,
            'cover_name' => 'Rajawali Biru',
        ]);

        // Index search & filter
        $this->actingAs($staff)
            ->get(route('bk.identitas', ['search' => 'Rajawali']))
            ->assertOk()
            ->assertSee('Bayu Segara');

        // Delete
        $this->actingAs($staff)
            ->delete(route('bk.identitas.destroy', $identity))
            ->assertRedirect(route('bk.identitas'));

        $this->assertDatabaseMissing('identities', ['id' => $identity->id]);
    }

    public function test_super_admin_can_manage_master_prodi_including_pegawai(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        // Non-SuperAdmin cannot access Master Prodi
        $this->actingAs($psikologi)->get(route('prodi.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('prodi.index'))->assertForbidden();
        $this->actingAs($atasan)->get(route('prodi.index'))->assertForbidden();

        // SuperAdmin sees default Prodi list including Pegawai
        $this->actingAs($superAdmin)
            ->get(route('prodi.index'))
            ->assertOk()
            ->assertSee('Pegawai')
            ->assertSee('Agen');

        // SuperAdmin creates a new Prodi option
        $this->actingAs($superAdmin)
            ->post(route('prodi.store'), [
                'name' => 'Kontra Intelijen',
                'description' => 'Program Studi Kontra Intelijen',
            ])
            ->assertRedirect(route('prodi.index'));

        $this->assertDatabaseHas('prodi_items', ['name' => 'Kontra Intelijen']);

        // Staff can select both 'Pegawai' and newly added Prodi on Identitas
        $this->actingAs($staff)
            ->post(route('bk.identitas.store'), [
                'full_name' => 'Rizky Pegawai',
                'gender' => 'Laki-laki',
                'prodi' => 'Pegawai',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('identities', [
            'full_name' => 'Rizky Pegawai',
            'prodi' => 'Pegawai',
        ]);

        // Rename custom Prodi and verify existing Identity syncs
        $prodiItem = ProdiItem::where('name', 'Kontra Intelijen')->firstOrFail();
        $identity = Identity::factory()->create(['prodi' => 'Kontra Intelijen']);

        $this->actingAs($superAdmin)
            ->get(route('prodi.index'))
            ->assertOk()
            ->assertSee(route('prodi.edit', $prodiItem), false)
            ->assertSee('Edit');

        $this->actingAs($superAdmin)
            ->get(route('prodi.edit', $prodiItem))
            ->assertOk()
            ->assertSee('Edit Pilihan Prodi')
            ->assertSee('Kontra Intelijen')
            ->assertSee(route('prodi.update', $prodiItem), false);

        $this->actingAs($psikologi)
            ->get(route('prodi.edit', $prodiItem))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->put(route('prodi.update', $prodiItem), [
                'name' => 'Intelijen Strategis',
                'description' => 'Diperbarui',
            ])
            ->assertRedirect(route('prodi.index'));

        $this->assertDatabaseHas('identities', [
            'id' => $identity->id,
            'prodi' => 'Intelijen Strategis',
        ]);

        // Prevent deleting Prodi currently in use
        $this->actingAs($superAdmin)
            ->delete(route('prodi.destroy', $prodiItem))
            ->assertRedirect(route('prodi.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('prodi_items', ['id' => $prodiItem->id]);

        // Once unused, SuperAdmin can delete it
        $identity->delete();
        $this->actingAs($superAdmin)
            ->delete(route('prodi.destroy', $prodiItem))
            ->assertRedirect(route('prodi.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('prodi_items', ['id' => $prodiItem->id]);
    }

    public function test_rekap_filters_and_master_status_and_master_psychologist_modules(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        // 1. Rekap filters match new rules (Psikologi only): no Basis Filter Tanggal/Bulan, no Tanggal Kejadian, Prodi has Pegawai, Status has no Terbuka
        $this->actingAs($psikologi)
            ->get(route('bk.index'))
            ->assertOk()
            ->assertDontSee('Basis Filter Tanggal/Bulan')
            ->assertDontSee('Tanggal Kejadian')
            ->assertDontSee('Tgl Kejadian')
            ->assertDontSee('Status Terbuka')
            ->assertSee('Pegawai')
            ->assertSee('Dalam Pemantauan')
            ->assertSee('Selesai')
            ->assertDontSee('value="Terbuka"', false);

        // 2. Non-SuperAdmin forbidden from Master Status and Master Psikolog
        foreach ([$psikologi, $staff, $atasan] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('statuses.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('psychologists.index'))->assertForbidden();
        }

        // 3. SuperAdmin manages Master Status Penanganan
        $this->actingAs($superAdmin)
            ->post(route('statuses.store'), [
                'name' => 'Rujukan Psikiater',
                'color' => 'purple',
                'description' => 'Dirujuk ke spesialis',
            ])
            ->assertRedirect(route('statuses.index'));

        $statusItem = CaseStatusItem::where('name', 'Rujukan Psikiater')->firstOrFail();
        $record = CounselingRecord::factory()->create(['status' => 'Rujukan Psikiater']);

        $this->actingAs($superAdmin)
            ->put(route('statuses.update', $statusItem), [
                'name' => 'Pendampingan Lanjutan',
                'color' => 'amber',
                'description' => 'Diperbarui',
            ])
            ->assertRedirect(route('statuses.index'));

        $this->assertDatabaseHas('counseling_records', [
            'id' => $record->id,
            'status' => 'Pendampingan Lanjutan',
        ]);

        // Cannot delete status in use
        $this->actingAs($superAdmin)
            ->delete(route('statuses.destroy', $statusItem))
            ->assertSessionHas('error');

        $record->delete();
        $this->actingAs($superAdmin)
            ->delete(route('statuses.destroy', $statusItem))
            ->assertSessionHas('success');

        // 4. SuperAdmin manages Master Pilihan Psikolog (every added psychologist can serve as both Psikolog & Asisten Psikolog)
        $this->actingAs($superAdmin)
            ->post(route('psychologists.store'), [
                'name' => 'Dr. Maya Puspita, M.Psi.',
                'status' => 'Psikolog',
                'description' => 'Psikolog',
            ])
            ->assertRedirect(route('psychologists.index'));

        $psychologistItem = PsychologistItem::where('name', 'Dr. Maya Puspita, M.Psi.')->firstOrFail();

        // Index shows Edit link, clean labels without "Master", and both Psikolog & Asisten Psikolog options
        $this->actingAs($superAdmin)
            ->get(route('psychologists.index'))
            ->assertOk()
            ->assertSee('Pilihan Psikolog')
            ->assertDontSee('Master')
            ->assertSee(route('psychologists.edit', $psychologistItem))
            ->assertSee('<option value="Asisten Psikolog"', false);

        $this->actingAs($superAdmin)
            ->get(route('prodi.index'))
            ->assertOk()
            ->assertSee('Pilihan Prodi')
            ->assertDontSee('Master Prodi')
            ->assertDontSee('Master Pilihan');

        $this->actingAs($superAdmin)
            ->get(route('statuses.index'))
            ->assertOk()
            ->assertSee('Status Penanganan')
            ->assertDontSee('Master Status');

        $this->actingAs($superAdmin)
            ->get(route('psychologists.edit', $psychologistItem))
            ->assertOk()
            ->assertSee('Dr. Maya Puspita, M.Psi.');

        // Non-SuperAdmin forbidden from psychologist edit page
        $this->actingAs($psikologi)->get(route('psychologists.edit', $psychologistItem))->assertForbidden();

        // Newly added psychologist shows in create form dropdowns (both Psikolog & Asisten Psikolog)
        $this->actingAs($psikologi)
            ->get(route('bk.create'))
            ->assertOk()
            ->assertSee('Dr. Maya Puspita, M.Psi.')
            ->assertDontSee('Tanggal Kejadian');

        // Update psychologist name syncs counseling_records
        $record2 = CounselingRecord::factory()->create(['counselor_name' => 'Dr. Maya Puspita, M.Psi.']);
        $this->actingAs($superAdmin)
            ->put(route('psychologists.update', $psychologistItem), [
                'name' => 'Dr. Maya Puspita, M.Psi., Psikolog',
                'status' => 'Psikolog',
                'description' => 'Psikolog',
            ])
            ->assertRedirect(route('psychologists.index'));

        $this->assertDatabaseHas('counseling_records', [
            'id' => $record2->id,
            'counselor_name' => 'Dr. Maya Puspita, M.Psi., Psikolog',
        ]);

        // Cannot delete psychologist in use; deleting after removal succeeds
        $this->actingAs($superAdmin)
            ->delete(route('psychologists.destroy', $psychologistItem))
            ->assertSessionHas('error');

        $record2->delete();
        $this->actingAs($superAdmin)
            ->delete(route('psychologists.destroy', $psychologistItem))
            ->assertSessionHas('success');
    }

    public function test_counseling_record_can_be_created_by_selecting_existing_identity(): void
    {
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);

        $identity = Identity::factory()->create([
            'full_name' => 'Guntur Prakoso',
            'cover_name' => 'Garuda Senja',
            'gender' => 'Laki-laki',
            'prodi' => 'Teknologi',
            'tingkat' => null,
            'whatsapp_number' => '081355556666',
            'father_name' => 'Bpk. Prakoso',
            'mother_name' => 'Ibu Sari',
        ]);

        // Create form shows search-by-name Identity picker without manual NIT/Jabatan text inputs
        $this->actingAs($psikologi)
            ->get(route('bk.create'))
            ->assertOk()
            ->assertSee('Cari Berdasarkan Nama Lengkap')
            ->assertSee('Guntur Prakoso')
            ->assertDontSee('name="student_id_number"', false);

        // Submit counseling record selecting identity_id only
        $response = $this->actingAs($psikologi)->post(route('bk.store'), [
            'identity_id' => $identity->id,
            'case_category' => CaseCategory::Akademik->value,
            'case_title' => 'Konseling Evaluasi Akademik',
            'problem_description' => 'Butuh pendampingan jadwal belajar.',
            'severity' => CaseSeverity::Low->value,
            'incident_date' => '2026-11-20',
            'handling_action' => 'Sesi konseling individual.',
            'follow_up' => 'Evaluasi pekan depan.',
            'status' => CaseStatus::Monitoring->value,
            'counseling_date' => '2026-11-21',
            'counseling_summary' => 'Komitmen menyusun jadwal belajar.',
            'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
        ]);

        $record = CounselingRecord::where('identity_id', $identity->id)->first();
        $this->assertNotNull($record);
        $response->assertRedirect(route('bk.show', $record));

        $this->assertSame('Guntur Prakoso', $record->student_name);
        $this->assertSame('Teknologi', $record->student_class);
        $this->assertSame('L', $record->gender);
        $this->assertStringContainsString('Bpk. Prakoso', $record->parent_contact);
    }

    public function test_counseling_form_sections_and_shared_psychologist_assistant_list_work_correctly(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);

        // Separate assistant psychologist master route no longer exists; Master Pilihan Psikolog manages psychologists only
        $this->actingAs($superAdmin)->get('/master-asisten-psikolog')->assertNotFound();
        $this->actingAs($psikologi)->get(route('psychologists.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('psychologists.index'))->assertForbidden();

        // Default psychologists in Master Pilihan Psikolog are ONLY Bella and Revina, all status=Psikolog & description=Psikolog
        $this->assertSame([
            'Bella Kissela, M. Psi., Psikolog.',
            'Revina Mariska, M.Psi., Psikolog.',
        ], PsychologistItem::names());
        foreach (PsychologistItem::allResolved() as $defaultPsychologist) {
            $this->assertSame('Psikolog', $defaultPsychologist->status);
            $this->assertSame('Psikolog', $defaultPsychologist->description);
        }

        // Master Pilihan Psikolog UI shows status=Psikolog & description=Psikolog only
        $this->actingAs($superAdmin)
            ->get(route('psychologists.index'))
            ->assertOk()
            ->assertSee('Bella Kissela, M. Psi., Psikolog.')
            ->assertSee('Revina Mariska, M.Psi., Psikolog.')
            ->assertDontSee('Rina Kartika');

        // SuperAdmin creates an Asisten Psikolog option and verifies it is saved & shown accurately
        $this->actingAs($superAdmin)
            ->post(route('psychologists.store'), [
                'name' => 'Sinta Dewi, S.Psi.',
                'status' => 'Asisten Psikolog',
                'description' => 'Asisten Psikolog',
            ])
            ->assertRedirect(route('psychologists.index'));

        $assistant = PsychologistItem::where('name', 'Sinta Dewi, S.Psi.')->firstOrFail();
        $this->assertSame('Asisten Psikolog', $assistant->status);
        $this->assertSame('Asisten Psikolog', $assistant->description);
        $this->actingAs($superAdmin)
            ->get(route('psychologists.index'))
            ->assertOk()
            ->assertSee('Sinta Dewi, S.Psi.')
            ->assertSee('Asisten Psikolog');
        $this->assertSame(PsychologistItem::names(), PsychologistItem::assistantNames());
        $this->assertContains('Sinta Dewi, S.Psi.', PsychologistItem::psychologistNames());
        $this->assertContains('Sinta Dewi, S.Psi.', PsychologistItem::assistantNames());

        // Create counseling form shows all sections & updated labels, and selected primary psychologist is omitted from Assistant select
        $createResponse = $this->actingAs($psikologi)
            ->get(route('bk.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Identitas',
                'Konselor',
                'Tanggal Konseling',
                'Pilihan Psikolog',
                'Pilihan Asisten Psikolog',
                'Masalah / Case',
                'Hasil Konseling',
                'Tindak Lanjut dan Rencana',
                'Rencana',
                'Kesimpulan',
                'Rangkuman Hasil Konseling',
            ], false)
            ->assertSee('Sinta Dewi, S.Psi.')
            ->assertDontSee('Tanggal Kejadian')
            ->assertDontSee('Pelaksanaan &amp; Rangkuman Konseling', false);

        // Verify the Assistant <select> HTML does NOT render an option for the already-selected primary psychologist (Bella)
        $createHtml = $createResponse->getContent();
        $assistantSelectSegment = strstr($createHtml, 'id="assistant_psychologist_name"');
        $assistantSelectSegment = strstr((string) $assistantSelectSegment, '</select>', true);
        $this->assertStringContainsString('Revina Mariska, M.Psi., Psikolog.', (string) $assistantSelectSegment);
        $this->assertStringNotContainsString('value="Bella Kissela, M. Psi., Psikolog."', (string) $assistantSelectSegment);

        // Save counseling record with same person for counselor & assistant is rejected by backend validation
        $identity = Identity::factory()->create(['full_name' => 'Dewi Kartika']);

        $this->actingAs($psikologi)->post(route('bk.store'), [
            'identity_id' => $identity->id,
            'counseling_date' => '2026-11-22',
            'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
            'assistant_psychologist_name' => 'Bella Kissela, M. Psi., Psikolog.',
            'case_category' => CaseCategory::KeluargaPribadi->value,
            'severity' => CaseSeverity::Medium->value,
            'case_title' => 'Validasi Psikolog Berbeda',
            'problem_description' => 'Deskripsi',
            'handling_action' => 'Tindak lanjut',
            'status' => CaseStatus::Monitoring->value,
            'counseling_summary' => 'Kesimpulan',
        ])->assertSessionHasErrors('assistant_psychologist_name');

        // Save counseling record selecting another psychologist as assistant_psychologist_name
        $response = $this->actingAs($psikologi)->post(route('bk.store'), [
            'identity_id' => $identity->id,
            'counseling_date' => '2026-11-22',
            'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
            'assistant_psychologist_name' => 'Sinta Dewi, S.Psi.',
            'case_category' => CaseCategory::KeluargaPribadi->value,
            'severity' => CaseSeverity::Medium->value,
            'case_title' => 'Adaptasi Lingkungan Asrama',
            'problem_description' => 'Mengalami homesick pada bulan pertama.',
            'counseling_result' => 'Taruna mulai terbuka mengenai perasaan cemasnya.',
            'handling_action' => 'Pendampingan adaptasi bertahap.',
            'follow_up' => 'Evaluasi rutin tiap pekan.',
            'status' => CaseStatus::Monitoring->value,
            'counseling_summary' => 'Kondisi emosional lebih stabil setelah sesi pertama.',
        ]);

        $record = CounselingRecord::where('identity_id', $identity->id)->firstOrFail();
        $response->assertRedirect(route('bk.show', $record));

        $this->assertSame('Sinta Dewi, S.Psi.', $record->assistant_psychologist_name);
        $this->assertSame('Taruna mulai terbuka mengenai perasaan cemasnya.', $record->counseling_result);

        // Show page renders updated section labels & assistant psychologist
        $this->actingAs($psikologi)
            ->get(route('bk.show', $record))
            ->assertOk()
            ->assertSee('Sinta Dewi, S.Psi.')
            ->assertSee('Taruna mulai terbuka mengenai perasaan cemasnya.')
            ->assertSee('Tindak Lanjut')
            ->assertSee('Rencana')
            ->assertSee('Kesimpulan (Rangkuman Hasil Konseling)');

        // Renaming psychologist syncs assistant_psychologist_name on counseling records
        $this->actingAs($superAdmin)
            ->put(route('psychologists.update', $assistant), [
                'name' => 'Sinta Dewi, M.Psi.',
                'status' => 'Psikolog',
                'description' => 'Psikolog',
            ])
            ->assertRedirect(route('psychologists.index'));

        $this->assertDatabaseHas('counseling_records', [
            'id' => $record->id,
            'assistant_psychologist_name' => 'Sinta Dewi, M.Psi.',
        ]);

        // Prevent deletion while assigned; allow after record deleted
        $this->actingAs($superAdmin)
            ->delete(route('psychologists.destroy', $assistant))
            ->assertSessionHas('error');

        $record->delete();
        $this->actingAs($superAdmin)
            ->delete(route('psychologists.destroy', $assistant))
            ->assertSessionHas('success');
    }

    public function test_counseling_record_supports_uploading_and_managing_documentation_photos(): void
    {
        Storage::fake('public');
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $identity = Identity::factory()->create(['full_name' => 'Taruna Foto']);

        // Form has multipart enctype and Dokumentasi section right after Kesimpulan
        $this->actingAs($psikologi)
            ->get(route('bk.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSeeInOrder(['Kesimpulan', 'Dokumentasi', 'Upload Foto Dokumentasi'], false);

        $photo1 = UploadedFile::fake()->image('sesi-1.jpg', 800, 600);
        $photo2 = UploadedFile::fake()->image('sesi-2.png', 800, 600);

        $response = $this->actingAs($psikologi)->post(route('bk.store'), [
            'identity_id' => $identity->id,
            'counseling_date' => '2026-11-24',
            'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
            'case_category' => CaseCategory::Akademik->value,
            'incident_date' => '2026-11-23',
            'severity' => CaseSeverity::Low->value,
            'case_title' => 'Sesi Konseling dengan Dokumentasi',
            'problem_description' => 'Deskripsi kasus',
            'counseling_result' => 'Hasil konseling',
            'handling_action' => 'Tindak lanjut',
            'follow_up' => 'Rencana',
            'status' => CaseStatus::Monitoring->value,
            'counseling_summary' => 'Kesimpulan konseling',
            'documentation_photos' => [$photo1, $photo2],
        ]);

        $record = CounselingRecord::where('identity_id', $identity->id)->firstOrFail();
        $response->assertRedirect(route('bk.show', $record));
        $this->assertCount(2, $record->documentation_photos);

        foreach ($record->documentation_photos as $path) {
            Storage::disk('public')->assertExists($path);
        }

        // Show page renders documentation gallery
        $this->actingAs($psikologi)
            ->get(route('bk.show', $record))
            ->assertOk()
            ->assertSee('Dokumentasi Foto Konseling (2 Foto)')
            ->assertSee($record->documentation_photos[0]);

        // Update: remove first photo and upload a third photo
        $removedPath = $record->documentation_photos[0];
        $keptPath = $record->documentation_photos[1];
        $photo3 = UploadedFile::fake()->image('sesi-3.webp', 800, 600);

        $this->actingAs($psikologi)->put(route('bk.update', $record), [
            'identity_id' => $identity->id,
            'counseling_date' => '2026-11-24',
            'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
            'case_category' => CaseCategory::Akademik->value,
            'incident_date' => '2026-11-23',
            'severity' => CaseSeverity::Low->value,
            'case_title' => 'Sesi Konseling dengan Dokumentasi',
            'problem_description' => 'Deskripsi kasus',
            'counseling_result' => 'Hasil konseling',
            'handling_action' => 'Tindak lanjut',
            'follow_up' => 'Rencana',
            'status' => CaseStatus::Monitoring->value,
            'counseling_summary' => 'Kesimpulan konseling',
            'remove_photos' => [$removedPath],
            'documentation_photos' => [$photo3],
        ])->assertRedirect(route('bk.show', $record));

        $record->refresh();
        $this->assertCount(2, $record->documentation_photos);
        $this->assertContains($keptPath, $record->documentation_photos);
        $this->assertNotContains($removedPath, $record->documentation_photos);
        Storage::disk('public')->assertMissing($removedPath);

        // Delete record removes remaining photos from storage
        $remainingPaths = $record->documentation_photos;
        $this->actingAs($psikologi)->delete(route('bk.destroy', $record))->assertRedirect(route('bk.index'));
        foreach ($remainingPaths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_report_supports_monthly_quarterly_semester_and_yearly_periods(): void
    {
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);

        // Q1 / Semester 1 / 2026
        CounselingRecord::factory()->create([
            'student_name' => 'Kasus Januari',
            'incident_date' => '2026-01-16',
            'counseling_date' => '2026-01-16',
        ]);
        // Q2 / Semester 1 / 2026
        CounselingRecord::factory()->create([
            'student_name' => 'Kasus Mei',
            'incident_date' => '2026-05-11',
            'counseling_date' => '2026-05-11',
        ]);
        // Q3 / Semester 2 / 2026
        CounselingRecord::factory()->create([
            'student_name' => 'Kasus Agustus',
            'incident_date' => '2026-08-21',
            'counseling_date' => '2026-08-21',
        ]);
        // Different Year (2025)
        CounselingRecord::factory()->create([
            'student_name' => 'Kasus Tahun Lalu',
            'incident_date' => '2025-12-06',
            'counseling_date' => '2025-12-06',
        ]);

        // 1. Per Bulan (Mei 2026) -> 1 record
        $this->actingAs($psikologi)
            ->get(route('bk.report', ['period_type' => 'bulanan', 'month' => '2026-05']))
            ->assertOk()
            ->assertSee('Per Bulan')
            ->assertSee('Kasus Mei')
            ->assertDontSee('Kasus Januari')
            ->assertDontSee('Kasus Agustus');

        // 2. Per Triwulan (Triwulan I 2026) -> 1 record (Januari)
        $this->actingAs($psikologi)
            ->get(route('bk.report', ['period_type' => 'triwulan', 'year' => 2026, 'quarter' => 1]))
            ->assertOk()
            ->assertSee('Triwulan I (Jan - Mar) 2026')
            ->assertSee('Kasus Januari')
            ->assertDontSee('Kasus Mei');

        // 3. Per Semester (Semester I 2026) -> 2 records (Januari + Mei)
        $this->actingAs($psikologi)
            ->get(route('bk.report', ['period_type' => 'semester', 'year' => 2026, 'semester' => 1]))
            ->assertOk()
            ->assertSee('Semester I (Jan - Jun) 2026')
            ->assertSee('Kasus Januari')
            ->assertSee('Kasus Mei')
            ->assertDontSee('Kasus Agustus');

        // 4. Tahunan (Tahun 2026) -> 3 records (Januari + Mei + Agustus, excluding 2025)
        $this->actingAs($psikologi)
            ->get(route('bk.report', ['period_type' => 'tahunan', 'year' => 2026]))
            ->assertOk()
            ->assertSee('Tahun 2026')
            ->assertSee('Kasus Januari')
            ->assertSee('Kasus Mei')
            ->assertSee('Kasus Agustus')
            ->assertDontSee('Kasus Tahun Lalu');

        // 5. CSV Export supports period_type=tahunan and omits Tanggal Kejadian
        $csv = $this->actingAs($psikologi)
            ->get(route('bk.report.csv', ['period_type' => 'tahunan', 'year' => 2026]));
        $csv->assertOk();
        $this->assertStringContainsString('Laporan-BK-Tahunan-2026.csv', (string) $csv->headers->get('content-disposition'));
        $this->assertStringNotContainsString('Tanggal Kejadian', $csv->streamedContent());
    }

    public function test_official_case_print_letter_generates_monthly_sequential_number_and_realtime_date(): void
    {
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $atasan = User::factory()->create([
            'name' => 'Drs. H. Mulyono, M.M.',
            'role' => UserRole::Atasan->value,
        ]);

        $identity = Identity::factory()->create([
            'full_name' => 'Raka Satria',
            'cover_name' => 'Rajawali Putih',
            'gender' => 'Laki-laki',
            'prodi' => 'Siber',
            'tingkat' => 'Madya',
        ]);

        $recordA = CounselingRecord::factory()->create([
            'identity_id' => $identity->id,
            'student_name' => 'Raka Satria',
            'student_id_number' => 'Rajawali Putih',
            'student_class' => 'Siber',
            'student_grade' => 'Madya',
            'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
            'assistant_psychologist_name' => 'Revina Mariska, M.Psi., Psikolog.',
            'counseling_result' => 'Taruna menunjukkan progres regulasi emosi.',
            'handling_action' => 'Sesi konseling kognitif perilaku.',
            'follow_up' => 'Pemantauan lanjutan pekan depan.',
            'counseling_summary' => 'Kondisi stabil dan kooperatif.',
            'counseling_date' => '2026-11-28',
        ]);

        $recordB = CounselingRecord::factory()->create([
            'student_name' => 'Taruna Lainnya',
            'counselor_name' => 'Revina Mariska, M.Psi., Psikolog.',
        ]);

        Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 15, 0, 'Asia/Jakarta'));

        try {
            // 1. Show page shows next number preview & print controls without Tanggal Kejadian
            $this->actingAs($psikologi)
                ->get(route('bk.show', $recordA))
                ->assertOk()
                ->assertSee('Cetak Laporan BK')
                ->assertSee('Pratinjau Surat BK')
                ->assertSee('R/KONSELING-001/UBK/XI/2026')
                ->assertDontSee('Tanggal Kejadian');

            // 2. Official print preview contains exact STIN docx kop, vertical Identitas with "Prodi", bold Roman headings & Atasan name
            $this->actingAs($psikologi)
                ->get(route('bk.print', $recordA))
                ->assertOk()
                ->assertSee('logo-stin.png')
                ->assertSee('NO: <span data-print-letter-number>R/KONSELING-001/UBK/XI/2026</span>', false)
                ->assertSee('data-print-signature-date', false)
                ->assertSee('Bogor,')
                ->assertSee('30 November 2026')
                ->assertDontSee('>PRODI<', false)
                ->assertSeeInOrder([
                    'UNIT BIMBINGAN KONSELING',
                    'SEKOLAH TINGGI INTELIJEN NEGARA',
                    'R/KONSELING-001/UBK/XI/2026',
                    'RAHASIA',
                    'Hari / Tanggal',
                    'I.',
                    'Identitas',
                    'Nama Asli',
                    'Raka Satria',
                    'Nama Cover',
                    'Rajawali Putih',
                    'Jenis Kelamin',
                    'Laki-laki',
                    'Prodi',
                    'Siber (Madya)',
                    'II.',
                    'Konselor',
                    'Bella Kissela, M. Psi., Psikolog.',
                    'Revina Mariska, M.Psi., Psikolog.',
                    'III.',
                    'Hasil Konseling',
                    'Taruna menunjukkan progres regulasi emosi.',
                    'IV.',
                    'Kesimpulan',
                    'V.',
                    'Tindak Lanjut / Rencana',
                    'VI.',
                    'Dokumentasi',
                    'VII.',
                    'Penutup',
                    'Bogor,',
                    '30 November 2026',
                    'Psikolog STIN',
                    'Kepala Unit Bimbingan Konseling',
                    '(' . $atasan->name . ')',
                ]);

            // 3. First print across web in November 2026 -> R/KONSELING-001/UBK/XI/2026
            $res1 = $this->actingAs($psikologi)
                ->postJson(route('bk.print.store', $recordA))
                ->assertOk()
                ->assertJsonPath('letter_number', 'R/KONSELING-001/UBK/XI/2026')
                ->assertJsonPath('monthly_sequence', 1)
                ->assertJsonPath('month_roman', 'XI')
                ->assertJsonPath('signature_date', '30 November 2026');

            // 4. Second print in November 2026 (even on another record) -> R/KONSELING-002/UBK/XI/2026
            $this->actingAs($psikologi)
                ->postJson(route('bk.print.store', $recordB))
                ->assertOk()
                ->assertJsonPath('letter_number', 'R/KONSELING-002/UBK/XI/2026')
                ->assertJsonPath('monthly_sequence', 2);

            // 5. Real-time month rollover to December 2026 -> sequence resets to 001 & Roman month updates to XII
            Carbon::setTestNow(Carbon::create(2026, 12, 5, 14, 0, 0, 'Asia/Jakarta'));

            $this->actingAs($psikologi)
                ->postJson(route('bk.print.store', $recordA))
                ->assertOk()
                ->assertJsonPath('letter_number', 'R/KONSELING-001/UBK/XII/2026')
                ->assertJsonPath('monthly_sequence', 1)
                ->assertJsonPath('month_roman', 'XII')
                ->assertJsonPath('signature_date', '05 Desember 2026');

            $latestLog = ReportPrintLog::where('print_year', 2026)->where('print_month', 12)->firstOrFail();
            $this->actingAs($psikologi)
                ->get(route('bk.print', ['counselingRecord' => $recordA, 'log' => $latestLog->id]))
                ->assertOk()
                ->assertSee('R/KONSELING-001/UBK/XII/2026')
                ->assertSee('data-print-signature-date', false)
                ->assertSee('Bogor,')
                ->assertSee('05 Desember 2026');

            // 6. Real-time year rollover to 2027 -> year updates automatically to 2027 and sequence resets to 001
            Carbon::setTestNow(Carbon::create(2027, 1, 10, 9, 0, 0, 'Asia/Jakarta'));

            $this->actingAs($psikologi)
                ->get(route('bk.show', $recordA))
                ->assertOk()
                ->assertSee('R/KONSELING-001/UBK/I/2027')
                ->assertSee('syncRealtimeCaseLetterPreview');

            $this->actingAs($psikologi)
                ->get(route('bk.print', $recordA))
                ->assertOk()
                ->assertSee('R/KONSELING-001/UBK/I/2027')
                ->assertSee('syncRealtimePrintPreview');

            $this->actingAs($psikologi)
                ->postJson(route('bk.print.store', $recordA))
                ->assertOk()
                ->assertJsonPath('letter_number', 'R/KONSELING-001/UBK/I/2027')
                ->assertJsonPath('print_year', 2027)
                ->assertJsonPath('month_roman', 'I')
                ->assertJsonPath('signature_date', '10 Januari 2027');

            // 7. Browser real-time calendar clock overrides server clock cleanly when they differ (e.g. year 2028)
            $this->actingAs($psikologi)
                ->postJson(route('bk.print.store', $recordB), [
                    'client_year' => 2028,
                    'client_month' => 4,
                    'client_day' => 12,
                ])
                ->assertOk()
                ->assertJsonPath('letter_number', 'R/KONSELING-001/UBK/IV/2028')
                ->assertJsonPath('print_year', 2028)
                ->assertJsonPath('print_month', 4)
                ->assertJsonPath('month_roman', 'IV')
                ->assertJsonPath('signature_date', '12 April 2028');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_login_uses_nip_and_atasan_is_labeled_kepala_unit_bimbingan_konseling(): void
    {
        $psikologi = User::factory()->create([
            'name' => 'Psikolog Utama',
            'nip' => '198811222015012001',
            'role' => UserRole::Psikologi->value,
            'password' => 'rahasia123',
        ]);

        // Login page uses NIP instead of Email and does not expose any demo account information
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="nip"', false)
            ->assertSee('images/logo-stin.png', false)
            ->assertSee('images/login-building-bg.jpg', false)
            ->assertDontSee('type="email"', false)
            ->assertDontSee('Portal Administrasi Jurnal Layanan Konseling')
            ->assertDontSee('fillCredentials', false)
            ->assertDontSee('198001012005011001')
            ->assertDontSee('198204122008012002')
            ->assertDontSee('198706152010011003')
            ->assertDontSee('197503202000011004')
            ->assertDontSee('Akun Demo')
            ->assertDontSee('Kata sandi demo')
            ->assertDontSee('Tabel Matriks Hak Akses Role');

        // Wrong NIP fails validation/auth on nip key
        $this->post(route('login.submit'), [
            'nip' => '9999999999',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('nip');

        // Valid NIP logs user in
        $this->post(route('login.submit'), [
            'nip' => '198811222015012001',
            'password' => 'rahasia123',
        ])->assertRedirect(route('bk.dashboard'));

        $this->assertAuthenticatedAs($psikologi);
        $this->assertSame('Kepala Unit Bimbingan Konseling', UserRole::Atasan->label());
        $this->assertSame('Psikolog/Konselor', UserRole::Psikologi->label());

        // SuperAdmin can create user with NIP (without requiring email)
        $superAdmin = User::factory()->create([
            'nip' => '198001012005011099',
            'role' => UserRole::SuperAdmin->value,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('users.store'), [
                'name' => 'Dr. Irfan Hakim',
                'nip' => '197909092005011005',
                'role' => UserRole::Atasan->value,
                'password' => 'secret123',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'name' => 'Dr. Irfan Hakim',
            'nip' => '197909092005011005',
            'role' => UserRole::Atasan->value,
        ]);

        // Manajemen Akun form omits Super Admin role option and rejects creating or promoting a second Super Admin
        $this->actingAs($superAdmin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertDontSee('<option value="super_admin"', false)
            ->assertSee('<option value="psikologi"', false)
            ->assertSee('<option value="staff"', false)
            ->assertSee('<option value="atasan"', false);

        $this->actingAs($superAdmin)
            ->post(route('users.store'), [
                'name' => 'Super Admin Kedua',
                'nip' => '198001012005011098',
                'role' => UserRole::SuperAdmin->value,
                'password' => 'secret123',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['nip' => '198001012005011098']);
        $this->assertSame(1, User::query()->where('role', UserRole::SuperAdmin->value)->count());

        $atasanUser = User::where('nip', '197909092005011005')->firstOrFail();
        $this->actingAs($superAdmin)
            ->put(route('users.update', $atasanUser), [
                'name' => $atasanUser->name,
                'nip' => $atasanUser->nip,
                'role' => UserRole::SuperAdmin->value,
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertSame(UserRole::Atasan, $atasanUser->fresh()->role);
    }

    public function test_periodic_official_report_print_supports_category_filter_and_automatic_letter_numbering(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 9, 15, 0, 'Asia/Jakarta'));

        try {
            $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
            $atasan = User::factory()->create([
                'name' => 'Dr. Irfan Hakim, M.Si.',
                'role' => UserRole::Atasan->value,
            ]);

            CounselingRecord::factory()->create([
                'student_name' => 'Taruna Akademik Q4',
                'case_category' => CaseCategory::Akademik->value,
                'case_title' => 'Kasus Akademik November',
                'status' => CaseStatus::Resolved->value,
                'counseling_date' => '2026-11-10',
            ]);

            CounselingRecord::factory()->create([
                'student_name' => 'Taruna Disiplin Q4',
                'case_category' => CaseCategory::Kedisiplinan->value,
                'case_title' => 'Kasus Disiplin Oktober',
                'status' => CaseStatus::Monitoring->value,
                'counseling_date' => '2026-10-12',
            ]);

            CounselingRecord::factory()->create([
                'student_name' => 'Taruna Akademik S1',
                'case_category' => CaseCategory::Akademik->value,
                'case_title' => 'Kasus Akademik Maret',
                'status' => CaseStatus::Resolved->value,
                'counseling_date' => '2026-03-18',
            ]);

            // Category filter applies consistently across Per Bulan, Per Triwulan, Per Semester, and Tahunan
            $this->actingAs($superAdmin)
                ->get(route('bk.report.print', [
                    'period_type' => 'bulanan',
                    'month' => '2026-11',
                    'category' => CaseCategory::Akademik->value,
                ]))
                ->assertOk()
                ->assertSee('UNIT BIMBINGAN KONSELING')
                ->assertSee('SEKOLAH TINGGI INTELIJEN NEGARA')
                ->assertSee('R/LAPORAN-001/UBK/XI/2026')
                ->assertSee('LAPORAN PER BULAN BIMBINGAN KONSELING')
                ->assertSee('KATEGORI: AKADEMIK')
                ->assertSee('Taruna Akademik Q4')
                ->assertDontSee('Taruna Disiplin Q4')
                ->assertSee('data-period-signature-date', false)
                ->assertSee('Bogor,')
                ->assertSee('30 November 2026')
                ->assertSee('(' . $atasan->name . ')');

            $this->actingAs($superAdmin)
                ->get(route('bk.report', [
                    'period_type' => 'triwulan',
                    'year' => 2026,
                    'quarter' => 4,
                    'category' => CaseCategory::Akademik->value,
                ]))
                ->assertOk()
                ->assertSee('Cetak Laporan (Per Triwulan)')
                ->assertSee('Pratinjau Cetak Resmi (Per Triwulan)')
                ->assertSee('LAPORAN PER TRIWULAN BIMBINGAN KONSELING');

            $this->actingAs($superAdmin)
                ->get(route('bk.report.print', [
                    'period_type' => 'triwulan',
                    'year' => 2026,
                    'quarter' => 4,
                    'category' => CaseCategory::Akademik->value,
                ]))
                ->assertOk()
                ->assertSee('switchPrintPreviewPeriod')
                ->assertSee('Cetak Laporan (Per Triwulan)')
                ->assertSee('LAPORAN PER TRIWULAN BIMBINGAN KONSELING')
                ->assertSee('Triwulan IV (Okt - Des) 2026')
                ->assertSee('KATEGORI: AKADEMIK')
                ->assertSee('Taruna Akademik Q4')
                ->assertDontSee('Taruna Disiplin Q4')
                ->assertDontSee('Taruna Akademik S1');

            $this->actingAs($superAdmin)
                ->get(route('bk.report.print', [
                    'period_type' => 'semester',
                    'year' => 2026,
                    'semester' => 1,
                    'category' => CaseCategory::Akademik->value,
                ]))
                ->assertOk()
                ->assertSee('Cetak Laporan (Per Semester)')
                ->assertSee('LAPORAN PER SEMESTER BIMBINGAN KONSELING')
                ->assertSee('Semester I (Jan - Jun) 2026')
                ->assertSee('Taruna Akademik S1')
                ->assertDontSee('Taruna Akademik Q4');

            $this->actingAs($superAdmin)
                ->get(route('bk.report.print', [
                    'period_type' => 'tahunan',
                    'year' => 2026,
                    'category' => CaseCategory::Akademik->value,
                ]))
                ->assertOk()
                ->assertSee('Cetak Laporan (Tahunan)')
                ->assertSee('LAPORAN TAHUNAN BIMBINGAN KONSELING')
                ->assertSee('Tahun 2026')
                ->assertSee('Taruna Akademik Q4')
                ->assertSee('Taruna Akademik S1')
                ->assertDontSee('Taruna Disiplin Q4');

            // Kepala Unit & Staff see aggregate printout across modes but never confidential case details or counseling results
            $staff = User::factory()->create(['role' => UserRole::Staff->value]);
            foreach ([$atasan, $staff] as $restrictedReportUser) {
                $this->actingAs($restrictedReportUser)
                    ->get(route('bk.report.print', [
                        'period_type' => 'tahunan',
                        'year' => 2026,
                        'category' => CaseCategory::Akademik->value,
                    ]))
                    ->assertOk()
                    ->assertSee('LAPORAN TAHUNAN BIMBINGAN KONSELING')
                    ->assertSee('KATEGORI: AKADEMIK')
                    ->assertDontSee('Taruna Akademik Q4')
                    ->assertDontSee('Kasus Akademik November')
                    ->assertDontSee('Daftar Rincian Kasus');
            }

            // Print logging auto-increments monthly period sequence independently and rolls over next month
            $this->actingAs($superAdmin)
                ->postJson(route('bk.report.print.store'), [
                    'period_type' => 'bulanan',
                    'month' => '2026-11',
                    'category' => CaseCategory::Akademik->value,
                ])
                ->assertOk()
                ->assertJsonPath('letter_number', 'R/LAPORAN-001/UBK/XI/2026')
                ->assertJsonPath('monthly_sequence', 1)
                ->assertJsonPath('month_roman', 'XI')
                ->assertJsonPath('signature_date', '30 November 2026');

            $this->actingAs($superAdmin)
                ->postJson(route('bk.report.print.store'), [
                    'period_type' => 'triwulan',
                    'year' => 2026,
                    'quarter' => 4,
                    'category' => CaseCategory::Akademik->value,
                ])
                ->assertOk()
                ->assertJsonPath('letter_number', 'R/LAPORAN-002/UBK/XI/2026')
                ->assertJsonPath('monthly_sequence', 2);

            Carbon::setTestNow(Carbon::create(2026, 12, 5, 14, 0, 0, 'Asia/Jakarta'));

            $this->actingAs($superAdmin)
                ->postJson(route('bk.report.print.store'), [
                    'period_type' => 'tahunan',
                    'year' => 2026,
                ])
                ->assertOk()
                ->assertJsonPath('letter_number', 'R/LAPORAN-001/UBK/XII/2026')
                ->assertJsonPath('monthly_sequence', 1)
                ->assertJsonPath('month_roman', 'XII')
                ->assertJsonPath('signature_date', '05 Desember 2026');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_print_previews_support_role_based_inline_editing_without_add_remove_controls(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        $record = CounselingRecord::factory()->create([
            'student_name' => 'Taruna Rahasia Print Edit',
            'case_title' => 'Kasus Rahasia Print Edit',
            'counseling_summary' => 'Ringkasan Medis Rahasia',
            'counseling_date' => '2026-11-12',
        ]);

        // 1. Official Case Letter Preview (Psikologi & SuperAdmin only) supports inline editing without add/remove section UI
        foreach ([$psikologi, $superAdmin] as $caseEditor) {
            $this->actingAs($caseEditor)
                ->get(route('bk.print', $record))
                ->assertOk()
                ->assertSee('id="official-print-sheet-root"', false)
                ->assertSee('data-editable="true"', false)
                ->assertSee('togglePrintEditMode()')
                ->assertDontSee('Tambah Bagian')
                ->assertDontSee('Kurangi Bagian')
                ->assertDontSee('addCustomPrintSection')
                ->assertDontSee('hidePrintSection');
        }

        // Staff & Atasan cannot access individual case letter print preview
        $this->actingAs($staff)->get(route('bk.print', $record))->assertForbidden();
        $this->actingAs($atasan)->get(route('bk.print', $record))->assertForbidden();

        // 2. Official Periodic Report Preview allows role-scoped inline editing without add/remove section controls
        foreach ([$superAdmin, $psikologi] as $fullEditor) {
            $this->actingAs($fullEditor)
                ->get(route('bk.report.print', ['period_type' => 'bulanan', 'month' => '2026-11']))
                ->assertOk()
                ->assertSee('id="official-print-sheet-root"', false)
                ->assertSee('data-editable="true"', false)
                ->assertSee('togglePrintEditMode()')
                ->assertSee('Taruna Rahasia Print Edit')
                ->assertSee('termasuk daftar rincian kasus')
                ->assertDontSee('Tambah Bagian')
                ->assertDontSee('Kurangi Bagian')
                ->assertDontSee('addCustomPrintSection')
                ->assertDontSee('hidePrintSection');
        }

        foreach ([$staff, $atasan] as $aggregateEditor) {
            $this->actingAs($aggregateEditor)
                ->get(route('bk.report.print', ['period_type' => 'bulanan', 'month' => '2026-11']))
                ->assertOk()
                ->assertSee('id="official-print-sheet-root"', false)
                ->assertSee('data-editable="true"', false)
                ->assertSee('togglePrintEditMode()')
                ->assertSee('tanpa akses rincian rekam medis/konseling')
                ->assertDontSee('Tambah Bagian')
                ->assertDontSee('Kurangi Bagian')
                ->assertDontSee('Taruna Rahasia Print Edit')
                ->assertDontSee('Kasus Rahasia Print Edit')
                ->assertDontSee('Ringkasan Medis Rahasia');
        }
    }

    public function test_case_and_periodic_reports_can_be_downloaded_as_word_or_pdf_by_authorized_roles(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 0, 0, 'Asia/Jakarta'));

        try {
            $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
            $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
            $staff = User::factory()->create(['role' => UserRole::Staff->value]);
            $atasan = User::factory()->create([
                'name' => 'Dr. Irfan Hakim, M.Si.',
                'role' => UserRole::Atasan->value,
            ]);

            $record = CounselingRecord::factory()->create([
                'student_name' => 'Taruna Rahasia Download',
                'case_category' => CaseCategory::Akademik->value,
                'case_title' => 'Judul Kasus Rahasia Unduhan',
                'counseling_summary' => 'Kesimpulan Rahasia Unduhan',
                'counseling_date' => '2026-11-15',
            ]);

            // 1. UI shows format choice (PDF / Word) on show, print, report & report_print
            $this->actingAs($psikologi)
                ->get(route('bk.show', $record))
                ->assertOk()
                ->assertSee('Word (.docx)')
                ->assertSee('PDF (.pdf)')
                ->assertSee('case-download-format');

            $this->actingAs($psikologi)
                ->get(route('bk.print', $record))
                ->assertOk()
                ->assertSee('case-preview-download-format');

            $this->actingAs($staff)
                ->get(route('bk.report'))
                ->assertOk()
                ->assertSee('period-download-format');

            $this->actingAs($staff)
                ->get(route('bk.report.print'))
                ->assertOk()
                ->assertSee('period-preview-download-format');

            // 2. Staff & Atasan cannot download individual case sheet (Word or PDF)
            $this->actingAs($staff)->get(route('bk.download', ['counselingRecord' => $record, 'format' => 'pdf']))->assertForbidden();
            $this->actingAs($atasan)->get(route('bk.download', ['counselingRecord' => $record, 'format' => 'docx']))->assertForbidden();

            // 3. Psikologi can download case sheet as PDF (%PDF-1.4) and Word (.docx ZIP with edited overrides + kop)
            $pdfCaseResp = $this->actingAs($psikologi)
                ->get(route('bk.download', ['counselingRecord' => $record, 'format' => 'pdf']));
            $pdfCaseResp->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfCaseResp->headers->get('content-type'));
            $pdfContent = $pdfCaseResp->getContent();
            $this->assertStringStartsWith('%PDF-1.4', $pdfContent);
            $this->assertStringContainsString('R/KONSELING-001/UBK/XI/2026', $pdfContent);
            $this->assertStringContainsString('Taruna Rahasia Download', $pdfContent);
            $this->assertStringContainsString('%%EOF', $pdfContent);

            $docxCaseResp = $this->actingAs($psikologi)
                ->post(route('bk.download', $record), [
                    'format' => 'docx',
                    'client_year' => 2027,
                    'client_month' => 2,
                    'client_day' => 14,
                    'overrides' => json_encode([
                        'counseling_summary' => 'Kesimpulan Diedit Sebelum Download',
                    ], JSON_THROW_ON_ERROR),
                ]);
            $docxCaseResp->assertOk();
            $this->assertStringContainsString(
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                (string) $docxCaseResp->headers->get('content-type')
            );
            $docxXml = $this->readDocxDocumentXml($docxCaseResp->getContent());
            $this->assertStringContainsString('SEKOLAH TINGGI INTELIJEN NEGARA', $docxXml);
            $this->assertStringContainsString('R/KONSELING-001/UBK/II/2027', $docxXml);
            $this->assertStringContainsString('Bogor, 14 Februari 2027', $docxXml);
            $this->assertStringContainsString('Kesimpulan Diedit Sebelum Download', $docxXml);

            // 4. Periodic Report downloads: SuperAdmin/Psikologi get full details; Staff/Atasan get aggregate only
            $adminPeriodDocx = $this->actingAs($superAdmin)
                ->get(route('bk.report.download', [
                    'format' => 'docx',
                    'period_type' => 'triwulan',
                    'year' => 2026,
                    'quarter' => 4,
                    'category' => CaseCategory::Akademik->value,
                ]));
            $adminPeriodDocx->assertOk();
            $adminXml = $this->readDocxDocumentXml($adminPeriodDocx->getContent());
            $this->assertStringContainsString('R/LAPORAN-001/UBK/XI/2026', $adminXml);
            $this->assertStringContainsString('LAPORAN PER TRIWULAN BIMBINGAN KONSELING', $adminXml);
            $this->assertStringContainsString('Taruna Rahasia Download', $adminXml);

            foreach ([$staff, $atasan] as $restrictedUser) {
                $restrictedDocx = $this->actingAs($restrictedUser)
                    ->get(route('bk.report.download', [
                        'format' => 'docx',
                        'period_type' => 'tahunan',
                        'year' => 2026,
                    ]));
                $restrictedDocx->assertOk();
                $restrictedXml = $this->readDocxDocumentXml($restrictedDocx->getContent());
                $this->assertStringContainsString('LAPORAN TAHUNAN BIMBINGAN KONSELING', $restrictedXml);
                $this->assertStringNotContainsString('Taruna Rahasia Download', $restrictedXml);
                $this->assertStringNotContainsString('Judul Kasus Rahasia Unduhan', $restrictedXml);
                $this->assertStringNotContainsString('Kesimpulan Rahasia Unduhan', $restrictedXml);

                $restrictedPdf = $this->actingAs($restrictedUser)
                    ->get(route('bk.report.download', [
                        'format' => 'pdf',
                        'period_type' => 'tahunan',
                        'year' => 2026,
                    ]));
                $restrictedPdf->assertOk();
                $restrictedPdfBytes = $restrictedPdf->getContent();
                $this->assertStringStartsWith('%PDF-1.4', $restrictedPdfBytes);
                $this->assertStringNotContainsString('Taruna Rahasia Download', $restrictedPdfBytes);
                $this->assertStringNotContainsString('Judul Kasus Rahasia Unduhan', $restrictedPdfBytes);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_super_admin_can_export_and_import_identities_and_counseling_records(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        // Identitas Export/Import (Excel .xlsx) allows Super Admin, Psikologi, and Staff;
        // Pencatatan Konseling (bk.create) has no Export/Import panel; Rekap Data Kasus (bk.index) uses Excel (.xlsx) for Super Admin & Psikologi
        $this->actingAs($superAdmin)->get(route('bk.identitas'))->assertOk()->assertSee('Export Identitas (Excel)')->assertSee('Template Excel')->assertSee('Import Excel');
        $this->actingAs($superAdmin)->get(route('bk.index'))->assertOk()->assertSee('Export Kasus (Excel)')->assertSee('Template Excel')->assertSee('Import Excel');
        $this->actingAs($superAdmin)->get(route('bk.create'))->assertOk()->assertDontSee('Export Kasus (Excel)')->assertDontSee('Export & Import');

        $this->actingAs($psikologi)->get(route('bk.identitas'))->assertOk()->assertSee('Export Identitas (Excel)');
        $this->actingAs($psikologi)->get(route('bk.index'))->assertOk()->assertSee('Export Kasus (Excel)');
        $this->actingAs($psikologi)->get(route('bk.create'))->assertOk()->assertDontSee('Export Kasus (Excel)')->assertDontSee('Export & Import');

        $this->actingAs($staff)->get(route('bk.identitas'))->assertOk()->assertSee('Export Identitas (Excel)');
        $this->actingAs($staff)->get(route('bk.create'))->assertOk()->assertDontSee('Export Kasus (Excel)');

        $this->actingAs($atasan)->get(route('bk.identitas.export'))->assertForbidden();
        $this->actingAs($atasan)->get(route('bk.identitas.template'))->assertForbidden();
        $this->actingAs($atasan)->post(route('bk.identitas.import'))->assertForbidden();

        foreach ([$staff, $atasan] as $restrictedCaseUser) {
            $this->actingAs($restrictedCaseUser)->get(route('bk.export'))->assertForbidden();
            $this->actingAs($restrictedCaseUser)->get(route('bk.template'))->assertForbidden();
            $this->actingAs($restrictedCaseUser)->post(route('bk.import'))->assertForbidden();
        }

        // Seed existing Identity & Record and verify Excel (.xlsx) Export + Template
        $existingIdentity = Identity::factory()->create([
            'full_name' => 'Taruna Eksport',
            'cover_name' => 'Bayangan Timur',
            'gender' => 'Laki-laki',
            'prodi' => 'Agen',
            'tingkat' => 'Muda',
        ]);

        $counselorName = PsychologistItem::names()[0] ?? 'Bella Kissela, M. Psi., Psikolog.';
        $existingRecord = CounselingRecord::factory()->create([
            'identity_id' => $existingIdentity->id,
            'student_name' => 'Taruna Eksport',
            'case_category' => CaseCategory::Akademik->value,
            'case_title' => 'Masalah Fokus Belajar',
            'severity' => CaseSeverity::Medium->value,
            'status' => CaseStatus::Monitoring->value,
            'counselor_name' => $counselorName,
        ]);

        $identitasExport = $this->actingAs($staff)->get(route('bk.identitas.export'));
        $identitasExport->assertOk();
        $identitasExport->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $identitasExport->headers->get('Content-Disposition'));
        $identitasSheetXml = $this->readXlsxWorksheetXml((string) $identitasExport->getContent());
        $this->assertStringContainsString('Nama Lengkap', $identitasSheetXml);
        $this->assertStringContainsString('Taruna Eksport', $identitasSheetXml);

        $identitasTemplate = $this->actingAs($staff)->get(route('bk.identitas.template'));
        $identitasTemplate->assertOk();
        $identitasTemplate->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $identitasTemplate->headers->get('Content-Disposition'));
        $identitasTemplateXml = $this->readXlsxWorksheetXml((string) $identitasTemplate->getContent());
        $this->assertStringContainsString('Nama Lengkap', $identitasTemplateXml);

        // Reject CSV upload cleanly when Excel (.xlsx) is required
        $rejectedCsv = UploadedFile::fake()->createWithContent('identitas.csv', "full_name,gender\nDummy,Laki-laki");
        $this->actingAs($staff)
            ->post(route('bk.identitas.import'), ['import_file' => $rejectedCsv])
            ->assertSessionHasErrors('import_file');

        // Staff Admin imports Identity Excel (.xlsx) workbook (creating 1 & updating 1, including Excel date serial)
        $excelService = app(\App\Services\ExcelExportService::class);
        $identityXlsxBytes = $excelService->buildXlsx(
            'Data Identitas',
            ['Nama Lengkap', 'Nama Cover', 'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'Prodi', 'Tingkat', 'Email'],
            [
                ['Taruna Eksport', 'Bayangan Timur', 'Bandung', 38153, 'Laki-laki', 'Agen', 'Madya', 'taruna.update@caji.ac.id'],
                ['Sari Puspita', 'Melati Putih', 'Surabaya', '2005-08-20', 'Perempuan', 'Analis', 'Muda', 'sari@caji.ac.id'],
            ]
        );
        $identityFile = UploadedFile::fake()->createWithContent('identitas.xlsx', $identityXlsxBytes);

        $this->actingAs($staff)
            ->post(route('bk.identitas.import'), ['import_file' => $identityFile])
            ->assertRedirect(route('bk.identitas'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('identities', [
            'full_name' => 'Taruna Eksport',
            'tingkat' => 'Madya',
            'email' => 'taruna.update@caji.ac.id',
        ]);
        $this->assertDatabaseHas('identities', [
            'full_name' => 'Sari Puspita',
            'cover_name' => 'Melati Putih',
            'prodi' => 'Analis',
        ]);

        // Export Case Excel (.xlsx) & Template (.xlsx) (Psikolog/Konselor & Super Admin)
        $caseExport = $this->actingAs($psikologi)->get(route('bk.export'));
        $caseExport->assertOk();
        $caseExport->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $caseExport->headers->get('Content-Disposition'));
        $caseSheetXml = $this->readXlsxWorksheetXml((string) $caseExport->getContent());
        $this->assertStringContainsString('Kode Kasus', $caseSheetXml);
        $this->assertStringContainsString($existingRecord->case_code, $caseSheetXml);

        $caseTemplate = $this->actingAs($psikologi)->get(route('bk.template'));
        $caseTemplate->assertOk();
        $caseTemplate->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $caseTemplate->headers->get('Content-Disposition'));
        $caseTemplateXml = $this->readXlsxWorksheetXml((string) $caseTemplate->getContent());
        $this->assertStringContainsString('Rangkuman Konseling', $caseTemplateXml);

        // Import Case Excel (.xlsx) by Psikolog/Konselor (updating existing by case_code + creating 1 linked to Sari Puspita)
        $akademikCat = CaseCategory::Akademik->value;
        $resolvedStatus = CaseStatus::Resolved->value;
        $monitoringStatus = CaseStatus::Monitoring->value;
        $caseXlsxBytes = $excelService->buildXlsx(
            'Rekap Data Kasus',
            [
                'Kode Kasus',
                'Nama Lengkap',
                'NIT',
                'Jabatan',
                'Prodi',
                'Tingkat',
                'L/P',
                'Kategori Case',
                'Judul Masalah',
                'Deskripsi Masalah',
                'Hasil Konseling',
                'Urgensi',
                'Penanganan',
                'Rencana',
                'Status',
                'Tanggal Konseling',
                'Rangkuman Konseling',
                'Psikolog',
            ],
            [
                [
                    $existingRecord->case_code,
                    'Taruna Eksport',
                    'Bayangan Timur',
                    'Taruna',
                    'Agen',
                    'Madya',
                    'L',
                    $akademikCat,
                    'Masalah Fokus Diperbarui',
                    'Deskripsi diperbarui',
                    'Hasil diperbarui',
                    'Berat',
                    'Pendampingan lanjutan',
                    'Evaluasi pekan depan',
                    $resolvedStatus,
                    '2026-11-28',
                    'Rangkuman diperbarui',
                    $counselorName,
                ],
                [
                    '',
                    'Sari Puspita',
                    'Melati Putih',
                    'Taruna',
                    'Analis',
                    'Muda',
                    'P',
                    $akademikCat,
                    'Adaptasi Jadwal Kuliah',
                    'Kesulitan manajemen waktu',
                    'Sesi konseling awal',
                    'Sedang',
                    'Latihan jadwal harian',
                    'Cek 2 minggu lagi',
                    $monitoringStatus,
                    '2026-11-29',
                    'Klien kooperatif dan berkomitmen menjalankan jadwal',
                    $counselorName,
                ],
            ]
        );
        $caseFile = UploadedFile::fake()->createWithContent('kasus.xlsx', $caseXlsxBytes);

        $this->actingAs($psikologi)
            ->post(route('bk.import'), ['import_file' => $caseFile])
            ->assertRedirect(route('bk.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('counseling_records', [
            'id' => $existingRecord->id,
            'case_code' => $existingRecord->case_code,
            'case_title' => 'Masalah Fokus Diperbarui',
            'status' => $resolvedStatus,
        ]);

        $importedIdentity = Identity::where('full_name', 'Sari Puspita')->firstOrFail();
        $this->assertDatabaseHas('counseling_records', [
            'identity_id' => $importedIdentity->id,
            'student_name' => 'Sari Puspita',
            'case_title' => 'Adaptasi Jadwal Kuliah',
        ]);
    }

    private function readDocxDocumentXml(string $docxBinary): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'test_docx_');
        $this->assertNotFalse($tmp);
        file_put_contents((string) $tmp, $docxBinary);

        $zip = new \ZipArchive();
        $opened = $zip->open((string) $tmp);
        $this->assertTrue($opened === true, 'DOCX download must be a valid ZIP archive');
        $xml = (string) $zip->getFromName('word/document.xml');
        $logo = $zip->getFromName('word/media/logo_stin.png');
        $zip->close();
        @unlink((string) $tmp);

        $this->assertNotSame('', $xml);
        $this->assertNotFalse($logo, 'DOCX archive must embed logo-stin.png');

        return $xml;
    }

    private function readXlsxWorksheetXml(string $xlsxBinary): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        $this->assertNotFalse($tmp);
        file_put_contents((string) $tmp, $xlsxBinary);

        $zip = new \ZipArchive();
        $opened = $zip->open((string) $tmp);
        $this->assertTrue($opened === true, 'XLSX download must be a valid ZIP archive');
        $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $styles = $zip->getFromName('xl/styles.xml');
        $zip->close();
        @unlink((string) $tmp);

        $this->assertNotSame('', $xml);
        $this->assertNotFalse($styles, 'XLSX archive must include xl/styles.xml');

        return $xml;
    }

    public function test_security_headers_login_rate_limiting_formula_sanitization_and_a4_pdf(): void
    {
        $superAdmin = User::factory()->create([
            'nip' => '198001012005019999',
            'role' => UserRole::SuperAdmin->value,
            'password' => 'SuperAman123',
        ]);

        // 1. Security headers on login and authenticated routes + no-store cache control
        $loginRes = $this->get(route('login'))->assertOk();
        $loginRes->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $loginRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $loginRes->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($loginRes->headers->get('Content-Security-Policy'));
        $this->assertNotEmpty($loginRes->headers->get('Permissions-Policy'));

        $dashRes = $this->actingAs($superAdmin)->get(route('bk.dashboard'))->assertOk();
        $this->assertStringContainsString('no-store', (string) $dashRes->headers->get('Cache-Control'));

        // 2. Formula injection sanitization in Identity Excel (.xlsx) export
        Identity::factory()->create([
            'full_name' => '=HYPERLINK("http://evil.test","Klik")',
            'cover_name' => '+CMD|calc',
            'gender' => 'Laki-laki',
        ]);
        $xlsxRes = $this->actingAs($superAdmin)->get(route('bk.identitas.export'))->assertOk();
        $sheetXml = $this->readXlsxWorksheetXml((string) $xlsxRes->getContent());
        $this->assertStringContainsString('&apos;=HYPERLINK', $sheetXml);
        $this->assertStringContainsString('&apos;+CMD|calc', $sheetXml);

        // 3. Period BK report PDF strictly uses ISO A4 MediaBox + CropBox, includes page numbering,
        //    and never separates any section heading from its content across pages
        CounselingRecord::factory()->count(6)->create([
            'counseling_date' => now()->format('Y-m-d'),
            'counselor_name' => PsychologistItem::names()[0] ?? 'Bella Kissela, M. Psi., Psikolog.',
        ]);

        $pdfRes = $this->actingAs($superAdmin)->get(route('bk.report.download', [
            'format' => 'pdf',
            'period_type' => 'bulanan',
            'month' => now()->format('Y-m'),
        ]))->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $pdfBytes = (string) $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfBytes);
        $this->assertStringContainsString('/MediaBox [0 0 595.28 841.89]', $pdfBytes);
        $this->assertStringContainsString('/CropBox [0 0 595.28 841.89]', $pdfBytes);
        $this->assertStringContainsString('Halaman 1 dari', $pdfBytes);

        preg_match_all('/stream\n(.*?)\nendstream/s', $pdfBytes, $streamMatches);
        $pageStreams = array_values(array_filter(
            $streamMatches[1] ?? [],
            static fn (string $stream): bool => str_contains($stream, 'Halaman ')
        ));
        $this->assertNotEmpty($pageStreams);

        $findPageIndex = static function (array $streams, string $needle): int {
            foreach ($streams as $idx => $content) {
                if (str_contains($content, $needle)) {
                    return $idx;
                }
            }

            return -1;
        };

        $this->assertSame(
            $findPageIndex($pageStreams, 'Tingkat Urgensi & Sebaran per Prodi'),
            $findPageIndex($pageStreams, 'Prodi / Unit'),
            'Section III heading must stay on the same page as its dual tables.'
        );
        $this->assertSame(
            $findPageIndex($pageStreams, 'Daftar Rincian Kasus & Layanan Konseling'),
            $findPageIndex($pageStreams, 'Tindak Lanjut & Rencana'),
            'Section IV heading must stay on the same page as its table header and first row.'
        );
        $this->assertSame(
            $findPageIndex($pageStreams, '(Penutup)'),
            $findPageIndex($pageStreams, '(Bogor, '),
            'Closing section heading must stay on the same page as the signature block.'
        );

        // 4. Cannot demote the last remaining Super Admin
        $this->actingAs($superAdmin)
            ->put(route('users.update', $superAdmin), [
                'name' => $superAdmin->name,
                'nip' => $superAdmin->nip,
                'role' => UserRole::Staff->value,
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');
        $this->assertSame(UserRole::SuperAdmin, $superAdmin->fresh()->role);

        // 5. Login brute-force protection locks out after 5 consecutive failed attempts
        auth()->logout();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.submit'), [
                'nip' => '198001012005019999',
                'password' => 'salah-terus',
            ])->assertSessionHasErrors('nip');
        }

        $locked = $this->post(route('login.submit'), [
            'nip' => '198001012005019999',
            'password' => 'SuperAman123',
        ]);
        $locked->assertSessionHasErrors('nip');
        $this->assertGuest();
    }

    public function test_login_page_does_not_autofill_demo_credentials_in_local_environment(): void
    {
        $originalEnv = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $this->get(route('login'))
                ->assertOk()
                ->assertDontSee('198001012005011001', false)
                ->assertDontSee('value="password"', false)
                ->assertDontSee('btn-autofill-super-admin', false)
                ->assertDontSee('Auto-fill Demo Super Admin', false);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_identity_read_only_print_preview_and_pdf_download(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        $identity = Identity::factory()->create([
            'full_name' => 'Taruna Bagas Pratama',
            'cover_name' => 'Samaran Elang',
            'birth_place' => 'Semarang',
            'birth_date' => '2004-05-12',
            'gender' => 'Laki-laki',
            'religion' => 'Islam',
            'ethnicity' => 'Jawa',
            'address' => 'Jl. Merpati No. 18, Bogor',
            'whatsapp_number' => '081234567890',
            'email' => 'bagas.pratama@example.ac.id',
            'prodi' => 'Agen Intelijen',
            'tingkat' => 'Taruna Tingkat III',
            'child_order' => 2,
            'total_siblings' => 4,
            'educations' => [
                ['level' => 'SD', 'institution' => 'SDN Harapan 01', 'entry_year' => '2010', 'graduation_year' => '2016'],
                ['level' => 'SMP', 'institution' => 'SMPN Cendekia 02', 'entry_year' => '2016', 'graduation_year' => '2019'],
                ['level' => 'SMA', 'institution' => 'SMAN Nusantara 03', 'entry_year' => '2019', 'graduation_year' => '2022'],
            ],
            'father_name' => 'Hendra Wijaya',
            'father_age' => 52,
            'father_education' => 'S1 Hukum',
            'father_religion' => 'Islam',
            'father_ethnicity' => 'Jawa',
            'father_occupation' => 'ASN',
            'father_marriage_order' => 1,
            'father_address' => 'Semarang',
            'mother_name' => 'Siti Aminah',
            'mother_age' => 49,
            'mother_education' => 'D3 Kebidanan',
            'mother_religion' => 'Islam',
            'mother_ethnicity' => 'Jawa',
            'mother_occupation' => 'Bidan',
            'mother_marriage_order' => 1,
            'mother_address' => 'Semarang',
            'health_history' => [
                'chronic_illness' => ['answer' => 'Ya', 'notes' => 'Asma bronkial ringan'],
                'hospitalized_or_surgery' => ['answer' => 'Tidak', 'notes' => ''],
                'allergy' => ['answer' => 'Tidak', 'notes' => ''],
                'routine_medication' => ['answer' => 'Tidak', 'notes' => ''],
                'psychologist_visit' => ['answer' => 'Tidak', 'notes' => ''],
                'severe_trauma' => ['answer' => 'Tidak', 'notes' => ''],
                'severe_problem' => ['answer' => 'Tidak', 'notes' => ''],
                'family_mental_disorder' => ['answer' => 'Tidak', 'notes' => ''],
            ],
        ]);

        CounselingRecord::factory()->create([
            'identity_id' => $identity->id,
            'student_name' => $identity->full_name,
            'student_id_number' => 'NIT-2026-009',
            'homeroom_teacher' => $identity->prodi,
        ]);

        // Directory page exposes direct Cetak trigger + PDF download, without any Pratinjau Cetak route/button
        $this->actingAs($staff)
            ->get(route('bk.identitas'))
            ->assertOk()
            ->assertDontSee('Pratinjau Cetak')
            ->assertSee("cetakIdentitasDirektori({$identity->id})", false)
            ->assertSee("identity-sheet-tpl-{$identity->id}", false)
            ->assertSee('FORM RIWAYAT HIDUP')
            ->assertSee(route('bk.identitas.download', $identity), false)
            ->assertDontSee('contenteditable', false);

        // Detail page exposes direct Cetak (window.print) + embedded .print-only sheet + PDF download, without Pratinjau Cetak
        $this->actingAs($staff)
            ->get(route('bk.identitas.show', $identity))
            ->assertOk()
            ->assertDontSee('Pratinjau Cetak')
            ->assertSee('id="btn-cetak-identitas"', false)
            ->assertSee('onclick="window.print()"', false)
            ->assertSee('FORM RIWAYAT HIDUP')
            ->assertSee('INFORMASI PRIBADI TARUNA')
            ->assertSee('DATA DIRI')
            ->assertSee('Taruna Bagas Pratama')
            ->assertSee('NIT-2026-009')
            ->assertSee('Saya adalah anak ke 2 dari 4 bersaudara.')
            ->assertSee('RIWAYAT PENDIDIKAN')
            ->assertSee('SDN Harapan 01')
            ->assertSee('IDENTITAS KELUARGA')
            ->assertSee('Hendra Wijaya')
            ->assertSee('RIWAYAT KESEHATAN FISIK DAN PSIKOLOGIS')
            ->assertSee('Asma bronkial ringan')
            ->assertSee('Beri tanda centang')
            ->assertSee(route('bk.identitas.download', $identity), false)
            ->assertDontSee('contenteditable', false);

        // Removed print preview endpoint no longer exists
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('bk.identitas.print'));

        // PDF Download endpoint
        $pdfResponse = $this->actingAs($psikologi)
            ->get(route('bk.identitas.download', $identity));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('.pdf', (string) $pdfResponse->headers->get('Content-Disposition'));

        $pdfBinary = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfBinary);
        $this->assertStringContainsString('/MediaBox [0 0 595.28 841.89]', (string) $pdfBinary);
        $this->assertStringContainsString('FORM RIWAYAT HIDUP', (string) $pdfBinary);
        $this->assertStringContainsString('Taruna Bagas Pratama', (string) $pdfBinary);
        $this->assertStringContainsString('NIT-2026-009', (string) $pdfBinary);
        $this->assertStringContainsString('Asma bronkial ringan', (string) $pdfBinary);

        // Role 'atasan' is forbidden from identity download
        $this->actingAs($atasan)
            ->get(route('bk.identitas.download', $identity))
            ->assertForbidden();
    }

    public function test_catat_jadwal_accessible_by_super_admin_psikologi_and_staff_with_valid_rooms_and_psychologists(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        $psychologists = PsychologistItem::allResolved();
        $firstPsychologist = $psychologists->first()->name;
        $secondPsychologist = $psychologists->last()->name;

        // Super Admin, Psikolog, and Staff Admin see Catat Jadwal sidebar link, phone field & room/psychologist options
        foreach ([$superAdmin, $psikologi, $staff] as $authorizedUser) {
            $this->actingAs($authorizedUser)
                ->get(route('schedules.index'))
                ->assertOk()
                ->assertSee('Catat Jadwal')
                ->assertSee('Nomor Telepon')
                ->assertSee(CounselingSchedule::ROOM_1)
                ->assertSee(CounselingSchedule::ROOM_2)
                ->assertSee($firstPsychologist)
                ->assertSee($secondPsychologist);
        }

        // Atasan is forbidden from accessing /jadwal routes and does not see sidebar link
        $this->actingAs($atasan)
            ->get(route('bk.dashboard'))
            ->assertOk()
            ->assertDontSee('Catat Jadwal');

        $this->actingAs($atasan)
            ->get(route('schedules.index'))
            ->assertForbidden();

        // Staff Admin records a schedule in Ruang Konseling 1
        $this->actingAs($staff)
            ->post(route('schedules.store'), [
                'name' => 'Taruna Dimas Arya',
                'phone_number' => '081234567890',
                'schedule_date' => '2026-12-08',
                'schedule_time' => '09:30',
                'location' => CounselingSchedule::ROOM_1,
                'counselor_name' => $firstPsychologist,
                'counselor_phone_number' => '085299998888',
            ])
            ->assertRedirect(route('schedules.index'));

        $this->assertDatabaseHas('counseling_schedules', [
            'name' => 'Taruna Dimas Arya',
            'phone_number' => '081234567890',
            'schedule_time' => '09:30',
            'location' => CounselingSchedule::ROOM_1,
            'counselor_name' => $firstPsychologist,
            'counselor_phone_number' => '085299998888',
            'created_by' => $staff->id,
        ]);

        // Schedule list renders both participant & psychologist phone numbers
        $this->actingAs($staff)
            ->get(route('schedules.index'))
            ->assertOk()
            ->assertSee('Nomor Telepon Peserta')
            ->assertSee('Nomor Telepon Psikolog')
            ->assertSee('081234567890')
            ->assertSee('085299998888');

        // Reject missing phone_number, missing counselor_phone_number, invalid room, and unregistered counselor
        $this->actingAs($psikologi)
            ->post(route('schedules.store'), [
                'name' => 'Taruna Uji Validasi',
                'phone_number' => '',
                'schedule_date' => '2026-12-08',
                'schedule_time' => '10:00',
                'location' => 'Ruang Sembarang',
                'counselor_name' => 'Psikolog Tidak Terdaftar',
                'counselor_phone_number' => '',
            ])
            ->assertSessionHasErrors(['phone_number', 'location', 'counselor_name', 'counselor_phone_number']);

        // Follow validation redirect on /jadwal so flashed old input is consumed before opening edit
        $this->actingAs($psikologi)
            ->get(route('schedules.index'))
            ->assertOk();

        // Super Admin & Psikolog can edit/update phone numbers, room & psychologist
        $schedule = CounselingSchedule::where('name', 'Taruna Dimas Arya')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(route('schedules.edit', $schedule))
            ->assertOk()
            ->assertSee('Edit Jadwal Konseling')
            ->assertSee('Taruna Dimas Arya')
            ->assertSee('081234567890')
            ->assertSee('085299998888');

        $this->actingAs($psikologi)
            ->put(route('schedules.update', $schedule), [
                'name' => 'Taruna Dimas Arya Putra',
                'phone_number' => '089876543210',
                'schedule_date' => '2026-12-09',
                'schedule_time' => '14:00',
                'location' => CounselingSchedule::ROOM_2,
                'counselor_name' => $secondPsychologist,
                'counselor_phone_number' => '081377776666',
            ])
            ->assertRedirect(route('schedules.index'));

        $this->assertDatabaseHas('counseling_schedules', [
            'id' => $schedule->id,
            'name' => 'Taruna Dimas Arya Putra',
            'phone_number' => '089876543210',
            'schedule_time' => '14:00',
            'location' => CounselingSchedule::ROOM_2,
            'counselor_name' => $secondPsychologist,
            'counselor_phone_number' => '081377776666',
        ]);

        // Super Admin can delete a schedule; Atasan is forbidden from deleting
        $this->actingAs($atasan)
            ->delete(route('schedules.destroy', $schedule))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->delete(route('schedules.destroy', $schedule))
            ->assertRedirect(route('schedules.index'));

        $this->assertDatabaseMissing('counseling_schedules', ['id' => $schedule->id]);
    }

    public function test_whatsapp_schedule_reminder_formatting_scheduler_and_gateway_delivery(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        $schedule = CounselingSchedule::create([
            'name' => 'saripeh',
            'phone_number' => '085121393223',
            'schedule_date' => '2026-12-08',
            'schedule_time' => '16:35',
            'location' => CounselingSchedule::ROOM_1,
            'counselor_name' => 'Bella Kissela, M.Psi., Psikolog.',
            'counselor_phone_number' => '085299998888',
            'created_by' => $staff->id,
        ]);

        // Phone normalization and 60-minute end-time range
        $this->assertSame('6285121393223', CounselingSchedule::normalizeWhatsappNumber($schedule->phone_number));
        $this->assertSame('16:35 - 17:35', $schedule->formattedTimeRange());

        $service = app(WhatsAppService::class);
        $message = $service->buildReminderMessage($schedule);

        $expectedMessage = implode("\n", [
            'Selamat pagi, saripeh.',
            '',
            'Menginformasikan bahwa jadwal sesi konseling kamu telah ditetapkan dengan detail berikut:',
            '',
            '• Hari/Tanggal: Selasa, 08 Desember 2026',
            '• Waktu: 16:35 - 17:35 WIB',
            '• Tempat: Ruang Konseling 1 Bimbingan Konseling',
            '• Konselor: Bella Kissela, M.Psi., Psikolog.',
            '',
            '*Catatan:*',
            'Wajib lapor kepada Piket Pawas yang bertugas bahwa akan ke Bimbingan Konseling. Silahkan hadir 5–10 menit sebelum jadwal dimulai.',
            '',
            'Terima kasih.',
        ]);

        $this->assertSame($expectedMessage, $message);
        $this->assertStringStartsWith('https://wa.me/6285121393223?text=', $service->buildClickToChatUrl($schedule));

        // When WHATSAPP_API_TOKEN is empty, manual trigger records failure & exposes wa.me fallback link
        config([
            'services.whatsapp.driver' => 'fonnte',
            'services.whatsapp.endpoint' => 'https://api.fonnte.com/send',
            'services.whatsapp.token' => '',
            'services.whatsapp.sender' => '085710044423',
        ]);

        $this->actingAs($staff)
            ->post(route('schedules.send-whatsapp', $schedule))
            ->assertRedirect(route('schedules.index'))
            ->assertSessionHas('error');

        $this->actingAs($staff)
            ->get(route('schedules.index'))
            ->assertOk()
            ->assertSee('Kirim WA')
            ->assertDontSee('WA App')
            ->assertDontSee('Kirim via Aplikasi WA');

        $this->assertSame('failed', $schedule->fresh()->whatsapp_status);

        // Atasan is forbidden from triggering WhatsApp send
        $this->actingAs($atasan)
            ->post(route('schedules.send-whatsapp', $schedule))
            ->assertForbidden();

        // With gateway token configured, scheduled daily 08:00 WIB command sends only on the scheduled date
        config([
            'services.whatsapp.token' => 'test-fonnte-token-085710044423',
        ]);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => true, 'id' => ['msg-1']], 200),
        ]);

        // One day before scheduled date (2026-12-07 08:00 WIB): does not send yet
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 0, 0, 'Asia/Jakarta'));
        try {
            $earlyCode = Artisan::call('schedules:send-reminders');
            $this->assertSame(0, $earlyCode);
        } finally {
            Carbon::setTestNow();
        }
        Http::assertNothingSent();

        // On scheduled date at 08:00 WIB (2026-12-08 08:00 WIB): sends once to both participant & psychologist
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 8, 0, 0, 'Asia/Jakarta'));
        try {
            $exitCode = Artisan::call('schedules:send-reminders');
            $this->assertSame(0, $exitCode);
        } finally {
            Carbon::setTestNow();
        }

        Http::assertSentCount(2);
        Http::assertSent(function ($request) use ($expectedMessage): bool {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->header('Authorization') === ['test-fonnte-token-085710044423']
                && $request['target'] === '6285121393223'
                && $request['message'] === $expectedMessage;
        });
        Http::assertSent(function ($request) use ($expectedMessage): bool {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->header('Authorization') === ['test-fonnte-token-085710044423']
                && $request['target'] === '6285299998888'
                && $request['message'] === $expectedMessage;
        });

        $schedule->refresh();
        $this->assertSame('sent', $schedule->whatsapp_status);
        $this->assertNotNull($schedule->whatsapp_sent_at);
        $this->assertNull($schedule->whatsapp_error);

        // Re-running command or clicking Kirim WA again does not duplicate 1x reminder
        Http::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 8, 5, 0, 'Asia/Jakarta'));
        try {
            Artisan::call('schedules:send-reminders');
            Artisan::call('schedules:send-reminders', ['--schedule' => $schedule->id]);
        } finally {
            Carbon::setTestNow();
        }
        Http::assertNothingSent();

        $this->actingAs($staff)
            ->post(route('schedules.send-whatsapp', $schedule))
            ->assertRedirect(route('schedules.index'))
            ->assertSessionHas('error');
        Http::assertNothingSent();

        // Once sent 1x, index shows Terkirim (1x) / Sudah 1x and hides Kirim WA
        $this->actingAs($staff)
            ->get(route('schedules.index'))
            ->assertOk()
            ->assertSee('Terkirim (1x)')
            ->assertSee('Sudah 1x')
            ->assertDontSee('Kirim WA');
    }

    public function test_local_baileys_whatsapp_gateway_qr_status_send_and_logout(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        // Local Baileys QR driver works without API token & exposes status + logout endpoints
        config([
            'services.whatsapp.driver' => 'local',
            'services.whatsapp.endpoint' => 'http://127.0.0.1:3001',
            'services.whatsapp.token' => '',
            'services.whatsapp.sender' => '085710044423',
        ]);

        Http::fake([
            'http://127.0.0.1:3001/status' => Http::response([
                'status' => 'qr',
                'connected' => false,
                'qrDataUrl' => 'data:image/png;base64,iVBORw0KGgo=',
                'phone' => null,
                'name' => null,
                'expectedSenderDisplay' => '085710044423',
                'senderMismatch' => false,
                'lastError' => null,
            ], 200),
            'http://127.0.0.1:3001/send' => Http::response([
                'status' => true,
                'id' => 'local-msg-1',
            ], 200),
            'http://127.0.0.1:3001/logout' => Http::response([
                'status' => true,
            ], 200),
        ]);

        $this->actingAs($staff)
            ->getJson(route('schedules.whatsapp.status'))
            ->assertOk()
            ->assertJsonPath('reachable', true)
            ->assertJsonPath('status', 'qr')
            ->assertJsonPath('qrDataUrl', 'data:image/png;base64,iVBORw0KGgo=');

        $this->actingAs($atasan)
            ->getJson(route('schedules.whatsapp.status'))
            ->assertForbidden();

        $secondSchedule = CounselingSchedule::create([
            'name' => 'Taruna Uji QR Lokal',
            'phone_number' => '085121393223',
            'schedule_date' => '2026-12-08',
            'schedule_time' => '10:00',
            'location' => CounselingSchedule::ROOM_2,
            'counselor_name' => 'Revina Mariska, M.Psi., Psikolog.',
            'counselor_phone_number' => '085299998888',
            'created_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->post(route('schedules.send-whatsapp', $secondSchedule))
            ->assertRedirect(route('schedules.index'))
            ->assertSessionHas('success');

        Http::assertSent(fn ($req): bool => $req->url() === 'http://127.0.0.1:3001/send' && $req['target'] === '6285121393223');
        Http::assertSent(fn ($req): bool => $req->url() === 'http://127.0.0.1:3001/send' && $req['target'] === '6285299998888');

        $this->assertSame('sent', $secondSchedule->fresh()->whatsapp_status);

        $this->actingAs($staff)
            ->post(route('schedules.whatsapp.logout'))
            ->assertRedirect(route('schedules.index'))
            ->assertSessionHas('success');
    }

    public function test_security_headers_and_xlsx_xxe_upload_protection(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);

        // Guest login screen enforces anti-clickjacking, anti-ad CSP & no third-party CDN scripts
        $loginRes = $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin')
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
            ->assertDontSee('cdn.tailwindcss.com', false);

        $csp = (string) $loginRes->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-src 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("worker-src 'none'", $csp);

        // Authenticated pages disable proxy/browser caching
        $dashRes = $this->actingAs($staff)
            ->get(route('bk.dashboard'))
            ->assertOk()
            ->assertDontSee('cdn.tailwindcss.com', false);
        $this->assertStringContainsString('no-store', (string) $dashRes->headers->get('Cache-Control'));

        // Excel importer rejects XML containing <!DOCTYPE / <!ENTITY (XXE prevention)
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'xxe') . '.xlsx';
        $zip = new \ZipArchive;
        $zip->open($tmpXlsx, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><worksheet><sheetData><row r="1"><c r="A1"><is><t>Nama</t></is></c></row></sheetData></worksheet>');
        $zip->close();

        try {
            $upload = new UploadedFile($tmpXlsx, 'malicious.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
            $result = app(\App\Services\ExcelExportService::class)->readXlsxFile($upload, ['nama' => 'full_name']);
            $this->assertSame([], $result['rows']);
            $this->assertNotNull($result['error']);
        } finally {
            @unlink($tmpXlsx);
        }
    }
}
