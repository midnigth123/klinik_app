<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInstallmentsAndMedicalAssetsTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('invoice_installments')) {
            $this->forge->addField([
                'id'                => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'         => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'invoice_id'        => ['type' => 'BIGINT', 'unsigned' => true],
                'amount'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'payment_method'    => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'tunai'],
                'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'notes'             => ['type' => 'TEXT', 'null' => true],
                'cashier_id'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'cashier_name'      => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'paid_at'           => ['type' => 'DATETIME', 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('invoice_id');
            $this->forge->createTable('invoice_installments', true);
        }

        if (! $this->db->tableExists('medical_consumables')) {
            $this->forge->addField([
                'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'  => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'code'       => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'       => ['type' => 'VARCHAR', 'constraint' => 160],
                'category'   => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'bmhp_umum'],
                'unit'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Pcs'],
                'stock_qty'  => ['type' => 'INT', 'default' => 0],
                'min_stock'  => ['type' => 'INT', 'default' => 5],
                'unit_cost'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'notes'      => ['type' => 'TEXT', 'null' => true],
                'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['branch_id', 'category']);
            $this->forge->createTable('medical_consumables', true);
        }

        if (! $this->db->tableExists('medical_consumable_logs')) {
            $this->forge->addField([
                'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'     => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'consumable_id' => ['type' => 'BIGINT', 'unsigned' => true],
                'type'          => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'in'],
                'qty'           => ['type' => 'INT', 'default' => 0],
                'notes'         => ['type' => 'TEXT', 'null' => true],
                'user_id'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'user_name'     => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('consumable_id');
            $this->forge->createTable('medical_consumable_logs', true);
        }

        if (! $this->db->tableExists('medical_assets')) {
            $this->forge->addField([
                'id'                    => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'             => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'asset_code'            => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'                  => ['type' => 'VARCHAR', 'constraint' => 160],
                'polyclinic_id'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'brand_model'           => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'serial_no'             => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'last_service_date'     => ['type' => 'DATE', 'null' => true],
                'next_calibration_date' => ['type' => 'DATE', 'null' => true],
                'status'                => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'laik'],
                'notes'                 => ['type' => 'TEXT', 'null' => true],
                'created_at'            => ['type' => 'DATETIME', 'null' => true],
                'updated_at'            => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['branch_id', 'status']);
            $this->forge->createTable('medical_assets', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('invoice_installments', true);
        $this->forge->dropTable('medical_consumables', true);
        $this->forge->dropTable('medical_consumable_logs', true);
        $this->forge->dropTable('medical_assets', true);
    }
}
