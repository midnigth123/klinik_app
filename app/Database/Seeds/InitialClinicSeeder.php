<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialClinicSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        // Skip if already seeded
        if ($this->db->table('branches')->where('code', 'PUSAT')->countAllResults() > 0) {
            return;
        }

        // 1. Branches
        $this->db->table('branches')->insert([
            'code'             => 'PUSAT',
            'name'             => 'Klinik Pratama Medika Nusantara - Pusat',
            'address'          => 'Jl. Kesehatan Raya No. 88, Menteng, Jakarta Pusat',
            'city'             => 'Jakarta Pusat',
            'phone'            => '021-5550188',
            'email'            => 'pusat@medikanusantara.id',
            'satusehat_org_id' => '10000001-PUSAT-ORG',
            'is_main'          => 1,
            'is_active'        => 1,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $branchId = (int) $this->db->insertID();

        // 2. Clinic Settings
        $this->db->table('clinic_settings')->insert([
            'branch_id'           => $branchId,
            'clinic_name'         => 'Klinik Medika Nusantara',
            'clinic_tagline'      => 'Layanan Kesehatan Terpadu & Rekam Medis Elektronik',
            'clinic_address'      => 'Jl. Kesehatan Raya No. 88, Menteng, Jakarta Pusat',
            'clinic_phone'        => '021-5550188',
            'clinic_email'        => 'info@medikanusantara.id',
            'clinic_npwp'         => '01.234.567.8-012.000',
            'is_igd_enabled'      => 1,
            'rm_prefix'           => 'RM',
            'rm_digits'           => 6,
            'queue_voice_enabled' => 1,
            'bpjs_bridging_mode'  => 'manual',
            'satusehat_enabled'   => 1,
            'updated_at'          => $now,
        ]);

        // 3. Users (password default: Klinik2026!)
        $defaultHash = password_hash('Klinik2026!', PASSWORD_BCRYPT);
        $users = [
            [
                'branch_id'           => $branchId,
                'username'            => 'admin',
                'email'               => 'admin@medikanusantara.id',
                'password_hash'       => $defaultHash,
                'full_name'           => 'Administrator Klinik',
                'role'                => 'admin',
                'phone'               => '081200000001',
                'nip_sip'             => 'ADM-001',
                'ihs_practitioner_id' => null,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'username'            => 'kasir',
                'email'               => 'pendaftaran@medikanusantara.id',
                'password_hash'       => $defaultHash,
                'full_name'           => 'Siti Rahmawati, A.Md.Kes',
                'role'                => 'pendaftaran_kasir',
                'phone'               => '081200000002',
                'nip_sip'             => 'ADM-REG-02',
                'ihs_practitioner_id' => null,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'username'            => 'perawat',
                'email'               => 'perawat@medikanusantara.id',
                'password_hash'       => $defaultHash,
                'full_name'           => 'Ns. Dewi Lestari, S.Kep',
                'role'                => 'perawat',
                'phone'               => '081200000003',
                'nip_sip'             => 'SIPP-3171-2026-001',
                'ihs_practitioner_id' => '10009880721',
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'username'            => 'dokter_umum',
                'email'               => 'dr.hendra@medikanusantara.id',
                'password_hash'       => $defaultHash,
                'full_name'           => 'dr. Hendra Wijaya',
                'role'                => 'dokter',
                'phone'               => '081200000004',
                'nip_sip'             => 'SIP-3171-2026-101',
                'ihs_practitioner_id' => '10009880722',
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'username'            => 'dokter_gigi',
                'email'               => 'drg.nadia@medikanusantara.id',
                'password_hash'       => $defaultHash,
                'full_name'           => 'drg. Nadia Putri',
                'role'                => 'dokter',
                'phone'               => '081200000005',
                'nip_sip'             => 'SIP-3171-2026-102',
                'ihs_practitioner_id' => '10009880723',
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'username'            => 'dokter_anak',
                'email'               => 'dr.bima@medikanusantara.id',
                'password_hash'       => $defaultHash,
                'full_name'           => 'dr. Bima Pratama, Sp.A',
                'role'                => 'dokter',
                'phone'               => '081200000006',
                'nip_sip'             => 'SIP-3171-2026-103',
                'ihs_practitioner_id' => '10009880724',
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'username'            => 'apoteker',
                'email'               => 'apoteker@medikanusantara.id',
                'password_hash'       => $defaultHash,
                'full_name'           => 'apt. Rina Kartika, S.Farm',
                'role'                => 'apoteker',
                'phone'               => '081200000007',
                'nip_sip'             => 'SIPA-3171-2026-201',
                'ihs_practitioner_id' => '10009880725',
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
        ];
        $this->db->table('users')->insertBatch($users);

        $userRows = $this->db->table('users')->get()->getResultArray();
        $userMap = [];
        foreach ($userRows as $u) {
            $userMap[$u['username']] = (int) $u['id'];
        }

        // 4. Polyclinics
        $polis = [
            ['code' => 'UMUM', 'name' => 'Poli Umum', 'specialist_type' => 'umum', 'queue_prefix' => 'A', 'consultation_fee' => 50000, 'satusehat_location_id' => 'LOC-UMUM-01'],
            ['code' => 'GIGI', 'name' => 'Poli Gigi & Mulut', 'specialist_type' => 'gigi', 'queue_prefix' => 'G', 'consultation_fee' => 75000, 'satusehat_location_id' => 'LOC-GIGI-01'],
            ['code' => 'ANAK', 'name' => 'Poli Kesehatan Anak', 'specialist_type' => 'anak', 'queue_prefix' => 'K', 'consultation_fee' => 85000, 'satusehat_location_id' => 'LOC-ANAK-01'],
            ['code' => 'KANDUNGAN', 'name' => 'Poli Kandungan & Kebidanan', 'specialist_type' => 'kandungan', 'queue_prefix' => 'O', 'consultation_fee' => 110000, 'satusehat_location_id' => 'LOC-OBG-01'],
            ['code' => 'INTERNA', 'name' => 'Poli Penyakit Dalam', 'specialist_type' => 'penyakit_dalam', 'queue_prefix' => 'D', 'consultation_fee' => 110000, 'satusehat_location_id' => 'LOC-INT-01'],
            ['code' => 'IGD', 'name' => 'Instalasi Gawat Darurat (IGD)', 'specialist_type' => 'igd', 'queue_prefix' => 'U', 'consultation_fee' => 80000, 'satusehat_location_id' => 'LOC-IGD-01'],
        ];
        foreach ($polis as &$p) {
            $p['branch_id'] = $branchId;
            $p['is_active'] = 1;
            $p['created_at'] = $now;
            $p['updated_at'] = $now;
        }
        $this->db->table('polyclinics')->insertBatch($polis);

        $poliRows = $this->db->table('polyclinics')->where('branch_id', $branchId)->get()->getResultArray();
        $poliMap = [];
        foreach ($poliRows as $pr) {
            $poliMap[$pr['code']] = (int) $pr['id'];
        }

        // 5. Doctors
        $doctors = [
            [
                'branch_id'           => $branchId,
                'user_id'             => $userMap['dokter_umum'],
                'polyclinic_id'       => $poliMap['UMUM'],
                'code'                => 'DR-001',
                'full_name'           => 'dr. Hendra Wijaya',
                'specialization'      => 'Dokter Umum',
                'sip_number'          => 'SIP.3171/2026/0101',
                'str_number'          => 'STR.311110012600101',
                'ihs_practitioner_id' => '10009880722',
                'phone'               => '081200000004',
                'consultation_fee'    => 50000,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'user_id'             => $userMap['dokter_gigi'],
                'polyclinic_id'       => $poliMap['GIGI'],
                'code'                => 'DR-002',
                'full_name'           => 'drg. Nadia Putri',
                'specialization'      => 'Dokter Gigi',
                'sip_number'          => 'SIP.3171/2026/0102',
                'str_number'          => 'STR.312110012600102',
                'ihs_practitioner_id' => '10009880723',
                'phone'               => '081200000005',
                'consultation_fee'    => 75000,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'user_id'             => $userMap['dokter_anak'],
                'polyclinic_id'       => $poliMap['ANAK'],
                'code'                => 'DR-003',
                'full_name'           => 'dr. Bima Pratama, Sp.A',
                'specialization'      => 'Spesialis Anak',
                'sip_number'          => 'SIP.3171/2026/0103',
                'str_number'          => 'STR.311120012600103',
                'ihs_practitioner_id' => '10009880724',
                'phone'               => '081200000006',
                'consultation_fee'    => 85000,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'user_id'             => null,
                'polyclinic_id'       => $poliMap['KANDUNGAN'],
                'code'                => 'DR-004',
                'full_name'           => 'dr. Citra Wulandari, Sp.OG',
                'specialization'      => 'Spesialis Obstetri & Ginekologi',
                'sip_number'          => 'SIP.3171/2026/0104',
                'str_number'          => 'STR.311130012600104',
                'ihs_practitioner_id' => '10009880726',
                'phone'               => '081200000008',
                'consultation_fee'    => 110000,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'user_id'             => null,
                'polyclinic_id'       => $poliMap['INTERNA'],
                'code'                => 'DR-005',
                'full_name'           => 'dr. Arif Santoso, Sp.PD',
                'specialization'      => 'Spesialis Penyakit Dalam',
                'sip_number'          => 'SIP.3171/2026/0105',
                'str_number'          => 'STR.311140012600105',
                'ihs_practitioner_id' => '10009880727',
                'phone'               => '081200000009',
                'consultation_fee'    => 110000,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
            [
                'branch_id'           => $branchId,
                'user_id'             => $userMap['dokter_umum'],
                'polyclinic_id'       => $poliMap['IGD'],
                'code'                => 'DR-006',
                'full_name'           => 'dr. Hendra Wijaya (Jaga IGD)',
                'specialization'      => 'Dokter Umum / IGD',
                'sip_number'          => 'SIP.3171/2026/0101',
                'str_number'          => 'STR.311110012600101',
                'ihs_practitioner_id' => '10009880722',
                'phone'               => '081200000004',
                'consultation_fee'    => 80000,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ],
        ];
        $this->db->table('doctors')->insertBatch($doctors);

        $docRows = $this->db->table('doctors')->where('branch_id', $branchId)->get()->getResultArray();
        $schedules = [];
        foreach ($docRows as $d) {
            for ($day = 1; $day <= 6; $day++) {
                $schedules[] = [
                    'doctor_id'   => (int) $d['id'],
                    'day_of_week' => $day,
                    'start_time'  => '08:00:00',
                    'end_time'    => ($d['polyclinic_id'] == $poliMap['IGD']) ? '22:00:00' : '16:00:00',
                    'quota'       => 35,
                    'is_active'   => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }
        }
        $this->db->table('doctor_schedules')->insertBatch($schedules);

        // 6. ICD-10 Codes
        $icd10 = [
            ['code' => 'J06.9', 'name_en' => 'Acute upper respiratory infection, unspecified', 'name_id' => 'ISPA (Infeksi Saluran Pernapasan Akut)', 'category' => 'Respirasi'],
            ['code' => 'J00', 'name_en' => 'Acute nasopharyngitis [common cold]', 'name_id' => 'Nasofaringitis Akut / Common Cold', 'category' => 'Respirasi'],
            ['code' => 'J02.9', 'name_en' => 'Acute pharyngitis, unspecified', 'name_id' => 'Faringitis Akut', 'category' => 'Respirasi'],
            ['code' => 'J45.9', 'name_en' => 'Asthma, unspecified', 'name_id' => 'Asma Bronkial', 'category' => 'Respirasi'],
            ['code' => 'I10', 'name_en' => 'Essential (primary) hypertension', 'name_id' => 'Hipertensi Esensial (Primer)', 'category' => 'Kardiovaskular'],
            ['code' => 'E11.9', 'name_en' => 'Type 2 diabetes mellitus without complications', 'name_id' => 'Diabetes Melitus Tipe 2 Tanpa Komplikasi', 'category' => 'Endokrin'],
            ['code' => 'E78.5', 'name_en' => 'Hyperlipidaemia, unspecified', 'name_id' => 'Dislipidemia / Hiperlipidemia', 'category' => 'Endokrin'],
            ['code' => 'A09', 'name_en' => 'Infectious gastroenteritis and colitis, unspecified', 'name_id' => 'Gastroenteritis Akut / Diare', 'category' => 'Infeksi'],
            ['code' => 'A01.0', 'name_en' => 'Typhoid fever', 'name_id' => 'Demam Tifoid', 'category' => 'Infeksi'],
            ['code' => 'A91', 'name_en' => 'Dengue haemorrhagic fever', 'name_id' => 'Demam Berdarah Dengue (DBD)', 'category' => 'Infeksi'],
            ['code' => 'B34.9', 'name_en' => 'Viral infection, unspecified', 'name_id' => 'Infeksi Virus / Observasi Febris', 'category' => 'Infeksi'],
            ['code' => 'K29.7', 'name_en' => 'Gastritis, unspecified', 'name_id' => 'Gastritis / Maag', 'category' => 'Pencernaan'],
            ['code' => 'K21.9', 'name_en' => 'Gastro-oesophageal reflux disease without oesophagitis', 'name_id' => 'GERD (Penyakit Refluks Gastroesofageal)', 'category' => 'Pencernaan'],
            ['code' => 'K02.9', 'name_en' => 'Dental caries, unspecified', 'name_id' => 'Karies Gigi', 'category' => 'Gigi & Mulut'],
            ['code' => 'K04.0', 'name_en' => 'Pulpitis', 'name_id' => 'Pulpitis (Peradangan Pulpa Gigi)', 'category' => 'Gigi & Mulut'],
            ['code' => 'K05.1', 'name_en' => 'Chronic gingivitis', 'name_id' => 'Gingivitis Kronis / Karang Gigi', 'category' => 'Gigi & Mulut'],
            ['code' => 'R50.9', 'name_en' => 'Fever, unspecified', 'name_id' => 'Demam / Febris', 'category' => 'Gejala Umum'],
            ['code' => 'R51', 'name_en' => 'Headache', 'name_id' => 'Sakit Kepala / Cephalgia', 'category' => 'Neurologi'],
            ['code' => 'M54.5', 'name_en' => 'Low back pain', 'name_id' => 'Nyeri Punggung Bawah (LBP)', 'category' => 'Muskuloskeletal'],
            ['code' => 'M79.1', 'name_en' => 'Myalgia', 'name_id' => 'Mialgia / Nyeri Otot', 'category' => 'Muskuloskeletal'],
            ['code' => 'L20.9', 'name_en' => 'Atopic dermatitis, unspecified', 'name_id' => 'Dermatitis Atopik / Alergi Kulit', 'category' => 'Kulit'],
            ['code' => 'H10.9', 'name_en' => 'Conjunctivitis, unspecified', 'name_id' => 'Konjungtivitis Akut', 'category' => 'Mata'],
            ['code' => 'N39.0', 'name_en' => 'Urinary tract infection, site not specified', 'name_id' => 'Infeksi Saluran Kemih (ISK)', 'category' => 'Urologi'],
            ['code' => 'Z34.9', 'name_en' => 'Supervision of normal pregnancy, unspecified', 'name_id' => 'Pemeriksaan Kehamilan Normal (ANC)', 'category' => 'Obstetri'],
            ['code' => 'O21.0', 'name_en' => 'Mild hyperemesis gravidarum', 'name_id' => 'Hiperemesis Gravidarum Ringan', 'category' => 'Obstetri'],
            ['code' => 'T14.1', 'name_en' => 'Open wound of unspecified body region', 'name_id' => 'Luka Terbuka / Vulnus Laceratum', 'category' => 'Trauma / IGD'],
        ];
        foreach ($icd10 as &$ic) {
            $ic['is_active'] = 1;
        }
        $this->db->table('icd10_codes')->insertBatch($icd10);

        // 7. ICD-9-CM Codes
        $icd9 = [
            ['code' => '89.03', 'name_en' => 'Interview and evaluation, described as comprehensive', 'name_id' => 'Konsultasi & Pemeriksaan Medis Komprehensif'],
            ['code' => '99.18', 'name_en' => 'Injection or infusion of electrolytes', 'name_id' => 'Pemasangan Infus / Terapi Cairan IV'],
            ['code' => '99.29', 'name_en' => 'Injection or infusion of other therapeutic substance', 'name_id' => 'Injeksi Terapeutik (IM/IV)'],
            ['code' => '93.94', 'name_en' => 'Respiratory medication administered by nebulizer', 'name_id' => 'Terapi Inhalasi / Nebulizer'],
            ['code' => '86.59', 'name_en' => 'Closure of skin and subcutaneous tissue of other sites', 'name_id' => 'Penjahitan Luka (Hecting) & Perawatan Luka'],
            ['code' => '96.59', 'name_en' => 'Other irrigation of wound', 'name_id' => 'Irigasi & Debridement Luka'],
            ['code' => '23.09', 'name_en' => 'Extraction of other tooth', 'name_id' => 'Pencabutan Gigi (Ekstraksi)'],
            ['code' => '23.2',  'name_en' => 'Restoration of tooth by filling', 'name_id' => 'Penambalan Gigi (Komposit / GIC)'],
            ['code' => '96.54', 'name_en' => 'Dental scaling, polishing, and debridement', 'name_id' => 'Pembersihan Karang Gigi (Scaling)'],
            ['code' => '88.76', 'name_en' => 'Diagnostic ultrasound of abdomen and retroperitoneum', 'name_id' => 'USG Abdomen / Obstetri'],
            ['code' => '89.52', 'name_en' => 'Electrocardiogram', 'name_id' => 'Pemeriksaan Elektrokardiogram (EKG)'],
            ['code' => '99.48', 'name_en' => 'Administration of measles-mumps-rubella vaccine', 'name_id' => 'Tindakan Imunisasi Anak'],
        ];
        foreach ($icd9 as &$i9) {
            $i9['is_active'] = 1;
        }
        $this->db->table('icd9cm_codes')->insertBatch($icd9);

        // 8. Services (Tindakan)
        $services = [
            ['code' => 'SRV-ADM', 'name' => 'Administrasi & Rekam Medis', 'category' => 'administrasi', 'polyclinic_id' => null, 'icd9cm_code' => '89.03', 'price' => 15000, 'bpjs_covered' => 1],
            ['code' => 'SRV-NEB', 'name' => 'Terapi Nebulizer / Inhalasi', 'category' => 'tindakan', 'polyclinic_id' => $poliMap['UMUM'], 'icd9cm_code' => '93.94', 'price' => 65000, 'bpjs_covered' => 1],
            ['code' => 'SRV-INJ', 'name' => 'Injeksi Intramuskular / Intravena', 'category' => 'tindakan', 'polyclinic_id' => $poliMap['UMUM'], 'icd9cm_code' => '99.29', 'price' => 35000, 'bpjs_covered' => 1],
            ['code' => 'SRV-LUKA', 'name' => 'Perawatan Luka Bersih / Ganti Verban', 'category' => 'tindakan', 'polyclinic_id' => $poliMap['UMUM'], 'icd9cm_code' => '96.59', 'price' => 50000, 'bpjs_covered' => 1],
            ['code' => 'SRV-HECT', 'name' => 'Hecting / Jahit Luka (1-5 Jahitan)', 'category' => 'igd', 'polyclinic_id' => $poliMap['IGD'], 'icd9cm_code' => '86.59', 'price' => 150000, 'bpjs_covered' => 1],
            ['code' => 'SRV-INFUS', 'name' => 'Pemasangan Infus & Observasi IGD', 'category' => 'igd', 'polyclinic_id' => $poliMap['IGD'], 'icd9cm_code' => '99.18', 'price' => 120000, 'bpjs_covered' => 1],
            ['code' => 'SRV-SCAL', 'name' => 'Scaling Karang Gigi (Rahang Atas & Bawah)', 'category' => 'tindakan', 'polyclinic_id' => $poliMap['GIGI'], 'icd9cm_code' => '96.54', 'price' => 250000, 'bpjs_covered' => 0],
            ['code' => 'SRV-TAMB', 'name' => 'Tambal Gigi Komposit Estetik', 'category' => 'tindakan', 'polyclinic_id' => $poliMap['GIGI'], 'icd9cm_code' => '23.2', 'price' => 220000, 'bpjs_covered' => 1],
            ['code' => 'SRV-CABUT', 'name' => 'Ekstraksi / Pencabutan Gigi Permanen', 'category' => 'tindakan', 'polyclinic_id' => $poliMap['GIGI'], 'icd9cm_code' => '23.09', 'price' => 180000, 'bpjs_covered' => 1],
            ['code' => 'SRV-IMUN', 'name' => 'Layanan Vaksinasi / Imunisasi Anak', 'category' => 'tindakan', 'polyclinic_id' => $poliMap['ANAK'], 'icd9cm_code' => '99.48', 'price' => 95000, 'bpjs_covered' => 0],
            ['code' => 'SRV-USG', 'name' => 'Pemeriksaan USG Kehamilan 2D/4D', 'category' => 'tindakan', 'polyclinic_id' => $poliMap['KANDUNGAN'], 'icd9cm_code' => '88.76', 'price' => 185000, 'bpjs_covered' => 0],
            ['code' => 'SRV-EKG', 'name' => 'Pemeriksaan Rekam Jantung (EKG 12 Lead)', 'category' => 'tindakan', 'polyclinic_id' => $poliMap['INTERNA'], 'icd9cm_code' => '89.52', 'price' => 110000, 'bpjs_covered' => 1],
        ];
        foreach ($services as &$s) {
            $s['branch_id'] = $branchId;
            $s['is_active'] = 1;
            $s['created_at'] = $now;
            $s['updated_at'] = $now;
        }
        $this->db->table('services')->insertBatch($services);

        // 9. Lab Tests
        $labs = [
            ['code' => 'LAB-HB', 'name' => 'Hemoglobin (Hb)', 'category' => 'Hematologi', 'unit' => 'g/dL', 'reference_range' => '12.0 - 16.0', 'loinc_code' => '718-7', 'price' => 35000, 'bpjs_covered' => 1],
            ['code' => 'LAB-DL', 'name' => 'Darah Lengkap (CBC)', 'category' => 'Hematologi', 'unit' => 'paket', 'reference_range' => 'Sesuai Parameter', 'loinc_code' => '58410-2', 'price' => 95000, 'bpjs_covered' => 1],
            ['code' => 'LAB-GDS', 'name' => 'Gula Darah Sewaktu (GDS)', 'category' => 'Kimia Klinik', 'unit' => 'mg/dL', 'reference_range' => '< 140', 'loinc_code' => '2345-7', 'price' => 30000, 'bpjs_covered' => 1],
            ['code' => 'LAB-GDP', 'name' => 'Gula Darah Puasa (GDP)', 'category' => 'Kimia Klinik', 'unit' => 'mg/dL', 'reference_range' => '70 - 100', 'loinc_code' => '1558-6', 'price' => 30000, 'bpjs_covered' => 1],
            ['code' => 'LAB-CHOL', 'name' => 'Kolesterol Total', 'category' => 'Kimia Klinik', 'unit' => 'mg/dL', 'reference_range' => '< 200', 'loinc_code' => '2093-3', 'price' => 45000, 'bpjs_covered' => 0],
            ['code' => 'LAB-AU', 'name' => 'Asam Urat (Uric Acid)', 'category' => 'Kimia Klinik', 'unit' => 'mg/dL', 'reference_range' => '3.4 - 7.0', 'loinc_code' => '3084-1', 'price' => 40000, 'bpjs_covered' => 0],
            ['code' => 'LAB-UR', 'name' => 'Urinalisa Lengkap', 'category' => 'Urinalisa', 'unit' => 'paket', 'reference_range' => 'Negatif / Normal', 'loinc_code' => '24356-8', 'price' => 55000, 'bpjs_covered' => 1],
            ['code' => 'LAB-NS1', 'name' => 'Antigen Dengue NS1', 'category' => 'Imunologi', 'unit' => 'kualitatif', 'reference_range' => 'Negatif', 'loinc_code' => '75377-2', 'price' => 160000, 'bpjs_covered' => 0],
        ];
        foreach ($labs as &$l) {
            $l['branch_id'] = $branchId;
            $l['is_active'] = 1;
            $l['created_at'] = $now;
            $l['updated_at'] = $now;
        }
        $this->db->table('lab_tests')->insertBatch($labs);

        // 10. Medicines + FEFO Batches
        $medicines = [
            ['code' => 'OBT-PCT500', 'name' => 'Paracetamol 500 mg Tablet', 'generic_name' => 'Paracetamol', 'category' => 'Tablet', 'unit' => 'Tablet', 'kfa_code' => '93001001', 'buy_price' => 350, 'sell_price' => 800, 'min_stock' => 50, 'bpjs_covered' => 1],
            ['code' => 'OBT-AMX500', 'name' => 'Amoxicillin 500 mg Kaplet', 'generic_name' => 'Amoxicillin', 'category' => 'Kaplet', 'unit' => 'Kaplet', 'kfa_code' => '93001002', 'buy_price' => 650, 'sell_price' => 1500, 'min_stock' => 40, 'bpjs_covered' => 1],
            ['code' => 'OBT-CTM4', 'name' => 'Chlorpheniramine Maleate (CTM) 4 mg', 'generic_name' => 'Chlorpheniramine', 'category' => 'Tablet', 'unit' => 'Tablet', 'kfa_code' => '93001003', 'buy_price' => 150, 'sell_price' => 400, 'min_stock' => 30, 'bpjs_covered' => 1],
            ['code' => 'OBT-OMP20', 'name' => 'Omeprazole 20 mg Kapsul', 'generic_name' => 'Omeprazole', 'category' => 'Kapsul', 'unit' => 'Kapsul', 'kfa_code' => '93001004', 'buy_price' => 900, 'sell_price' => 2000, 'min_stock' => 30, 'bpjs_covered' => 1],
            ['code' => 'OBT-AML5', 'name' => 'Amlodipine 5 mg Tablet', 'generic_name' => 'Amlodipine', 'category' => 'Tablet', 'unit' => 'Tablet', 'kfa_code' => '93001005', 'buy_price' => 450, 'sell_price' => 1000, 'min_stock' => 30, 'bpjs_covered' => 1],
            ['code' => 'OBT-MET500', 'name' => 'Metformin 500 mg Tablet', 'generic_name' => 'Metformin HCl', 'category' => 'Tablet', 'unit' => 'Tablet', 'kfa_code' => '93001006', 'buy_price' => 400, 'sell_price' => 900, 'min_stock' => 30, 'bpjs_covered' => 1],
            ['code' => 'OBT-ASMEF', 'name' => 'Asam Mefenamat 500 mg Kaplet', 'generic_name' => 'Mefenamic Acid', 'category' => 'Kaplet', 'unit' => 'Kaplet', 'kfa_code' => '93001007', 'buy_price' => 500, 'sell_price' => 1200, 'min_stock' => 30, 'bpjs_covered' => 1],
            ['code' => 'OBT-SYRPCT', 'name' => 'Paracetamol Sirup 120mg/5ml 60ml', 'generic_name' => 'Paracetamol', 'category' => 'Sirup', 'unit' => 'Botol', 'kfa_code' => '93001008', 'buy_price' => 8500, 'sell_price' => 16000, 'min_stock' => 15, 'bpjs_covered' => 1],
            ['code' => 'OBT-VITC', 'name' => 'Vitamin C 500 mg + Zinc Tablet', 'generic_name' => 'Ascorbic Acid', 'category' => 'Tablet', 'unit' => 'Tablet', 'kfa_code' => '93001009', 'buy_price' => 1200, 'sell_price' => 2500, 'min_stock' => 25, 'bpjs_covered' => 0],
            ['code' => 'OBT-CEF500', 'name' => 'Cefadroxil 500 mg Kapsul', 'generic_name' => 'Cefadroxil', 'category' => 'Kapsul', 'unit' => 'Kapsul', 'kfa_code' => '93001010', 'buy_price' => 1400, 'sell_price' => 3000, 'min_stock' => 20, 'bpjs_covered' => 1],
        ];
        foreach ($medicines as &$m) {
            $m['branch_id'] = $branchId;
            $m['is_active'] = 1;
            $m['created_at'] = $now;
            $m['updated_at'] = $now;
        }
        $this->db->table('medicines')->insertBatch($medicines);

        $medRows = $this->db->table('medicines')->where('branch_id', $branchId)->get()->getResultArray();
        $batches = [];
        foreach ($medRows as $idx => $med) {
            // Earlier batch (FEFO priority)
            $batches[] = [
                'branch_id'     => $branchId,
                'medicine_id'   => (int) $med['id'],
                'batch_no'      => 'BCH-' . date('ym') . '-' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) . 'A',
                'expired_date'  => date('Y-m-d', strtotime('+4 months')),
                'qty_initial'   => 60,
                'qty_remaining' => 60,
                'buy_price'     => $med['buy_price'],
                'received_at'   => date('Y-m-d', strtotime('-15 days')),
                'supplier'      => 'PT Kimia Farma Trading',
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
            // Newer batch
            $batches[] = [
                'branch_id'     => $branchId,
                'medicine_id'   => (int) $med['id'],
                'batch_no'      => 'BCH-' . date('ym') . '-' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) . 'B',
                'expired_date'  => date('Y-m-d', strtotime('+16 months')),
                'qty_initial'   => 120,
                'qty_remaining' => 120,
                'buy_price'     => $med['buy_price'],
                'received_at'   => $today,
                'supplier'      => 'PT Enseval Putera Megatrading',
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }
        $this->db->table('medicine_batches')->insertBatch($batches);

        // 11. Sample Patients
        $patients = [
            [
                'branch_id'              => $branchId,
                'no_rm'                  => 'RM000001',
                'nik'                    => '3171011205900001',
                'no_bpjs'                => '0001234567891',
                'ihs_patient_id'         => 'P10000000001',
                'full_name'              => 'Budi Santoso',
                'birth_place'            => 'Jakarta',
                'birth_date'             => '1990-05-12',
                'gender'                 => 'L',
                'blood_type'             => 'O',
                'marital_status'         => 'Menikah',
                'religion'               => 'Islam',
                'occupation'             => 'Karyawan Swasta',
                'phone'                  => '081311112222',
                'email'                  => 'budi.santoso@example.com',
                'address'                => 'Jl. Kebon Sirih No. 14',
                'kelurahan'              => 'Kebon Sirih',
                'kecamatan'              => 'Menteng',
                'city'                   => 'Jakarta Pusat',
                'province'               => 'DKI Jakarta',
                'emergency_contact_name' => 'Rina Santoso',
                'emergency_contact_relation' => 'Istri',
                'emergency_contact_phone'=> '081311112223',
                'has_allergy'            => 1,
                'allergy_notes'          => 'Alergi Penisilin / Amoxicillin (Ruam kulit & gatal)',
                'general_consent_signed' => 1,
                'general_consent_at'     => $now,
                'general_consent_signer' => 'Budi Santoso',
                'is_active'              => 1,
                'created_by'             => $userMap['kasir'],
                'created_at'             => $now,
                'updated_at'             => $now,
            ],
            [
                'branch_id'              => $branchId,
                'no_rm'                  => 'RM000002',
                'nik'                    => '3171024808950002',
                'no_bpjs'                => '0001234567892',
                'ihs_patient_id'         => 'P10000000002',
                'full_name'              => 'Sari Indah Permata',
                'birth_place'            => 'Bandung',
                'birth_date'             => '1995-08-08',
                'gender'                 => 'P',
                'blood_type'             => 'A',
                'marital_status'         => 'Menikah',
                'religion'               => 'Islam',
                'occupation'             => 'Guru',
                'phone'                  => '081322223333',
                'email'                  => 'sari.indah@example.com',
                'address'                => 'Jl. Cikini Raya No. 25',
                'kelurahan'              => 'Cikini',
                'kecamatan'              => 'Menteng',
                'city'                   => 'Jakarta Pusat',
                'province'               => 'DKI Jakarta',
                'emergency_contact_name' => 'Ahmad Fauzi',
                'emergency_contact_relation' => 'Suami',
                'emergency_contact_phone'=> '081322223334',
                'has_allergy'            => 0,
                'allergy_notes'          => null,
                'general_consent_signed' => 1,
                'general_consent_at'     => $now,
                'general_consent_signer' => 'Sari Indah Permata',
                'is_active'              => 1,
                'created_by'             => $userMap['kasir'],
                'created_at'             => $now,
                'updated_at'             => $now,
            ],
            [
                'branch_id'              => $branchId,
                'no_rm'                  => 'RM000003',
                'nik'                    => '3171031502210003',
                'no_bpjs'                => null,
                'ihs_patient_id'         => 'P10000000003',
                'full_name'              => 'Kenzo Pratama',
                'birth_place'            => 'Jakarta',
                'birth_date'             => '2021-02-15',
                'gender'                 => 'L',
                'blood_type'             => 'B',
                'marital_status'         => 'Belum Menikah',
                'religion'               => 'Kristen',
                'occupation'             => 'Belum Bekerja',
                'phone'                  => '081333334444',
                'email'                  => null,
                'address'                => 'Jl. Sabang No. 41',
                'kelurahan'              => 'Kebon Sirih',
                'kecamatan'              => 'Menteng',
                'city'                   => 'Jakarta Pusat',
                'province'               => 'DKI Jakarta',
                'emergency_contact_name' => 'Linda Pratama',
                'emergency_contact_relation' => 'Ibu',
                'emergency_contact_phone'=> '081333334444',
                'has_allergy'            => 1,
                'allergy_notes'          => 'Alergi Udang & Debu Tungau',
                'general_consent_signed' => 1,
                'general_consent_at'     => $now,
                'general_consent_signer' => 'Linda Pratama',
                'is_active'              => 1,
                'created_by'             => $userMap['kasir'],
                'created_at'             => $now,
                'updated_at'             => $now,
            ],
        ];
        $this->db->table('patients')->insertBatch($patients);

        $patRows = $this->db->table('patients')->get()->getResultArray();
        $docByCode = [];
        foreach ($docRows as $dr) {
            $docByCode[$dr['code']] = (int) $dr['id'];
        }

        // 12. Sample Visits Today
        $visit1 = [
            'branch_id'       => $branchId,
            'no_registrasi'   => 'REG-PUSAT-' . date('Ymd') . '-0001',
            'patient_id'      => (int) $patRows[0]['id'],
            'visit_type'      => 'rawat_jalan',
            'guarantor_type'  => 'umum',
            'polyclinic_id'   => $poliMap['UMUM'],
            'doctor_id'       => $docByCode['DR-001'],
            'visit_date'      => $today,
            'visit_datetime'  => $now,
            'queue_number'    => 'A-001',
            'queue_seq'       => 1,
            'queue_status'    => 'menunggu',
            'chief_complaint' => 'Demam sejak 2 hari, batuk kering dan tenggorokan nyeri',
            'payment_status'  => 'belum_bayar',
            'created_by'      => $userMap['kasir'],
            'created_at'      => $now,
            'updated_at'      => $now,
        ];
        $this->db->table('visits')->insert($visit1);
        $visit1Id = (int) $this->db->insertID();

        // Create initial invoice for Visit 1 (Consultation + Admin)
        $this->db->table('invoices')->insert([
            'branch_id'             => $branchId,
            'visit_id'              => $visit1Id,
            'patient_id'            => (int) $patRows[0]['id'],
            'invoice_no'            => 'INV-PUSAT-' . date('Ymd') . '-0001',
            'guarantor_type'        => 'umum',
            'subtotal'              => 65000,
            'discount_amount'       => 0,
            'bpjs_covered_total'    => 0,
            'patient_payable_total' => 65000,
            'status'                => 'belum_bayar',
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);
        $inv1Id = (int) $this->db->insertID();
        $this->db->table('invoice_items')->insertBatch([
            [
                'invoice_id'   => $inv1Id,
                'item_type'    => 'administrasi',
                'source_table' => 'visits',
                'source_id'    => $visit1Id,
                'item_code'    => 'SRV-ADM',
                'item_name'    => 'Administrasi & Rekam Medis',
                'qty'          => 1,
                'unit_price'   => 15000,
                'subtotal'     => 15000,
                'bpjs_covered' => 0,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'invoice_id'   => $inv1Id,
                'item_type'    => 'konsultasi',
                'source_table' => 'doctors',
                'source_id'    => $docByCode['DR-001'],
                'item_code'    => 'KONS-UMUM',
                'item_name'    => 'Konsultasi dr. Hendra Wijaya (Poli Umum)',
                'qty'          => 1,
                'unit_price'   => 50000,
                'subtotal'     => 50000,
                'bpjs_covered' => 0,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
        ]);

        // Visit 2 (BPJS - Poli Gigi)
        $visit2 = [
            'branch_id'       => $branchId,
            'no_registrasi'   => 'REG-PUSAT-' . date('Ymd') . '-0002',
            'patient_id'      => (int) $patRows[1]['id'],
            'visit_type'      => 'rawat_jalan',
            'guarantor_type'  => 'bpjs',
            'bpjs_sep_no'     => 'SEP-' . date('Ymd') . '-00123',
            'polyclinic_id'   => $poliMap['GIGI'],
            'doctor_id'       => $docByCode['DR-002'],
            'visit_date'      => $today,
            'visit_datetime'  => $now,
            'queue_number'    => 'G-001',
            'queue_seq'       => 1,
            'queue_status'    => 'menunggu',
            'chief_complaint' => 'Gigi geraham kanan bawah ngilu saat minum dingin',
            'payment_status'  => 'belum_bayar',
            'created_by'      => $userMap['kasir'],
            'created_at'      => $now,
            'updated_at'      => $now,
        ];
        $this->db->table('visits')->insert($visit2);
        $visit2Id = (int) $this->db->insertID();

        $this->db->table('invoices')->insert([
            'branch_id'             => $branchId,
            'visit_id'              => $visit2Id,
            'patient_id'            => (int) $patRows[1]['id'],
            'invoice_no'            => 'INV-PUSAT-' . date('Ymd') . '-0002',
            'guarantor_type'        => 'bpjs',
            'subtotal'              => 90000,
            'discount_amount'       => 0,
            'bpjs_covered_total'    => 90000,
            'patient_payable_total' => 0,
            'status'                => 'belum_bayar',
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);
        $inv2Id = (int) $this->db->insertID();
        $this->db->table('invoice_items')->insertBatch([
            [
                'invoice_id'   => $inv2Id,
                'item_type'    => 'administrasi',
                'source_table' => 'visits',
                'source_id'    => $visit2Id,
                'item_code'    => 'SRV-ADM',
                'item_name'    => 'Administrasi & Rekam Medis',
                'qty'          => 1,
                'unit_price'   => 15000,
                'subtotal'     => 15000,
                'bpjs_covered' => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'invoice_id'   => $inv2Id,
                'item_type'    => 'konsultasi',
                'source_table' => 'doctors',
                'source_id'    => $docByCode['DR-002'],
                'item_code'    => 'KONS-GIGI',
                'item_name'    => 'Konsultasi drg. Nadia Putri (Poli Gigi & Mulut)',
                'qty'          => 1,
                'unit_price'   => 75000,
                'subtotal'     => 75000,
                'bpjs_covered' => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
        ]);

        // Initial Audit Log
        $this->db->table('audit_logs')->insert([
            'branch_id'   => $branchId,
            'user_id'     => $userMap['admin'],
            'user_name'   => 'Administrator Klinik',
            'user_role'   => 'admin',
            'action'      => 'SEED',
            'table_name'  => 'branches',
            'record_id'   => (string) $branchId,
            'description' => 'Inisialisasi data awal klinik cabang PUSAT (db_klinik)',
            'old_data'    => null,
            'new_data'    => json_encode(['branch_code' => 'PUSAT']),
            'ip_address'  => '127.0.0.1',
            'user_agent'  => 'CLI Seeder',
            'created_at'  => $now,
        ]);
    }
}
