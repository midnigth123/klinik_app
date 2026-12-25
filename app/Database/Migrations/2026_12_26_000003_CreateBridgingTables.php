<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBridgingTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('integration_configs')) {
            $this->forge->addField([
                'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'        => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'provider'         => ['type' => 'VARCHAR', 'constraint' => 30],
                'environment'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'sandbox'],
                'is_enabled'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'config_json'      => ['type' => 'TEXT', 'null' => true],
                'last_tested_at'   => ['type' => 'DATETIME', 'null' => true],
                'last_test_status' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['branch_id', 'provider']);
            $this->forge->createTable('integration_configs', true);
        }

        if (! $this->db->tableExists('bridging_logs')) {
            $this->forge->addField([
                'id'              => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'       => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'provider'        => ['type' => 'VARCHAR', 'constraint' => 30],
                'resource_type'   => ['type' => 'VARCHAR', 'constraint' => 50],
                'visit_id'        => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'patient_id'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'endpoint'        => ['type' => 'VARCHAR', 'constraint' => 255],
                'http_method'     => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'POST'],
                'request_payload' => ['type' => 'LONGTEXT', 'null' => true],
                'response_code'   => ['type' => 'INT', 'null' => true],
                'response_body'   => ['type' => 'LONGTEXT', 'null' => true],
                'external_id'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'status'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
                'error_message'   => ['type' => 'TEXT', 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['branch_id', 'provider', 'status']);
            $this->forge->createTable('bridging_logs', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('integration_configs', true);
        $this->forge->dropTable('bridging_logs', true);
    }
}
