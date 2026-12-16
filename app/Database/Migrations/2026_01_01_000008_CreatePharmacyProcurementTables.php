<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePharmacyProcurementTables extends Migration
{
    public function up()
    {
        // 1. purchase_orders
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id'      => ['type' => 'INT', 'unsigned' => true],
            'po_number'      => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'supplier_name'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'supplier_phone' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'order_date'     => ['type' => 'DATE'],
            'expected_date'  => ['type' => 'DATE', 'null' => true],
            'status'         => ['type' => 'ENUM', 'constraint' => ['draft', 'ordered', 'partial_received', 'received', 'cancelled'], 'default' => 'draft'],
            'total_amount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'notes'          => ['type' => 'TEXT', 'null' => true],
            'created_by'     => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_by'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['branch_id', 'status']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('purchase_orders', true, ['ENGINE' => 'InnoDB']);

        // 2. purchase_order_items
        $this->forge->addField([
            'id'                => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'purchase_order_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'medicine_id'       => ['type' => 'INT', 'unsigned' => true],
            'qty_ordered'       => ['type' => 'INT', 'default' => 1],
            'qty_received'      => ['type' => 'INT', 'default' => 0],
            'unit'              => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Tablet'],
            'unit_price'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'subtotal'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('medicine_id', 'medicines', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('purchase_order_items', true, ['ENGINE' => 'InnoDB']);

        // 3. goods_receipts
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id'           => ['type' => 'INT', 'unsigned' => true],
            'purchase_order_id'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'receipt_number'      => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'invoice_supplier_no' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'supplier_name'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'received_date'       => ['type' => 'DATE'],
            'total_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'notes'               => ['type' => 'TEXT', 'null' => true],
            'received_by'         => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['branch_id', 'received_date']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('goods_receipts', true, ['ENGINE' => 'InnoDB']);

        // 4. goods_receipt_items
        $this->forge->addField([
            'id'                     => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'goods_receipt_id'       => ['type' => 'BIGINT', 'unsigned' => true],
            'purchase_order_item_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'medicine_id'            => ['type' => 'INT', 'unsigned' => true],
            'batch_no'               => ['type' => 'VARCHAR', 'constraint' => 60],
            'expired_date'           => ['type' => 'DATE'],
            'qty_received'           => ['type' => 'INT', 'default' => 1],
            'buy_price'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'subtotal'               => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'medicine_batch_id'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('goods_receipt_id', 'goods_receipts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('medicine_id', 'medicines', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('medicine_batch_id', 'medicine_batches', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('goods_receipt_items', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('goods_receipt_items', true);
        $this->forge->dropTable('goods_receipts', true);
        $this->forge->dropTable('purchase_order_items', true);
        $this->forge->dropTable('purchase_orders', true);
    }
}
