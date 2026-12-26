<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Standar Kode ICD-10 & ICD-9-CM untuk Klinik / FKTP mengacu pada:
 * - KMK No. HK.01.07/MENKES/1186/2022 (Panduan Praktik Klinis Dokter di FKTP)
 * - KMK No. HK.01.07/MENKES/1423/2022 (Pedoman Variabel & Meta Data RME / SATUSEHAT)
 * - PMK No. 24 Tahun 2022 tentang Rekam Medis Elektronik
 */
class PermenkesIcdSeeder extends Seeder
{
    public static function getIcd10Data(): array
    {
        return [
            // Infeksi & Parasit
            ['code' => 'A01.0', 'name_id' => 'Demam Tifoid', 'name_en' => 'Typhoid fever', 'category' => 'Infeksi'],
            ['code' => 'A03.9', 'name_id' => 'Disentri Basiler (Shigelosis)', 'name_en' => 'Shigellosis, unspecified', 'category' => 'Infeksi'],
            ['code' => 'A06.9', 'name_id' => 'Amebiasis', 'name_en' => 'Amebiasis, unspecified', 'category' => 'Infeksi'],
            ['code' => 'A09',   'name_id' => 'Gastroenteritis Akut / Diare', 'name_en' => 'Infectious gastroenteritis and colitis', 'category' => 'Infeksi'],
            ['code' => 'A15.0', 'name_id' => 'Tuberkulosis Paru BTA Positif', 'name_en' => 'Tuberculosis of lung', 'category' => 'Infeksi'],
            ['code' => 'A90',   'name_id' => 'Demam Dengue', 'name_en' => 'Dengue fever', 'category' => 'Infeksi'],
            ['code' => 'A91',   'name_id' => 'Demam Berdarah Dengue (DBD)', 'name_en' => 'Dengue haemorrhagic fever', 'category' => 'Infeksi'],
            ['code' => 'B00.9', 'name_id' => 'Infeksi Herpes Simpleks', 'name_en' => 'Herpesviral infection, unspecified', 'category' => 'Infeksi'],
            ['code' => 'B01.9', 'name_id' => 'Varisela (Cacar Air)', 'name_en' => 'Varicella without complication', 'category' => 'Infeksi'],
            ['code' => 'B02.9', 'name_id' => 'Herpes Zoster (Dompo)', 'name_en' => 'Zoster without complication', 'category' => 'Infeksi'],
            ['code' => 'B05.9', 'name_id' => 'Morbili (Campak)', 'name_en' => 'Measles without complication', 'category' => 'Infeksi'],
            ['code' => 'B26.9', 'name_id' => 'Parotitis Epidemika (Gondongan)', 'name_en' => 'Mumps without complication', 'category' => 'Infeksi'],
            ['code' => 'B34.9', 'name_id' => 'Infeksi Virus / Observasi Febris', 'name_en' => 'Viral infection, unspecified', 'category' => 'Infeksi'],
            ['code' => 'B35.3', 'name_id' => 'Tinea Pedis (Kutu Air)', 'name_en' => 'Tinea pedis', 'category' => 'Kulit'],
            ['code' => 'B35.4', 'name_id' => 'Tinea Korporis (Kurap)', 'name_en' => 'Tinea corporis', 'category' => 'Kulit'],
            ['code' => 'B37.0', 'name_id' => 'Kandidiasis Oral', 'name_en' => 'Candidal stomatitis', 'category' => 'Gigi & Mulut'],
            ['code' => 'B86',   'name_id' => 'Skabies (Kudis)', 'name_en' => 'Scabies', 'category' => 'Kulit'],

            // Darah, Endokrin & Metabolik
            ['code' => 'D50.9', 'name_id' => 'Anemia Defisiensi Besi', 'name_en' => 'Iron deficiency anaemia, unspecified', 'category' => 'Hematologi'],
            ['code' => 'D64.9', 'name_id' => 'Anemia YTT', 'name_en' => 'Anaemia, unspecified', 'category' => 'Hematologi'],
            ['code' => 'E10.9', 'name_id' => 'Diabetes Melitus Tipe 1', 'name_en' => 'Type 1 diabetes mellitus without complications', 'category' => 'Endokrin'],
            ['code' => 'E11.9', 'name_id' => 'Diabetes Melitus Tipe 2 Tanpa Komplikasi', 'name_en' => 'Type 2 diabetes mellitus without complications', 'category' => 'Endokrin'],
            ['code' => 'E66.9', 'name_id' => 'Obesitas', 'name_en' => 'Obesity, unspecified', 'category' => 'Endokrin'],
            ['code' => 'E78.5', 'name_id' => 'Dislipidemia / Hiperlipidemia', 'name_en' => 'Hyperlipidaemia, unspecified', 'category' => 'Endokrin'],
            ['code' => 'E79.0', 'name_id' => 'Hiperurisemia Tanpa Gejala Artritis', 'name_en' => 'Hyperuricaemia without signs of inflammatory arthritis', 'category' => 'Endokrin'],
            ['code' => 'E86',   'name_id' => 'Dehidrasi / Kekurangan Cairan', 'name_en' => 'Volume depletion', 'category' => 'Metabolik'],

            // Saraf, Mata & THT
            ['code' => 'G43.9', 'name_id' => 'Migrain', 'name_en' => 'Migraine, unspecified', 'category' => 'Neurologi'],
            ['code' => 'G44.2', 'name_id' => 'Sakit Kepala Tegang (Tension-Type Headache)', 'name_en' => 'Tension-type headache', 'category' => 'Neurologi'],
            ['code' => 'H10.0', 'name_id' => 'Konjungtivitis Mukopurulen', 'name_en' => 'Mucopurulent conjunctivitis', 'category' => 'Mata'],
            ['code' => 'H10.9', 'name_id' => 'Konjungtivitis Akut', 'name_en' => 'Conjunctivitis, unspecified', 'category' => 'Mata'],
            ['code' => 'H11.0', 'name_id' => 'Pterigium', 'name_en' => 'Pterygium of eye', 'category' => 'Mata'],
            ['code' => 'H52.1', 'name_id' => 'Miopia (Rabun Jauh)', 'name_en' => 'Myopia', 'category' => 'Mata'],
            ['code' => 'H60.9', 'name_id' => 'Otitis Eksterna', 'name_en' => 'Otitis externa, unspecified', 'category' => 'THT'],
            ['code' => 'H65.9', 'name_id' => 'Otitis Media Non-Supuratif', 'name_en' => 'Nonsuppurative otitis media, unspecified', 'category' => 'THT'],
            ['code' => 'H66.9', 'name_id' => 'Otitis Media Akut / Supuratif', 'name_en' => 'Otitis media, unspecified', 'category' => 'THT'],
            ['code' => 'H81.1', 'name_id' => 'Vertigo Posisional Jinak (BPPV)', 'name_en' => 'Benign paroxysmal vertigo', 'category' => 'THT'],
            ['code' => 'H91.9', 'name_id' => 'Gangguan Pendengaran', 'name_en' => 'Hearing loss, unspecified', 'category' => 'THT'],

            // Kardiovaskular & Respirasi
            ['code' => 'I10',   'name_id' => 'Hipertensi Esensial (Primer)', 'name_en' => 'Essential (primary) hypertension', 'category' => 'Kardiovaskular'],
            ['code' => 'I11.9', 'name_id' => 'Penyakit Jantung Hipertensi', 'name_en' => 'Hypertensive heart disease without heart failure', 'category' => 'Kardiovaskular'],
            ['code' => 'I20.9', 'name_id' => 'Angina Pektoris', 'name_en' => 'Angina pectoris, unspecified', 'category' => 'Kardiovaskular'],
            ['code' => 'I50.9', 'name_id' => 'Gagal Jantung', 'name_en' => 'Heart failure, unspecified', 'category' => 'Kardiovaskular'],
            ['code' => 'J00',   'name_id' => 'Nasofaringitis Akut / Common Cold', 'name_en' => 'Acute nasopharyngitis', 'category' => 'Respirasi'],
            ['code' => 'J01.9', 'name_id' => 'Sinusitis Akut', 'name_en' => 'Acute sinusitis, unspecified', 'category' => 'Respirasi'],
            ['code' => 'J02.9', 'name_id' => 'Faringitis Akut', 'name_en' => 'Acute pharyngitis, unspecified', 'category' => 'Respirasi'],
            ['code' => 'J03.9', 'name_id' => 'Tonsilitis Akut', 'name_en' => 'Acute tonsillitis, unspecified', 'category' => 'Respirasi'],
            ['code' => 'J06.9', 'name_id' => 'ISPA (Infeksi Saluran Pernapasan Akut)', 'name_en' => 'Acute upper respiratory infection', 'category' => 'Respirasi'],
            ['code' => 'J18.9', 'name_id' => 'Pneumonia', 'name_en' => 'Pneumonia, unspecified organism', 'category' => 'Respirasi'],
            ['code' => 'J20.9', 'name_id' => 'Bronkitis Akut', 'name_en' => 'Acute bronchitis, unspecified', 'category' => 'Respirasi'],
            ['code' => 'J30.4', 'name_id' => 'Rinitis Alergi', 'name_en' => 'Allergic rhinitis, unspecified', 'category' => 'Respirasi'],
            ['code' => 'J44.9', 'name_id' => 'Penyakit Paru Obstruktif Kronis (PPOK)', 'name_en' => 'Chronic obstructive pulmonary disease', 'category' => 'Respirasi'],
            ['code' => 'J45.9', 'name_id' => 'Asma Bronkial', 'name_en' => 'Asthma, unspecified', 'category' => 'Respirasi'],

            // Gigi & Mulut (Dental)
            ['code' => 'K00.6', 'name_id' => 'Persistensi Gigi Sulung', 'name_en' => 'Disturbances in tooth eruption', 'category' => 'Gigi & Mulut'],
            ['code' => 'K01.1', 'name_id' => 'Gigi Impaksi', 'name_en' => 'Impacted teeth', 'category' => 'Gigi & Mulut'],
            ['code' => 'K02.0', 'name_id' => 'Karies Terbatas pada Email', 'name_en' => 'Caries limited to enamel', 'category' => 'Gigi & Mulut'],
            ['code' => 'K02.1', 'name_id' => 'Karies Dentin', 'name_en' => 'Caries of dentine', 'category' => 'Gigi & Mulut'],
            ['code' => 'K02.9', 'name_id' => 'Karies Gigi', 'name_en' => 'Dental caries, unspecified', 'category' => 'Gigi & Mulut'],
            ['code' => 'K04.0', 'name_id' => 'Pulpitis (Peradangan Pulpa Gigi)', 'name_en' => 'Pulpitis', 'category' => 'Gigi & Mulut'],
            ['code' => 'K04.1', 'name_id' => 'Nekrosis Pulpa Gigi', 'name_en' => 'Necrosis of pulp', 'category' => 'Gigi & Mulut'],
            ['code' => 'K04.5', 'name_id' => 'Periodontitis Apikalis Kronis', 'name_en' => 'Chronic apical periodontitis', 'category' => 'Gigi & Mulut'],
            ['code' => 'K04.7', 'name_id' => 'Abses Periapikal Tanpa Sinus', 'name_en' => 'Periapical abscess without sinus', 'category' => 'Gigi & Mulut'],
            ['code' => 'K05.0', 'name_id' => 'Gingivitis Akut', 'name_en' => 'Acute gingivitis', 'category' => 'Gigi & Mulut'],
            ['code' => 'K05.1', 'name_id' => 'Gingivitis Kronis / Karang Gigi', 'name_en' => 'Chronic gingivitis', 'category' => 'Gigi & Mulut'],
            ['code' => 'K05.3', 'name_id' => 'Periodontitis Kronis', 'name_en' => 'Chronic periodontitis', 'category' => 'Gigi & Mulut'],
            ['code' => 'K07.4', 'name_id' => 'Maloklusi Gigi', 'name_en' => 'Malocclusion, unspecified', 'category' => 'Gigi & Mulut'],
            ['code' => 'K12.0', 'name_id' => 'Stomatitis Aftosa Rekuren (Sariawan)', 'name_en' => 'Recurrent oral aphthae', 'category' => 'Gigi & Mulut'],

            // Pencernaan
            ['code' => 'K21.9', 'name_id' => 'GERD (Penyakit Refluks Gastroesofageal)', 'name_en' => 'Gastro-oesophageal reflux disease', 'category' => 'Pencernaan'],
            ['code' => 'K25.9', 'name_id' => 'Ulkus Peptikum / Tukak Lambung', 'name_en' => 'Gastric ulcer, unspecified', 'category' => 'Pencernaan'],
            ['code' => 'K29.7', 'name_id' => 'Gastritis / Maag', 'name_en' => 'Gastritis, unspecified', 'category' => 'Pencernaan'],
            ['code' => 'K30',   'name_id' => 'Dispepsia Fungsional', 'name_en' => 'Functional dyspepsia', 'category' => 'Pencernaan'],
            ['code' => 'K35.8', 'name_id' => 'Apendisitis Akut (Usus Buntu)', 'name_en' => 'Other and unspecified acute appendicitis', 'category' => 'Pencernaan'],
            ['code' => 'K59.0', 'name_id' => 'Konstipasi (Sembelit)', 'name_en' => 'Constipation', 'category' => 'Pencernaan'],
            ['code' => 'K64.9', 'name_id' => 'Hemoroid (Wasir / Ambeien)', 'name_en' => 'Unspecified haemorrhoids', 'category' => 'Pencernaan'],

            // Kulit & Muskuloskeletal
            ['code' => 'L01.0', 'name_id' => 'Impetigo', 'name_en' => 'Impetigo', 'category' => 'Kulit'],
            ['code' => 'L02.9', 'name_id' => 'Abses Kulit / Furunkel (Bisul)', 'name_en' => 'Cutaneous abscess, furuncle and carbuncle', 'category' => 'Kulit'],
            ['code' => 'L08.0', 'name_id' => 'Pioderma', 'name_en' => 'Pyoderma', 'category' => 'Kulit'],
            ['code' => 'L20.9', 'name_id' => 'Dermatitis Atopik / Alergi Kulit', 'name_en' => 'Atopic dermatitis, unspecified', 'category' => 'Kulit'],
            ['code' => 'L23.9', 'name_id' => 'Dermatitis Kontak Alergi', 'name_en' => 'Allergic contact dermatitis, unspecified', 'category' => 'Kulit'],
            ['code' => 'L24.9', 'name_id' => 'Dermatitis Kontak Iritan', 'name_en' => 'Irritant contact dermatitis, unspecified', 'category' => 'Kulit'],
            ['code' => 'L30.9', 'name_id' => 'Dermatitis / Eksim YTT', 'name_en' => 'Dermatitis, unspecified', 'category' => 'Kulit'],
            ['code' => 'L50.9', 'name_id' => 'Urtikaria (Biduran)', 'name_en' => 'Urticaria, unspecified', 'category' => 'Kulit'],
            ['code' => 'L70.0', 'name_id' => 'Akne Vulgaris (Jerawat)', 'name_en' => 'Acne vulgaris', 'category' => 'Kulit'],
            ['code' => 'M10.9', 'name_id' => 'Artritis Gout (Asam Urat)', 'name_en' => 'Gout, unspecified', 'category' => 'Muskuloskeletal'],
            ['code' => 'M19.9', 'name_id' => 'Osteoartritis', 'name_en' => 'Osteoarthritis, unspecified', 'category' => 'Muskuloskeletal'],
            ['code' => 'M54.5', 'name_id' => 'Nyeri Punggung Bawah (LBP)', 'name_en' => 'Low back pain', 'category' => 'Muskuloskeletal'],
            ['code' => 'M79.1', 'name_id' => 'Mialgia / Nyeri Otot', 'name_en' => 'Myalgia', 'category' => 'Muskuloskeletal'],

            // Genitourinari, Kebidanan, Gejala & Trauma
            ['code' => 'N39.0', 'name_id' => 'Infeksi Saluran Kemih (ISK)', 'name_en' => 'Urinary tract infection, site not specified', 'category' => 'Urologi'],
            ['code' => 'O20.0', 'name_id' => 'Abortus Imminens', 'name_en' => 'Threatened abortion', 'category' => 'Kebidanan'],
            ['code' => 'O21.0', 'name_id' => 'Hiperemesis Gravidarum Ringan', 'name_en' => 'Mild hyperemesis gravidarum', 'category' => 'Kebidanan'],
            ['code' => 'O80.9', 'name_id' => 'Persalinan Spontan Normal', 'name_en' => 'Single spontaneous delivery, unspecified', 'category' => 'Kebidanan'],
            ['code' => 'R10.4', 'name_id' => 'Nyeri Abdomen / Perut', 'name_en' => 'Other and unspecified abdominal pain', 'category' => 'Gejala'],
            ['code' => 'R11',   'name_id' => 'Mual dan Muntah', 'name_en' => 'Nausea and vomiting', 'category' => 'Gejala'],
            ['code' => 'R42',   'name_id' => 'Pusing / Dizziness', 'name_en' => 'Dizziness and giddiness', 'category' => 'Gejala'],
            ['code' => 'R50.9', 'name_id' => 'Demam / Febris', 'name_en' => 'Fever, unspecified', 'category' => 'Gejala'],
            ['code' => 'R51',   'name_id' => 'Sakit Kepala / Cephalgia', 'name_en' => 'Headache', 'category' => 'Gejala'],
            ['code' => 'S93.4', 'name_id' => 'Keseleo / Sprain Pergelangan Kaki', 'name_en' => 'Sprain and strain of ankle', 'category' => 'Trauma'],
            ['code' => 'T14.0', 'name_id' => 'Luka Lecet / Vulnus Excoriatum', 'name_en' => 'Superficial injury of unspecified body region', 'category' => 'Trauma'],
            ['code' => 'T14.1', 'name_id' => 'Luka Terbuka / Vulnus Laceratum', 'name_en' => 'Open wound of unspecified body region', 'category' => 'Trauma'],
            ['code' => 'T30.0', 'name_id' => 'Luka Bakar Derajat Tidak Ditentukan', 'name_en' => 'Burn of unspecified body region', 'category' => 'Trauma'],
            ['code' => 'Z00.0', 'name_id' => 'Pemeriksaan Kesehatan Umum (MCU)', 'name_en' => 'General medical examination', 'category' => 'Layanan'],
            ['code' => 'Z23',   'name_id' => 'Imunisasi / Vaksinasi', 'name_en' => 'Need for immunization', 'category' => 'Layanan'],
            ['code' => 'Z30.0', 'name_id' => 'Konseling & Pelayanan KB', 'name_en' => 'General counselling and advice on contraception', 'category' => 'Kebidanan'],
            ['code' => 'Z34.9', 'name_id' => 'Pemeriksaan Kehamilan Normal (ANC)', 'name_en' => 'Supervision of normal pregnancy', 'category' => 'Kebidanan'],
        ];
    }

