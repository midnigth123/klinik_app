<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateVisitsAndQueuesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'no_registrasi' => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'visit_type' => ['type' => 'ENUM', 'constraint' => ['rawat_jalan', 'igd'], 'default' => 'rawat_jalan'],
            'guarantor_type' => ['type' => 'ENUM', 'constraint' => ['umum', 'bpjs', 'asuransi'], 'default' => 'umum'],
            'bpjs_sep_no' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'polyclinic_id' => ['type' => 'INT', 'unsigned' => true],
            'doctor_id' => ['type' => 'INT', 'unsigned' => true],
            'visit_date' => ['type' => 'DATE'],
            'visit_datetime' => ['type' => 'DATETIME'],
            'queue_number' => ['type' => 'VARCHAR', 'constraint' => 20],
            'queue_seq' => ['type' => 'INT', 'default' => 1],
            'queue_status' => ['type' => 'ENUM', 'constraint' => ['menunggu', 'dipanggil', 'diperiksa', 'selesai', 'batal'], 'default' => 'menunggu'],
            'called_at' => ['type' => 'DATETIME', 'null' => true],
            'started_at' => ['type' => 'DATETIME', 'null' => true],
            'finished_at' => ['type' => 'DATETIME', 'null' => true],
            'triage_level' => ['type' => 'ENUM', 'constraint' => ['merah', 'kuning', 'hijau', 'hitam'], 'null' => true],
            'chief_complaint' => ['type' => 'TEXT', 'null' => true],
            'encounter_ihs_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'comment' => 'SATUSEHAT Encounter ID'],
            'payment_status' => ['type' => 'ENUM', 'constraint' => ['belum_bayar', 'lunas', 'klaim_bpjs', 'batal'], 'default' => 'belum_bayar'],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['branch_id', 'visit_date', 'polyclinic_id']);
        $this->forge->addKey(['patient_id', 'visit_date']);
        $this->forge->addKey('queue_status');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('patient_id', 'patients', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('polyclinic_id', 'polyclinics', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('doctor_id', 'doctors', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('visits', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('visits', true);
    }
}
