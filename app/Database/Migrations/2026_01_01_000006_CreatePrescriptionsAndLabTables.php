<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePrescriptionsAndLabTables extends Migration
{
    public function up()
    {
        // 1. prescriptions
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'visit_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'doctor_id' => ['type' => 'INT', 'unsigned' => true],
            'prescription_no' => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['menunggu_verifikasi', 'disiapkan', 'siap_serah', 'diserahkan', 'batal'], 'default' => 'menunggu_verifikasi'],
            'allergy_warning_ack' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'verified_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'verified_at' => ['type' => 'DATETIME', 'null' => true],
            'dispensed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'dispensed_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['branch_id', 'status']);
        $this->forge->addForeignKey('visit_id', 'visits', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('patient_id', 'patients', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('prescriptions', true, ['ENGINE' => 'InnoDB']);

        // 2. prescription_items
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'prescription_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'medicine_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'is_racikan' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'racikan_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'racikan_details_json' => ['type' => 'LONGTEXT', 'null' => true],
            'item_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'qty_requested' => ['type' => 'INT', 'default' => 1],
            'qty_dispensed' => ['type' => 'INT', 'default' => 1],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Tablet'],
            'signa' => ['type' => 'VARCHAR', 'constraint' => 120],
            'instruction' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'unit_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'subtotal' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'bpjs_covered' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'batch_allocations_json' => ['type' => 'LONGTEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('prescription_id', 'prescriptions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('medicine_id', 'medicines', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('prescription_items', true, ['ENGINE' => 'InnoDB']);

        // 3. medicine_stock_movements
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'medicine_id' => ['type' => 'INT', 'unsigned' => true],
            'batch_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'movement_type' => ['type' => 'ENUM', 'constraint' => ['in', 'out_dispense', 'adjustment', 'expired']],
            'qty_change' => ['type' => 'INT'],
            'qty_after' => ['type' => 'INT'],
            'reference_type' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'reference_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'notes' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['medicine_id', 'created_at']);
        $this->forge->addForeignKey('medicine_id', 'medicines', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('batch_id', 'medicine_batches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('medicine_stock_movements', true, ['ENGINE' => 'InnoDB']);

        // 4. lab_orders
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'visit_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'doctor_id' => ['type' => 'INT', 'unsigned' => true],
            'order_no' => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'clinical_notes' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['ordered', 'sampling', 'completed', 'cancelled'], 'default' => 'ordered'],
            'ordered_at' => ['type' => 'DATETIME'],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'completed_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['visit_id', 'status']);
        $this->forge->addForeignKey('visit_id', 'visits', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('patient_id', 'patients', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('lab_orders', true, ['ENGINE' => 'InnoDB']);

        // 5. lab_order_items
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'lab_order_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'lab_test_id' => ['type' => 'INT', 'unsigned' => true],
            'test_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'test_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'reference_range' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'result_value' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'flag' => ['type' => 'ENUM', 'constraint' => ['normal', 'tinggi', 'rendah', 'kritis'], 'null' => true],
            'notes' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'bpjs_covered' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('lab_order_id', 'lab_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('lab_test_id', 'lab_tests', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('lab_order_items', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('lab_order_items', true);
        $this->forge->dropTable('lab_orders', true);
        $this->forge->dropTable('medicine_stock_movements', true);
        $this->forge->dropTable('prescription_items', true);
        $this->forge->dropTable('prescriptions', true);
    }
}