    public static function getIcd9Data(): array
    {
        return [
            // Konsultasi & Diagnostik
            ['code' => '89.01', 'name_id' => 'Anamnesis & Pemeriksaan Singkat', 'name_en' => 'Interview and evaluation, described as brief'],
            ['code' => '89.03', 'name_id' => 'Konsultasi & Pemeriksaan Medis Komprehensif', 'name_en' => 'Interview and evaluation, described as comprehensive'],
            ['code' => '89.04', 'name_id' => 'Konsultasi Dokter Spesialis', 'name_en' => 'Other interview and evaluation'],
            ['code' => '89.52', 'name_id' => 'Pemeriksaan Elektrokardiogram (EKG)', 'name_en' => 'Electrocardiogram'],
            ['code' => '87.44', 'name_id' => 'Foto Rontgen Toraks (Dada)', 'name_en' => 'Routine chest x-ray'],
            ['code' => '88.76', 'name_id' => 'USG Abdomen / Obstetri', 'name_en' => 'Diagnostic ultrasound of abdomen and retroperitoneum'],
            ['code' => '90.59', 'name_id' => 'Pemeriksaan Darah Laboratorium', 'name_en' => 'Microscopic examination of blood, other'],
            ['code' => '91.39', 'name_id' => 'Pemeriksaan Urin Lengkap', 'name_en' => 'Microscopic examination of specimen from bladder/urine'],

            // Gigi & Mulut (Dental)
            ['code' => '23.01', 'name_id' => 'Pencabutan Gigi Sulung (Anak)', 'name_en' => 'Extraction of deciduous tooth'],
            ['code' => '23.09', 'name_id' => 'Pencabutan Gigi Permanen (Ekstraksi)', 'name_en' => 'Extraction of other tooth'],
            ['code' => '23.19', 'name_id' => 'Odontektomi / Pencabutan Gigi Impaksi', 'name_en' => 'Other surgical extraction of tooth'],
            ['code' => '23.2',  'name_id' => 'Penambalan Gigi (Komposit / GIC)', 'name_en' => 'Restoration of tooth by filling'],
            ['code' => '23.41', 'name_id' => 'Pemasangan Mahkota Gigi (Crown)', 'name_en' => 'Application of crown'],
            ['code' => '23.70', 'name_id' => 'Perawatan Saluran Akar Gigi (PSA)', 'name_en' => 'Root canal, not otherwise specified'],
            ['code' => '24.31', 'name_id' => 'Insisi & Drainase Abses Gusi', 'name_en' => 'Excision of lesion or tissue of gum'],
            ['code' => '24.7',  'name_id' => 'Pemasangan Kawat Gigi (Ortodontik)', 'name_en' => 'Application of orthodontic appliance'],
            ['code' => '87.12', 'name_id' => 'Rontgen Gigi (Dental X-Ray)', 'name_en' => 'Other dental x-ray'],
            ['code' => '96.54', 'name_id' => 'Pembersihan Karang Gigi (Scaling)', 'name_en' => 'Dental scaling, polishing, and debridement'],

            // Bedah Minor, Luka, THT & IGD
            ['code' => '86.04', 'name_id' => 'Insisi & Drainase Abses Kulit', 'name_en' => 'Other incision with drainage of skin and subcutaneous tissue'],
            ['code' => '86.22', 'name_id' => 'Debridement Eksisional Luka', 'name_en' => 'Excisional debridement of wound, infection, or burn'],
            ['code' => '86.28', 'name_id' => 'Debridement Non-Eksisional Luka', 'name_en' => 'Nonexcisional debridement of wound, infection or burn'],
            ['code' => '86.59', 'name_id' => 'Penjahitan Luka (Hecting) & Perawatan Luka', 'name_en' => 'Closure of skin and subcutaneous tissue of other sites'],
            ['code' => '93.57', 'name_id' => 'Pemasangan Balut / Dressing Luka', 'name_en' => 'Application of other wound dressing'],
            ['code' => '96.52', 'name_id' => 'Irigasi Telinga (Spoeling Serumen)', 'name_en' => 'Irrigation of ear'],
            ['code' => '96.59', 'name_id' => 'Irigasi & Pencucian Luka', 'name_en' => 'Other irrigation of wound'],
            ['code' => '97.83', 'name_id' => 'Angkat Jahitan Luka (Aff Hecting)', 'name_en' => 'Removal of abdominal wall sutures'],
            ['code' => '98.11', 'name_id' => 'Ekstraksi Benda Asing Telinga', 'name_en' => 'Removal of intraluminal foreign body from ear without incision'],
            ['code' => '98.12', 'name_id' => 'Ekstraksi Benda Asing Hidung', 'name_en' => 'Removal of intraluminal foreign body from nose without incision'],

            // Terapi, Resusitasi & Kebidanan
            ['code' => '93.94', 'name_id' => 'Terapi Inhalasi / Nebulizer', 'name_en' => 'Respiratory medication administered by nebulizer'],
            ['code' => '93.96', 'name_id' => 'Terapi Oksigen (O2)', 'name_en' => 'Other oxygen enrichment'],
            ['code' => '96.04', 'name_id' => 'Intubasi Endotrakeal', 'name_en' => 'Insertion of endotracheal tube'],
            ['code' => '99.18', 'name_id' => 'Pemasangan Infus / Terapi Cairan IV', 'name_en' => 'Injection or infusion of electrolytes'],
            ['code' => '99.21', 'name_id' => 'Injeksi Antibiotik', 'name_en' => 'Injection of antibiotic'],
            ['code' => '99.23', 'name_id' => 'Injeksi Steroid', 'name_en' => 'Injection of steroid'],
            ['code' => '99.29', 'name_id' => 'Injeksi Terapeutik (IM/IV)', 'name_en' => 'Injection or infusion of other therapeutic substance'],
            ['code' => '99.48', 'name_id' => 'Tindakan Imunisasi Anak', 'name_en' => 'Administration of vaccine'],
            ['code' => '99.55', 'name_id' => 'Vaksinasi Dewasa / Influenza / TT', 'name_en' => 'Prophylactic administration of vaccine against other diseases'],
            ['code' => '99.60', 'name_id' => 'Resusitasi Jantung Paru (RJP / CPR)', 'name_en' => 'Cardiopulmonary resuscitation, not otherwise specified'],
            ['code' => '69.7',  'name_id' => 'Pemasangan Alat Kontrasepsi Dalam Rahim (IUD)', 'name_en' => 'Insertion of intrauterine contraceptive device'],
            ['code' => '73.59', 'name_id' => 'Pertolongan Persalinan Normal', 'name_en' => 'Other manually assisted delivery'],
        ];
    }

    public static function syncToDatabase($db): array
    {
        $now = date('Y-m-d H:i:s');
        $added10 = 0;
        $added9  = 0;

        $existing10 = array_flip(array_column(
            $db->table('icd10_codes')->select('code')->get()->getResultArray(),
            'code'
        ));
        $batch10 = [];
        foreach (self::getIcd10Data() as $row) {
            if (! isset($existing10[$row['code']])) {
                $row['is_active'] = 1;
                $batch10[]        = $row;
            }
        }
        if ($batch10 !== []) {
            $db->table('icd10_codes')->insertBatch($batch10);
            $added10 = count($batch10);
        }

        $existing9 = array_flip(array_column(
            $db->table('icd9cm_codes')->select('code')->get()->getResultArray(),
            'code'
        ));
        $batch9 = [];
        foreach (self::getIcd9Data() as $row) {
            if (! isset($existing9[$row['code']])) {
                $row['is_active'] = 1;
                $batch9[]         = $row;
            }
        }
        if ($batch9 !== []) {
            $db->table('icd9cm_codes')->insertBatch($batch9);
            $added9 = count($batch9);
        }

        return ['icd10' => $added10, 'icd9' => $added9];
    }

    public function run()
    {
        self::syncToDatabase($this->db);
    }
}
