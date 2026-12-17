<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddClinicalAndInventoryEnhancements extends Migration
{
    public function up()
    {
        // 1. clinic_letters (Surat Sakit, Sehat, Rujukan, Informed Consent)
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id'   => ['type' => 'INT', 'unsigned' => true],
            'visit_id'    => ['type' => 'BIGINT', 'unsigned' => true],
            'patient_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            'doctor_id'   => ['type' => 'INT', 'unsigned' => true],
            'letter_type' => ['type' => 'ENUM', 'constraint' => ['sakit', 'sehat', 'rujukan', 'informed_consent']],
            'letter_no'   => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'letter_date' => ['type' => 'DATE'],
            'data_json'   => ['type' => 'LONGTEXT', 'null' => true],
            'notes'       => ['type' => 'TEXT', 'null' => true],
            'created_by'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['visit_id', 'letter_type']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('visit_id', 'visits', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('patient_id', 'patients', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('clinic_letters', true, ['ENGINE' => 'InnoDB']);

        // 2. suppliers (Master Supplier / PBF)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id'  => ['type' => 'INT', 'unsigned' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'phone'      => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'address'    => ['type' => 'TEXT', 'null' => true],
            'npwp'       => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['branch_id', 'code']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('suppliers', true, ['ENGINE' => 'InnoDB']);

        // 3. stock_opnames & stock_opname_items
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id'   => ['type' => 'INT', 'unsigned' => true],
            'opname_no'   => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'opname_date' => ['type' => 'DATE'],
            'notes'       => ['type' => 'TEXT', 'null' => true],
            'created_by'  => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('stock_opnames', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'stock_opname_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'medicine_id'     => ['type' => 'INT', 'unsigned' => true],
            'batch_id'        => ['type' => 'BIGINT', 'unsigned' => true],
            'system_qty'      => ['type' => 'INT'],
            'physical_qty'    => ['type' => 'INT'],
            'diff_qty'        => ['type' => 'INT'],
            'adjustment_type' => ['type' => 'ENUM', 'constraint' => ['adjustment', 'expired'], 'default' => 'adjustment'],
            'reason'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('stock_opname_id', 'stock_opnames', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('medicine_id', 'medicines', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('batch_id', 'medicine_batches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('stock_opname_items', true, ['ENGINE' => 'InnoDB']);

        // 4. medicine_returns & medicine_return_items
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id'     => ['type' => 'INT', 'unsigned' => true],
            'return_no'     => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'return_type'   => ['type' => 'ENUM', 'constraint' => ['patient_return', 'supplier_return']],
            'reference_no'  => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'supplier_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'return_date'   => ['type' => 'DATE'],
            'reason'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'total_qty'     => ['type' => 'INT', 'default' => 0],
            'created_by'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('medicine_returns', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id'                 => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'medicine_return_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'medicine_id'        => ['type' => 'INT', 'unsigned' => true],
            'batch_id'           => ['type' => 'BIGINT', 'unsigned' => true],
            'qty'                => ['type' => 'INT'],
            'notes'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('medicine_return_id', 'medicine_returns', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('medicine_id', 'medicines', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('batch_id', 'medicine_batches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('medicine_return_items', true, ['ENGINE' => 'InnoDB']);

        // 5. cashier_shifts
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id'     => ['type' => 'INT', 'unsigned' => true],
            'cashier_id'    => ['type' => 'INT', 'unsigned' => true],
            'cashier_name'  => ['type' => 'VARCHAR', 'constraint' => 120],
            'opened_at'     => ['type' => 'DATETIME'],
            'closed_at'     => ['type' => 'DATETIME', 'null' => true],
            'opening_cash'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'expected_cash' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'actual_cash'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'diff_cash'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'notes'         => ['type' => 'TEXT', 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['open', 'closed'], 'default' => 'open'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['branch_id', 'status']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('cashier_shifts', true, ['ENGINE' => 'InnoDB']);

        // 6. Extend invoices & invoice_items
        $this->forge->addColumn('invoices', [
            'shift_id'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'cashier_id'],
            'void_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'notes'],
            'voided_by'   => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'void_reason'],
            'voided_at'   => ['type' => 'DATETIME', 'null' => true, 'after' => 'voided_by'],
        ]);

        $this->db->query("ALTER TABLE `invoice_items` MODIFY COLUMN `item_type` ENUM('konsultasi', 'tindakan', 'laboratorium', 'farmasi', 'administrasi', 'lainnya') NOT NULL");
    }

    public function down()
    {
        $this->db->query("ALTER TABLE `invoice_items` MODIFY COLUMN `item_type` ENUM('konsultasi', 'tindakan', 'laboratorium', 'farmasi', 'administrasi') NOT NULL");
        $this->forge->dropColumn('invoices', ['shift_id', 'void_reason', 'voided_by', 'voided_at']);
        $this->forge->dropTable('cashier_shifts', true);
        $this->forge->dropTable('medicine_return_items', true);
        $this->forge->dropTable('medicine_returns', true);
        $this->forge->dropTable('stock_opname_items', true);
        $this->forge->dropTable('stock_opnames', true);
        $this->forge->dropTable('suppliers', true);
        $this->forge->dropTable('clinic_letters', true);
    }
}
