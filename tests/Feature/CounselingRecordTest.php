<?php

namespace Tests\Feature;

use App\Enums\CaseCategory;
use App\Enums\CaseSeverity;
use App\Enums\CaseStatus;
use App\Enums\UserRole;
use App\Models\CaseStatusItem;
use App\Models\CounselingRecord;
use App\Models\Identity;
use App\Models\ProdiItem;
use App\Models\PsychologistItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CounselingRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_counseling_records_and_monthly_summary(): void
    {
        $user = User::factory()->create(['role' => UserRole::SuperAdmin->value]);

        CounselingRecord::factory()->create([
            'student_name' => 'Aditya Pratama Putra',
            'case_category' => CaseCategory::Kehadiran->value,
            'incident_date' => '2026-11-01',
            'counseling_date' => '2026-11-02',
        ]);

        $this->actingAs($user)
            ->get(route('bk.dashboard'))
            ->assertStatus(200)
            ->assertSee('Aditya Pratama Putra');

        $response = $this->actingAs($user)->get(route('bk.index'));

        $response->assertStatus(200);
        $response->assertSee('Aditya Pratama Putra');
        $response->assertSee(CaseCategory::Kehadiran->value);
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
            'incident_date' => '2026-11-01',
            'handling_action' => 'Konseling belajar individual dan pemberian modul pendamping.',
            'follow_up' => 'Koordinasi dengan guru mata pelajaran dan evaluasi pekan depan.',
            'status' => CaseStatus::Monitoring->value,
            'counseling_date' => '2026-11-02',
            'counseling_summary' => 'Siswa menyusun jadwal belajar harian dan siap mengikuti klinik akademik.',
            'counselor_name' => 'Dra. Hj. Siti Nurhaliza, M.Pd.',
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
            'incident_date' => '2026-11-03',
            'handling_action' => 'Asesmen kompetensi dan penyusunan peta karier.',
            'follow_up' => 'Koordinasi dengan biro SDM.',
            'status' => CaseStatus::Resolved->value,
            'counseling_date' => '2026-11-03',
            'counseling_summary' => 'Pegawai menyepakati target pengembangan kompetensi tahunan.',
            'counselor_name' => 'Dra. Hj. Siti Nurhaliza, M.Pd.',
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
            'incident_date' => '2026-11-03',
            'handling_action' => 'Penanganan',
            'status' => CaseStatus::Monitoring->value,
            'counseling_date' => '2026-11-03',
            'counseling_summary' => 'Rangkuman',
            'counselor_name' => 'Dra. Hj. Siti Nurhaliza, M.Pd.',
        ];

        $response = $this->actingAs($psikologi)->post(route('bk.store'), $payload);
        $response->assertSessionHasErrors(['student_class', 'student_grade']);
    }

    public function test_can_search_by_name_category_date_and_month(): void
    {
        $user = User::factory()->create(['role' => UserRole::Staff->value]);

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
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        CounselingRecord::factory()->count(2)->create([
            'case_category' => CaseCategory::Kedisiplinan->value,
            'incident_date' => '2026-11-01',
            'counseling_date' => '2026-11-02',
            'status' => CaseStatus::Resolved->value,
        ]);

        CounselingRecord::factory()->create([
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

        $response = $this->actingAs($atasan)->get(route('bk.report', ['month' => '2026-11']));

        $response->assertOk();
        $response->assertViewHas('reportSummary', function (array $summary): bool {
            return $summary['total_cases'] === 3
                && $summary['active_categories_count'] === 2
                && $summary['resolved_count'] === 2
                && $summary['monitoring_count'] === 1;
        });

        $csvResponse = $this->actingAs($atasan)->get(route('bk.report.csv', ['month' => '2026-11']));
        $csvResponse->assertOk();
    }

    public function test_role_based_access_control_matches_requirements(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        // 1. Super Admin can access everything including User Management
        $this->actingAs($superAdmin)->get(route('bk.identitas'))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.create'))->assertOk();
        $this->actingAs($superAdmin)->get(route('bk.report'))->assertOk();
        $this->actingAs($superAdmin)->get(route('users.index'))->assertOk();

        // 2. Psikologi can access everything EXCEPT User Management
        $this->actingAs($psikologi)->get(route('bk.identitas'))->assertOk();
        $this->actingAs($psikologi)->get(route('bk.index'))->assertOk();
        $this->actingAs($psikologi)->get(route('bk.create'))->assertOk();
        $this->actingAs($psikologi)->get(route('bk.report'))->assertOk();
        $this->actingAs($psikologi)->get(route('users.index'))->assertForbidden();

        // 3. Staff can ONLY access Identitas and Rekap
        $this->actingAs($staff)->get(route('bk.identitas'))->assertOk();
        $this->actingAs($staff)->get(route('bk.index'))->assertOk();
        $this->actingAs($staff)->get(route('bk.create'))->assertForbidden();
        $this->actingAs($staff)->get(route('bk.report'))->assertForbidden();
        $this->actingAs($staff)->get(route('users.index'))->assertForbidden();

        // 4. Atasan can ONLY access Rekap and Laporan
        $this->actingAs($atasan)->get(route('bk.index'))->assertOk();
        $this->actingAs($atasan)->get(route('bk.report'))->assertOk();
        $this->actingAs($atasan)->get(route('bk.identitas'))->assertForbidden();
        $this->actingAs($atasan)->get(route('bk.create'))->assertForbidden();
        $this->actingAs($atasan)->get(route('users.index'))->assertForbidden();
    }

    public function test_admin_can_manage_case_categories_and_sync_existing_cases(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);

        // Create a new category
        $this->actingAs($admin)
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

        // Rename the category and verify existing record is automatically synchronized
        $this->actingAs($admin)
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

        // Show page renders all 4 segments
        $this->actingAs($staff)
            ->get(route('bk.identitas.show', $identity))
            ->assertOk()
            ->assertSee('Bayu Segara')
            ->assertSee('Elang Biru')
            ->assertSee('Bpk. Gunawan')
            ->assertSee('Ibu Kartini')
            ->assertSee('Larasati')
            ->assertSee('SMA Negeri 3 Bandung');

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

        // 1. Rekap filters match new rules: no Basis Filter Tanggal/Bulan, Prodi has Pegawai, Status has no Terbuka
        $this->actingAs($staff)
            ->get(route('bk.index'))
            ->assertOk()
            ->assertDontSee('Basis Filter Tanggal/Bulan')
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

        // 4. SuperAdmin manages Master Pilihan Psikolog
        $this->actingAs($superAdmin)
            ->post(route('psychologists.store'), [
                'name' => 'Dr. Maya Puspita, M.Psi.',
                'status' => PsychologistItem::STATUS_PSIKOLOG,
                'description' => 'Psikolog Klinis',
            ])
            ->assertRedirect(route('psychologists.index'));

        $psychologistItem = PsychologistItem::where('name', 'Dr. Maya Puspita, M.Psi.')->firstOrFail();
        $this->assertSame(PsychologistItem::STATUS_PSIKOLOG, $psychologistItem->status);

        // Index shows Edit link and edit page loads cleanly
        $this->actingAs($superAdmin)
            ->get(route('psychologists.index'))
            ->assertOk()
            ->assertSee(route('psychologists.edit', $psychologistItem));

        $this->actingAs($superAdmin)
            ->get(route('psychologists.edit', $psychologistItem))
            ->assertOk()
            ->assertSee('Dr. Maya Puspita, M.Psi.');

        // Non-SuperAdmin forbidden from psychologist edit page
        $this->actingAs($psikologi)->get(route('psychologists.edit', $psychologistItem))->assertForbidden();

        // Newly added psychologist shows in create form dropdown
        $this->actingAs($psikologi)
            ->get(route('bk.create'))
            ->assertOk()
            ->assertSee('Dr. Maya Puspita, M.Psi.');

        // Update psychologist name syncs counseling_records
        $record2 = CounselingRecord::factory()->create(['counselor_name' => 'Dr. Maya Puspita, M.Psi.']);
        $this->actingAs($superAdmin)
            ->put(route('psychologists.update', $psychologistItem), [
                'name' => 'Dr. Maya Puspita, M.Psi., Psikolog',
                'status' => PsychologistItem::STATUS_PSIKOLOG,
                'description' => 'Senior',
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
            'counselor_name' => 'Dra. Hj. Siti Nurhaliza, M.Pd.',
        ]);

        $record = CounselingRecord::where('identity_id', $identity->id)->first();
        $this->assertNotNull($record);
        $response->assertRedirect(route('bk.show', $record));

        $this->assertSame('Guntur Prakoso', $record->student_name);
        $this->assertSame('Teknologi', $record->student_class);
        $this->assertSame('L', $record->gender);
        $this->assertStringContainsString('Bpk. Prakoso', $record->parent_contact);
    }

    public function test_counseling_form_sections_and_unified_master_psychologist_status_work_correctly(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $psikologi = User::factory()->create(['role' => UserRole::Psikologi->value]);
        $staff = User::factory()->create(['role' => UserRole::Staff->value]);

        // Separate assistant psychologist master route no longer exists; unified under Master Pilihan Psikolog
        $this->actingAs($superAdmin)->get('/master-asisten-psikolog')->assertNotFound();
        $this->actingAs($psikologi)->get(route('psychologists.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('psychologists.index'))->assertForbidden();

        // SuperAdmin creates an Asisten Psikolog in the unified Master Pilihan Psikolog via status
        $this->actingAs($superAdmin)
            ->post(route('psychologists.store'), [
                'name' => 'Sinta Dewi, S.Psi.',
                'status' => PsychologistItem::STATUS_ASISTEN_PSIKOLOG,
                'description' => 'Asisten Psikolog Asesmen',
            ])
            ->assertRedirect(route('psychologists.index'));

        $assistant = PsychologistItem::where('name', 'Sinta Dewi, S.Psi.')->firstOrFail();
        $this->assertSame(PsychologistItem::STATUS_ASISTEN_PSIKOLOG, $assistant->status);
        $this->assertContains('Sinta Dewi, S.Psi.', PsychologistItem::assistantNames());
        $this->assertNotContains('Sinta Dewi, S.Psi.', PsychologistItem::psychologistNames());

        // Status filter in Master Pilihan Psikolog separates Psikolog vs Asisten Psikolog
        $this->actingAs($superAdmin)
            ->get(route('psychologists.index', ['status' => PsychologistItem::STATUS_ASISTEN_PSIKOLOG]))
            ->assertOk()
            ->assertSee('Sinta Dewi, S.Psi.')
            ->assertDontSee('Dra. Hj. Siti Nurhaliza, M.Pd.');

        $this->actingAs($superAdmin)
            ->get(route('psychologists.edit', $assistant))
            ->assertOk()
            ->assertSee('Sinta Dewi, S.Psi.')
            ->assertSee('Asisten Psikolog');

        // Create counseling form shows all sections & updated labels
        $this->actingAs($psikologi)
            ->get(route('bk.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Identitas',
                'Konselor',
                'Tanggal Konseling',
                'Pilihan Psikolog',
                'Pilihan Asisten Psikolog',
                'Masalah / Case &amp; Tanggal Kejadian',
                'Hasil Konseling',
                'Tindak Lanjut dan Rencana',
                'Rencana',
                'Kesimpulan',
                'Rangkuman Hasil Konseling',
            ], false)
            ->assertSee('Sinta Dewi, S.Psi.')
            ->assertDontSee('Pelaksanaan &amp; Rangkuman Konseling', false);

        // Save counseling record with counseling_result & assistant_psychologist_name
        $identity = Identity::factory()->create(['full_name' => 'Dewi Kartika']);

        $response = $this->actingAs($psikologi)->post(route('bk.store'), [
            'identity_id' => $identity->id,
            'counseling_date' => '2026-11-22',
            'counselor_name' => 'Dra. Hj. Siti Nurhaliza, M.Pd.',
            'assistant_psychologist_name' => 'Sinta Dewi, S.Psi.',
            'case_category' => CaseCategory::KeluargaPribadi->value,
            'incident_date' => '2026-11-21',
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

        // Renaming assistant psychologist in unified master syncs counseling records
        $this->actingAs($superAdmin)
            ->put(route('psychologists.update', $assistant), [
                'name' => 'Sinta Dewi, M.Psi.',
                'status' => PsychologistItem::STATUS_ASISTEN_PSIKOLOG,
                'description' => 'Diperbarui',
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
            'counselor_name' => 'Dra. Hj. Siti Nurhaliza, M.Pd.',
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
            'counselor_name' => 'Dra. Hj. Siti Nurhaliza, M.Pd.',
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
        $atasan = User::factory()->create(['role' => UserRole::Atasan->value]);

        // Q1 / Semester 1 / 2026
        CounselingRecord::factory()->create([
            'student_name' => 'Kasus Januari',
            'incident_date' => '2026-01-15',
            'counseling_date' => '2026-01-16',
        ]);
        // Q2 / Semester 1 / 2026
        CounselingRecord::factory()->create([
            'student_name' => 'Kasus Mei',
            'incident_date' => '2026-05-10',
            'counseling_date' => '2026-05-11',
        ]);
        // Q3 / Semester 2 / 2026
        CounselingRecord::factory()->create([
            'student_name' => 'Kasus Agustus',
            'incident_date' => '2026-08-20',
            'counseling_date' => '2026-08-21',
        ]);
        // Different Year (2025)
        CounselingRecord::factory()->create([
            'student_name' => 'Kasus Tahun Lalu',
            'incident_date' => '2025-12-05',
            'counseling_date' => '2025-12-06',
        ]);

        // 1. Per Bulan (Mei 2026) -> 1 record
        $this->actingAs($atasan)
            ->get(route('bk.report', ['period_type' => 'bulanan', 'month' => '2026-05']))
            ->assertOk()
            ->assertSee('Per Bulan')
            ->assertSee('Kasus Mei')
            ->assertDontSee('Kasus Januari')
            ->assertDontSee('Kasus Agustus');

        // 2. Per Triwulan (Triwulan I 2026) -> 1 record (Januari)
        $this->actingAs($atasan)
            ->get(route('bk.report', ['period_type' => 'triwulan', 'year' => 2026, 'quarter' => 1]))
            ->assertOk()
            ->assertSee('Triwulan I (Jan - Mar) 2026')
            ->assertSee('Kasus Januari')
            ->assertDontSee('Kasus Mei');

        // 3. Per Semester (Semester I 2026) -> 2 records (Januari + Mei)
        $this->actingAs($atasan)
            ->get(route('bk.report', ['period_type' => 'semester', 'year' => 2026, 'semester' => 1]))
            ->assertOk()
            ->assertSee('Semester I (Jan - Jun) 2026')
            ->assertSee('Kasus Januari')
            ->assertSee('Kasus Mei')
            ->assertDontSee('Kasus Agustus');

        // 4. Tahunan (Tahun 2026) -> 3 records (Januari + Mei + Agustus, excluding 2025)
        $this->actingAs($atasan)
            ->get(route('bk.report', ['period_type' => 'tahunan', 'year' => 2026]))
            ->assertOk()
            ->assertSee('Tahun 2026')
            ->assertSee('Kasus Januari')
            ->assertSee('Kasus Mei')
            ->assertSee('Kasus Agustus')
            ->assertDontSee('Kasus Tahun Lalu');

        // 5. CSV Export supports period_type=tahunan
        $csv = $this->actingAs($atasan)
            ->get(route('bk.report.csv', ['period_type' => 'tahunan', 'year' => 2026]));
        $csv->assertOk();
        $this->assertStringContainsString('Laporan-BK-Tahunan-2026.csv', (string) $csv->headers->get('content-disposition'));
    }
}
