<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBillingTables extends Migration
{
    public function up()
    {
        // 1. invoices
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'visit_id' => ['type' => 'BIGINT', 'unsigned' => true, 'unique' => true],
            'patient_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'invoice_no' => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'guarantor_type' => ['type' => 'ENUM', 'constraint' => ['umum', 'bpjs', 'asuransi'], 'default' => 'umum'],
            'subtotal' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'discount_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'discount_reason' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'bpjs_covered_total' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'patient_payable_total' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'paid_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'change_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'payment_method' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['belum_bayar', 'lunas', 'klaim_bpjs', 'batal'], 'default' => 'belum_bayar'],
            'paid_at' => ['type' => 'DATETIME', 'null' => true],
            'cashier_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['branch_id', 'status']);
        $this->forge->addForeignKey('visit_id', 'visits', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('patient_id', 'patients', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('invoices', true, ['ENGINE' => 'InnoDB']);

        // 2. invoice_items
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'invoice_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'item_type' => ['type' => 'ENUM', 'constraint' => ['konsultasi', 'tindakan', 'laboratorium', 'farmasi', 'administrasi']],
            'source_table' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'source_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'item_code' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'item_name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'qty' => ['type' => 'INT', 'default' => 1],
            'unit_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'subtotal' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'bpjs_covered' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['invoice_id', 'item_type']);
        $this->forge->addForeignKey('invoice_id', 'invoices', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('invoice_items', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('invoice_items', true);
        $this->forge->dropTable('invoices', true);
    }
}
