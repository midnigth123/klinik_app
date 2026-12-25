<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTreatmentPackagesTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('treatment_packages')) {
            $this->forge->addField([
                'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'     => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'code'          => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'          => ['type' => 'VARCHAR', 'constraint' => 160],
                'total_sessions'=> ['type' => 'INT', 'default' => 1],
                'price'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'validity_days' => ['type' => 'INT', 'default' => 365],
                'description'   => ['type' => 'TEXT', 'null' => true],
                'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('treatment_packages', true);
        }

        if (! $this->db->tableExists('patient_packages')) {
            $this->forge->addField([
                'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'      => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'patient_id'     => ['type' => 'BIGINT', 'unsigned' => true],
                'package_id'     => ['type' => 'BIGINT', 'unsigned' => true],
                'package_name'   => ['type' => 'VARCHAR', 'constraint' => 160],
                'total_sessions' => ['type' => 'INT', 'default' => 1],
                'used_sessions'  => ['type' => 'INT', 'default' => 0],
                'price_paid'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'start_date'     => ['type' => 'DATE'],
                'expired_date'   => ['type' => 'DATE', 'null' => true],
                'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'aktif'],
                'notes'          => ['type' => 'TEXT', 'null' => true],
                'created_by'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['branch_id', 'patient_id', 'status']);
            $this->forge->createTable('patient_packages', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('treatment_packages', true);
        $this->forge->dropTable('patient_packages', true);
    }
}
