<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMasterClinicTables extends Migration
{
    public function up()
    {
        // 1. polyclinics
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 20],
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'specialist_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'umum'],
            'queue_prefix' => ['type' => 'VARCHAR', 'constraint' => 5, 'default' => 'A'],
            'consultation_fee' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 50000.00],
            'satusehat_location_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'comment' => 'FHIR Location ID'],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['branch_id', 'code']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('polyclinics', true, ['ENGINE' => 'InnoDB']);

        // 2. doctors
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'polyclinic_id' => ['type' => 'INT', 'unsigned' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 20],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'specialization' => ['type' => 'VARCHAR', 'constraint' => 100],
            'sip_number' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'str_number' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'ihs_practitioner_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'comment' => 'SATUSEHAT Practitioner IHS'],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'consultation_fee' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['branch_id', 'code']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('polyclinic_id', 'polyclinics', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('doctors', true, ['ENGINE' => 'InnoDB']);

        // 3. doctor_schedules
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'doctor_id' => ['type' => 'INT', 'unsigned' => true],
            'day_of_week' => ['type' => 'TINYINT', 'constraint' => 1, 'comment' => '1=Senin .. 7=Minggu'],
            'start_time' => ['type' => 'TIME'],
            'end_time' => ['type' => 'TIME'],
            'quota' => ['type' => 'INT', 'default' => 30],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['doctor_id', 'day_of_week']);
        $this->forge->addForeignKey('doctor_id', 'doctors', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('doctor_schedules', true, ['ENGINE' => 'InnoDB']);

        // 4. patients
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'no_rm' => ['type' => 'VARCHAR', 'constraint' => 25, 'unique' => true],
            'nik' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'no_bpjs' => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'ihs_patient_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'comment' => 'SATUSEHAT Patient IHS Number'],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'birth_place' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'birth_date' => ['type' => 'DATE'],
            'gender' => ['type' => 'ENUM', 'constraint' => ['L', 'P']],
            'blood_type' => ['type' => 'VARCHAR', 'constraint' => 5, 'default' => '-'],
            'marital_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'religion' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'occupation' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'address' => ['type' => 'TEXT', 'null' => true],
            'rt_rw' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'kelurahan' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'kecamatan' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'city' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'province' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'emergency_contact_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'emergency_contact_relation' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'emergency_contact_phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'has_allergy' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'allergy_notes' => ['type' => 'TEXT', 'null' => true],
            'general_consent_signed' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'general_consent_at' => ['type' => 'DATETIME', 'null' => true],
            'general_consent_signer' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('nik');
        $this->forge->addKey('no_bpjs');
        $this->forge->addKey('full_name');
        $this->forge->addKey('phone');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('patients', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('patients', true);
        $this->forge->dropTable('doctor_schedules', true);
        $this->forge->dropTable('doctors', true);
        $this->forge->dropTable('polyclinics', true);
    }
}
