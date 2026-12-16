<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBranchesAndSettingsTable extends Migration
{
    public function up()
    {
        // 1. branches
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 20, 'unique' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'address' => ['type' => 'TEXT', 'null' => true],
            'city' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'satusehat_org_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'comment' => 'FHIR Organization ID'],
            'is_main' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('branches', true, ['ENGINE' => 'InnoDB']);

        // 2. clinic_settings
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true, 'unique' => true],
            'clinic_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'clinic_tagline' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'clinic_address' => ['type' => 'TEXT', 'null' => true],
            'clinic_phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'clinic_email' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'clinic_npwp' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'is_igd_enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'rm_prefix' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'RM'],
            'rm_digits' => ['type' => 'INT', 'default' => 6],
            'queue_voice_enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'bpjs_bridging_mode' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'manual'],
            'satusehat_enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('clinic_settings', true, ['ENGINE' => 'InnoDB']);

        // 3. users
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'username' => ['type' => 'VARCHAR', 'constraint' => 60, 'unique' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 120, 'unique' => true],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'role' => ['type' => 'ENUM', 'constraint' => ['admin', 'pendaftaran_kasir', 'perawat', 'dokter', 'apoteker'], 'default' => 'perawat'],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'nip_sip' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'ihs_practitioner_id' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'comment' => 'SATUSEHAT Practitioner IHS'],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('role');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('users', true, ['ENGINE' => 'InnoDB']);

        // 4. audit_logs
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'user_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'user_role' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 40],
            'table_name' => ['type' => 'VARCHAR', 'constraint' => 80],
            'record_id' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'old_data' => ['type' => 'LONGTEXT', 'null' => true],
            'new_data' => ['type' => 'LONGTEXT', 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['branch_id', 'created_at']);
        $this->forge->addKey(['table_name', 'record_id']);
        $this->forge->addKey('action');
        $this->forge->createTable('audit_logs', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('audit_logs', true);
        $this->forge->dropTable('users', true);
        $this->forge->dropTable('clinic_settings', true);
        $this->forge->dropTable('branches', true);
    }
}
