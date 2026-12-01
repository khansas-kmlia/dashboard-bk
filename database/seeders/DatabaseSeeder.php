<?php

namespace Database\Seeders;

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
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $defaultUsers = [
            [
                'name' => 'Administrator Utama BK',
                'nip' => '198001012005011001',
                'email' => 'superadmin@bk.sch.id',
                'role' => UserRole::SuperAdmin->value,
                'password' => Hash::make('password'),
            ],
            [
                'name' => 'Dra. Hj. Siti Nurhaliza, M.Pd. (Psikolog/Konselor)',
                'nip' => '198204122008012002',
                'email' => 'psikologi@bk.sch.id',
                'role' => UserRole::Psikologi->value,
                'password' => Hash::make('konseling'),
            ],
            [
                'name' => 'Andi Saputra, A.Md. (Staff TU/BK)',
                'nip' => '198706152010011003',
                'email' => 'staff@bk.sch.id',
                'role' => UserRole::Staff->value,
                'password' => Hash::make('password'),
            ],
            [
                'name' => 'Drs. H. Mulyono, M.M.',
                'nip' => '197503202000011004',
                'email' => 'atasan@bk.sch.id',
                'role' => UserRole::Atasan->value,
                'password' => Hash::make('password'),
            ],
        ];

        foreach ($defaultUsers as $userData) {
            User::updateOrCreate(
                ['nip' => $userData['nip']],
                $userData
            );
        }

        ProdiItem::allResolved();
        CaseStatusItem::allResolved();
        PsychologistItem::allResolved();

        if (Identity::count() === 0) {
            $sampleIdentities = [
                [
                    'full_name' => 'Aditya Pratama Putra',
                    'cover_name' => 'Arjuna Senja',
                    'birth_place' => 'Jakarta',
                    'birth_date' => '2004-05-14',
                    'gender' => 'Laki-laki',
                    'religion' => 'Islam',
                    'ethnicity' => 'Jawa',
                    'address' => 'Jl. Merdeka No. 45, Jakarta Selatan',
                    'whatsapp_number' => '081234567890',
                    'email' => 'aditya.pratama@caji.ac.id',
                    'prodi' => 'Agen',
                    'tingkat' => 'Muda',
                    'father_name' => 'Bpk. Hendra Pratama',
                    'father_age' => 52,
                    'father_education' => 'D4 / S1',
                    'father_religion' => 'Islam',
                    'father_ethnicity' => 'Jawa',
                    'father_occupation' => 'Pegawai Negeri Sipil',
                    'father_marriage_order' => 1,
                    'father_children_count' => 2,
                    'father_address' => 'Jl. Merdeka No. 45, Jakarta Selatan',
                    'mother_name' => 'Ibu Ratna Sari',
                    'mother_age' => 48,
                    'mother_education' => 'D4 / S1',
                    'mother_religion' => 'Islam',
                    'mother_ethnicity' => 'Sunda',
                    'mother_occupation' => 'Guru SMA',
                    'mother_marriage_order' => 1,
                    'mother_children_count' => 2,
                    'mother_address' => 'Jl. Merdeka No. 45, Jakarta Selatan',
                    'child_order' => 1,
                    'total_siblings' => 2,
                    'siblings' => [
                        [
                            'name' => 'Aditya Pratama Putra',
                            'gender' => 'Laki-laki',
                            'age' => 22,
                            'education' => 'SMA / SMK / Sederajat',
                            'religion' => 'Islam',
                            'ethnicity' => 'Jawa',
                            'occupation' => 'Taruna',
                            'sibling_status' => 'Diri Sendiri',
                            'address' => 'Asrama Ksatrian',
                            'notes' => 'Anak pertama',
                        ],
                        [
                            'name' => 'Nadia Putri Pratama',
                            'gender' => 'Perempuan',
                            'age' => 17,
                            'education' => 'SMP / Sederajat',
                            'religion' => 'Islam',
                            'ethnicity' => 'Jawa',
                            'occupation' => 'Pelajar SMA',
                            'sibling_status' => 'Kandung',
                            'address' => 'Jl. Merdeka No. 45, Jakarta Selatan',
                            'notes' => 'Masih sekolah kelas XI',
                        ],
                    ],
                    'educations' => [
                        [
                            'level' => 'SD / MI / Sederajat',
                            'institution_name' => 'SD Negeri 01 Menteng',
                            'entry_year' => 2010,
                            'graduation_year' => 2016,
                        ],
                        [
                            'level' => 'SMP / MTs / Sederajat',
                            'institution_name' => 'SMP Negeri 1 Jakarta',
                            'entry_year' => 2016,
                            'graduation_year' => 2019,
                        ],
                        [
                            'level' => 'SMA / SMK / MA / Sederajat',
                            'institution_name' => 'SMA Negeri 8 Jakarta',
                            'entry_year' => 2019,
                            'graduation_year' => 2022,
                        ],
                    ],
                ],
                [
                    'full_name' => 'Clara Nathania',
                    'cover_name' => 'Kirana Bintang',
                    'birth_place' => 'Surabaya',
                    'birth_date' => '2005-08-21',
                    'gender' => 'Perempuan',
                    'religion' => 'Katolik',
                    'ethnicity' => 'Tionghoa-Jawa',
                    'address' => 'Jl. Diponegoro No. 12, Surabaya',
                    'whatsapp_number' => '081877889900',
                    'email' => 'clara.nathania@caji.ac.id',
                    'prodi' => 'Ekonomi',
                    'tingkat' => 'Mula/Pratama',
                    'father_name' => 'Bpk. Antonius Wibowo',
                    'father_age' => 54,
                    'father_education' => 'S2',
                    'father_religion' => 'Katolik',
                    'father_ethnicity' => 'Jawa',
                    'father_occupation' => 'Dosen',
                    'father_marriage_order' => 1,
                    'father_children_count' => 1,
                    'father_address' => 'Jl. Diponegoro No. 12, Surabaya',
                    'mother_name' => 'Ibu Maria Fransiska',
                    'mother_age' => 50,
                    'mother_education' => 'D4 / S1',
                    'mother_religion' => 'Katolik',
                    'mother_ethnicity' => 'Jawa',
                    'mother_occupation' => 'Wiraswasta',
                    'mother_marriage_order' => 1,
                    'mother_children_count' => 1,
                    'mother_address' => 'Jl. Diponegoro No. 12, Surabaya',
                    'child_order' => 1,
                    'total_siblings' => 1,
                    'siblings' => [],
                    'educations' => [
                        [
                            'level' => 'SD / MI / Sederajat',
                            'institution_name' => 'SDK Santa Maria Surabaya',
                            'entry_year' => 2011,
                            'graduation_year' => 2017,
                        ],
                        [
                            'level' => 'SMP / MTs / Sederajat',
                            'institution_name' => 'SMPK Angelus Custos',
                            'entry_year' => 2017,
                            'graduation_year' => 2020,
                        ],
                        [
                            'level' => 'SMA / SMK / MA / Sederajat',
                            'institution_name' => 'SMAK St. Louis 1 Surabaya',
                            'entry_year' => 2020,
                            'graduation_year' => 2023,
                        ],
                    ],
                ],
            ];

            foreach ($sampleIdentities as $identityData) {
                Identity::create($identityData);
            }
        }

        if (CounselingRecord::count() > 0) {
            return;
        }

        $now = Carbon::now();
        $currentMonth = $now->format('Y-m');
        $prevMonth = (clone $now)->subMonth()->format('Y-m');

        $records = [
            [
                'case_code' => 'BK-'.$now->format('Ym').'-001',
                'student_name' => 'Aditya Pratama Putra',
                'student_id_number' => '24101101',
                'homeroom_teacher' => 'Taruna',
                'student_class' => 'Agen',
                'student_grade' => 'Muda',
                'gender' => 'L',
                'parent_contact' => 'Bpk. Pratama (0812-3456-7890)',
                'case_category' => CaseCategory::Kehadiran->value,
                'case_title' => 'Terlambat hadir sekolah 4 kali berturut-turut pada jam pertama',
                'problem_description' => 'Siswa datang terlambat lebih dari 20 menit selama 4 hari berturut-turut pada pekan pertama bulan ini. Berdasarkan laporan guru piket, siswa tampak mengantuk saat tiba di sekolah.',
                'severity' => CaseSeverity::Medium->value,
                'incident_date' => $currentMonth.'-01',
                'handling_action' => 'Pemanggilan siswa ke ruang BK untuk konseling individual dan identifikasi pola tidur serta aktivitas malam di rumah.',
                'follow_up' => 'Koordinasi dengan orang tua terkait pembatasan penggunaan gawai di atas pukul 21.30 WIB serta pemantauan presensi selama 2 minggu ke depan.',
                'status' => CaseStatus::Monitoring->value,
                'counseling_date' => $currentMonth.'-02',
                'counseling_summary' => 'Siswa mengakui sering bermain game online hingga pukul 01.00 dini hari sehingga sulit bangun pagi. Siswa berkomitmen membuat jadwal tidur teratur dan menyerahkan HP kepada orang tua malam hari.',
                'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
            ],
            [
                'case_code' => 'BK-'.$now->format('Ym').'-002',
                'student_name' => 'Nabila Azzahra Putri',
                'student_id_number' => '23102045',
                'homeroom_teacher' => 'Taruna',
                'student_class' => 'Analis',
                'student_grade' => 'Utama',
                'gender' => 'P',
                'parent_contact' => 'Ibu Dewi (0813-9876-5432)',
                'case_category' => CaseCategory::Karier->value,
                'case_title' => 'Kebimbangan pemilihan jurusan SNBP/SNBT dan kecemasan akademik kelas XII',
                'problem_description' => 'Siswa mengalami kecemasan tinggi dan penurunan fokus belajar karena perbedaan keinginan jurusan kuliah antara minat pribadi (Desain Komunikasi Visual) dan harapan orang tua (Kedokteran/Farmasi).',
                'severity' => CaseSeverity::Low->value,
                'incident_date' => $currentMonth.'-01',
                'handling_action' => 'Pelaksanaan asesmen minat bakat lanjutan, pemberian informasi prospek karier kedua bidang, dan sesi konseling karier.',
                'follow_up' => 'Mengundang orang tua untuk konsultasi karier bersama pekan depan guna menyelaraskan pilihan studi lanjut.',
                'status' => CaseStatus::Monitoring->value,
                'counseling_date' => $currentMonth.'-02',
                'counseling_summary' => 'Siswa merasa lebih tenang setelah memetakan portofolio dan alternatif program studi seperti Desain Produk/Teknologi Biomedis yang menjembatani minat dan harapan keluarga.',
                'counselor_name' => 'Revina Mariska, M.Psi., Psikolog.',
            ],
            [
                'case_code' => 'BK-'.$now->format('Ym').'-003',
                'student_name' => 'Rizky Ramadhan',
                'student_id_number' => '25101018',
                'homeroom_teacher' => 'Pegawai',
                'student_class' => null,
                'student_grade' => null,
                'gender' => 'L',
                'parent_contact' => 'Bpk. Rahmat (0857-1122-3344)',
                'case_category' => CaseCategory::SosialPerundungan->value,
                'case_title' => 'Perselisihan verbal dengan rekan kerja di grup komunikasi kedinasan',
                'problem_description' => 'Terjadi perselisihan komunikasi yang memicu ketegangan antar sesama pegawai saat koordinasi tugas harian.',
                'severity' => CaseSeverity::High->value,
                'incident_date' => $currentMonth.'-01',
                'handling_action' => 'Mediasi langsung antara pihak-pihak yang terlibat bersama pimpinan unit dan Konselor BK, serta edukasi etika komunikasi kerja.',
                'follow_up' => 'Evaluasi iklim kerja melalui dialog berkala dan pendampingan personal.',
                'status' => CaseStatus::Resolved->value,
                'counseling_date' => $currentMonth.'-01',
                'counseling_summary' => 'Kedua pegawai menyadari kesalahpahaman berawal dari pesan teks yang kurang tepat. Keduanya telah saling memaafkan dan menandatangani kesepakatan damai.',
                'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
            ],
            [
                'case_code' => 'BK-'.$now->format('Ym').'-004',
                'student_name' => 'Dimas Anggara',
                'student_id_number' => '24102088',
                'homeroom_teacher' => 'Taruna',
                'student_class' => 'Siber',
                'student_grade' => 'Madya',
                'gender' => 'L',
                'parent_contact' => 'Ibu Sri Wahyuni (0811-2233-4455)',
                'case_category' => CaseCategory::Kedisiplinan->value,
                'case_title' => 'Tidak mengenakan atribut seragam lengkap dan keluar area ksatrian saat jam dinas',
                'problem_description' => 'Taruna kedapatan berada di luar area ksatrian pada jam dinas dan tidak mengenakan atribut lengkap sesuai tata tertib dinas.',
                'severity' => CaseSeverity::High->value,
                'incident_date' => $currentMonth.'-02',
                'handling_action' => 'Penertiban bersama tim Provost, pencatatan poin pelanggaran, dan sesi konseling direktif mengenai tanggung jawab taruna.',
                'follow_up' => 'Pemberitahuan kepada pembina asrama serta penugasan refleksi kedisiplinan diri.',
                'status' => CaseStatus::Monitoring->value,
                'counseling_date' => $currentMonth.'-02',
                'counseling_summary' => 'Taruna menyadari kelalaiannya dan berjanji mematuhi seluruh peraturan disiplin ksatrian.',
                'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
            ],
            [
                'case_code' => 'BK-'.$now->format('Ym').'-005',
                'student_name' => 'Clara Nathania',
                'student_id_number' => '24101055',
                'homeroom_teacher' => 'Taruna',
                'student_class' => 'Ekonomi',
                'student_grade' => 'Mula/Pratama',
                'gender' => 'P',
                'parent_contact' => 'Bpk. Antonius (0818-7788-9900)',
                'case_category' => CaseCategory::Akademik->value,
                'case_title' => 'Penurunan nilai evaluasi perkuliahan semester berjalan',
                'problem_description' => 'Pembina melaporkan nilai evaluasi harian taruna turun signifikan dibanding semester lalu dan taruna tampak kelelahan.',
                'severity' => CaseSeverity::Medium->value,
                'incident_date' => $currentMonth.'-02',
                'handling_action' => 'Konseling individual diagnostik kesulitan belajar dan penataan manajemen waktu di ksatrian.',
                'follow_up' => 'Pendampingan belajar mandiri terarah bersama mentor senior.',
                'status' => CaseStatus::Monitoring->value,
                'counseling_date' => $currentMonth.'-02',
                'counseling_summary' => 'Taruna kesulitan membagi waktu antara kegiatan fisik dan akademik. Setelah menyusun time table baru, motivasi belajar kembali meningkat.',
                'counselor_name' => 'Revina Mariska, M.Psi., Psikolog.',
            ],
            [
                'case_code' => 'BK-'.$now->format('Ym').'-006',
                'student_name' => 'Fajar Siddiq',
                'student_id_number' => '25101032',
                'homeroom_teacher' => 'Pegawai',
                'student_class' => null,
                'student_grade' => null,
                'gender' => 'L',
                'parent_contact' => 'Ibu Hasanah (0821-5544-3322)',
                'case_category' => CaseCategory::KeluargaPribadi->value,
                'case_title' => 'Kurang konsentrasi bekerja akibat permasalahan keluarga dan kondisi kesehatan orang tua',
                'problem_description' => 'Pegawai beberapa kali izin dispensasi tugas karena harus mendampingi orang tua yang sedang dirawat jalan di rumah sakit.',
                'severity' => CaseSeverity::Medium->value,
                'incident_date' => $currentMonth.'-01',
                'handling_action' => 'Konseling empatik, penguatan resiliensi psikologis, serta koordinasi penyesuaian beban kerja sementara.',
                'follow_up' => 'Pemantauan berkala kondisi kesejahteraan pegawai dan keluarga.',
                'status' => CaseStatus::Resolved->value,
                'counseling_date' => $currentMonth.'-02',
                'counseling_summary' => 'Pegawai merasa sangat terbantu secara moril setelah sesi konseling dan siap kembali fokus menjalankan tupoksi.',
                'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
            ],
            [
                'case_code' => 'BK-'.str_replace('-', '', $prevMonth).'-001',
                'student_name' => 'Bagas Prakoso',
                'student_id_number' => '23103012',
                'homeroom_teacher' => 'Pegawai',
                'student_class' => null,
                'student_grade' => null,
                'gender' => 'L',
                'parent_contact' => 'Bpk. Eko (0815-6677-8899)',
                'case_category' => CaseCategory::Kedisiplinan->value,
                'case_title' => 'Pelanggaran tata tertib parkir kendaraan dinas di lingkungan kantor',
                'problem_description' => 'Pegawai memarkir kendaraan tidak pada area yang ditentukan sehingga mengganggu mobilitas operasional dinas.',
                'severity' => CaseSeverity::Medium->value,
                'incident_date' => $prevMonth.'-14',
                'handling_action' => 'Teguran lisan dan tertulis serta pembinaan kepatuhan tertib sarana kantor.',
                'follow_up' => 'Pengawasan ketertiban kendaraan dinas.',
                'status' => CaseStatus::Resolved->value,
                'counseling_date' => $prevMonth.'-15',
                'counseling_summary' => 'Pegawai memahami aturan ketertiban lingkungan kantor dan berkomitmen selalu parkir di tempat yang telah disediakan.',
                'counselor_name' => 'Bella Kissela, M. Psi., Psikolog.',
            ],
            [
                'case_code' => 'BK-'.str_replace('-', '', $prevMonth).'-002',
                'student_name' => 'Putri Maharani',
                'student_id_number' => '24101099',
                'homeroom_teacher' => 'Taruna',
                'student_class' => 'Agen',
                'student_grade' => 'Madya',
                'gender' => 'P',
                'parent_contact' => 'Ibu Maharani (0819-3344-5566)',
                'case_category' => CaseCategory::Akademik->value,
                'case_title' => 'Manajemen waktu antara kegiatan resimen korps dan kurikulum akademik',
                'problem_description' => 'Taruna aktif dalam struktur staf korps sehingga memerlukan pendampingan untuk menjaga performa nilai studi.',
                'severity' => CaseSeverity::Low->value,
                'incident_date' => $prevMonth.'-20',
                'handling_action' => 'Bimbingan penyusunan matriks skala prioritas dan jadwal belajar mandiri.',
                'follow_up' => 'Evaluasi capaian hasil belajar tengah periode.',
                'status' => CaseStatus::Resolved->value,
                'counseling_date' => $prevMonth.'-21',
                'counseling_summary' => 'Taruna berhasil menyusun jadwal delegasi tugas staf resimen sehingga seluruh target akademik terpenuhi secara optimal.',
                'counselor_name' => 'Revina Mariska, M.Psi., Psikolog.',
            ],
        ];

        foreach ($records as $record) {
            CounselingRecord::create($record);
        }
    }
}
