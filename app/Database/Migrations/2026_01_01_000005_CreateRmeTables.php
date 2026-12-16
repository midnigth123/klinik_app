<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRmeTables extends Migration
{
    public function up()
    {
        // 1. rme_assessments
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'visit_id' => ['type' => 'BIGINT', 'unsigned' => true, 'unique' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'assessed_by' => ['type' => 'INT', 'unsigned' => true],
            'assessed_role' => ['type' => 'VARCHAR', 'constraint' => 30],
            'chief_complaint' => ['type' => 'TEXT', 'null' => true],
            'history_present_illness' => ['type' => 'TEXT', 'null' => true],
            'history_past_illness' => ['type' => 'TEXT', 'null' => true],
            'family_history' => ['type' => 'TEXT', 'null' => true],
            'allergy_history' => ['type' => 'TEXT', 'null' => true],
            'medication_history' => ['type' => 'TEXT', 'null' => true],
            'bp_systolic' => ['type' => 'INT', 'null' => true],
            'bp_diastolic' => ['type' => 'INT', 'null' => true],
            'heart_rate' => ['type' => 'INT', 'null' => true],
            'temperature' => ['type' => 'DECIMAL', 'constraint' => '4,1', 'null' => true],
            'respiratory_rate' => ['type' => 'INT', 'null' => true],
            'spo2' => ['type' => 'INT', 'null' => true],
            'weight_kg' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'height_cm' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'bmi' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'gcs' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'pain_scale' => ['type' => 'TINYINT', 'null' => true],
            'physical_exam' => ['type' => 'TEXT', 'null' => true],
            'specialist_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'umum'],
            'specialist_data_json' => ['type' => 'LONGTEXT', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['draft', 'final'], 'default' => 'draft'],
            'finalized_at' => ['type' => 'DATETIME', 'null' => true],
            'finalized_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('patient_id');
        $this->forge->addForeignKey('visit_id', 'visits', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('patient_id', 'patients', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('rme_assessments', true, ['ENGINE' => 'InnoDB']);

        // 2. rme_cppt
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'visit_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true],
            'ppa_role' => ['type' => 'VARCHAR', 'constraint' => 30],
            'ppa_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'subjective' => ['type' => 'TEXT', 'null' => true],
            'objective' => ['type' => 'TEXT', 'null' => true],
            'assessment_text' => ['type' => 'TEXT', 'null' => true],
            'plan_text' => ['type' => 'TEXT', 'null' => true],
            'instruction_text' => ['type' => 'TEXT', 'null' => true],
            'diagnoses_json' => ['type' => 'LONGTEXT', 'null' => true],
            'procedures_json' => ['type' => 'LONGTEXT', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['draft', 'final'], 'default' => 'draft'],
            'finalized_at' => ['type' => 'DATETIME', 'null' => true],
            'finalized_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['visit_id', 'created_at']);
        $this->forge->addForeignKey('visit_id', 'visits', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('patient_id', 'patients', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('rme_cppt', true, ['ENGINE' => 'InnoDB']);

        // 3. rme_addendums (immutability revision log for finalized clinical notes)
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'visit_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'target_table' => ['type' => 'ENUM', 'constraint' => ['rme_assessments', 'rme_cppt']],
            'target_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'author_id' => ['type' => 'INT', 'unsigned' => true],
            'author_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'author_role' => ['type' => 'VARCHAR', 'constraint' => 30],
            'reason' => ['type' => 'VARCHAR', 'constraint' => 255],
            'addendum_note' => ['type' => 'LONGTEXT'],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['target_table', 'target_id']);
        $this->forge->addForeignKey('visit_id', 'visits', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('rme_addendums', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('rme_addendums', true);
        $this->forge->dropTable('rme_cppt', true);
        $this->forge->dropTable('rme_assessments', true);
    }
}
