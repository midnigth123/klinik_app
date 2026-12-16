<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMasterCatalogTables extends Migration
{
    public function up()
    {
        // 1. icd10_codes
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 15, 'unique' => true],
            'name_en' => ['type' => 'VARCHAR', 'constraint' => 255],
            'name_id' => ['type' => 'VARCHAR', 'constraint' => 255],
            'category' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('name_id');
        $this->forge->createTable('icd10_codes', true, ['ENGINE' => 'InnoDB']);

        // 2. icd9cm_codes
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 15, 'unique' => true],
            'name_en' => ['type' => 'VARCHAR', 'constraint' => 255],
            'name_id' => ['type' => 'VARCHAR', 'constraint' => 255],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('name_id');
        $this->forge->createTable('icd9cm_codes', true, ['ENGINE' => 'InnoDB']);

        // 3. services (tindakan & layanan)
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'category' => ['type' => 'ENUM', 'constraint' => ['konsultasi', 'tindakan', 'keperawatan', 'administrasi', 'igd'], 'default' => 'tindakan'],
            'polyclinic_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'icd9cm_code' => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'bpjs_covered' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['branch_id', 'code']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('polyclinic_id', 'polyclinics', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('services', true, ['ENGINE' => 'InnoDB']);

        // 4. lab_tests
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'category' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Hematologi'],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'reference_range' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'loinc_code' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'comment' => 'SATUSEHAT LOINC Code'],
            'price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'bpjs_covered' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['branch_id', 'code']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('lab_tests', true, ['ENGINE' => 'InnoDB']);

        // 5. medicines
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'generic_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'category' => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Tablet'],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Tablet'],
            'kfa_code' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'comment' => 'SATUSEHAT KFA Code'],
            'buy_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'sell_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'min_stock' => ['type' => 'INT', 'default' => 10],
            'bpjs_covered' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['branch_id', 'code']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('medicines', true, ['ENGINE' => 'InnoDB']);

        // 6. medicine_batches (FEFO inventory)
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'branch_id' => ['type' => 'INT', 'unsigned' => true],
            'medicine_id' => ['type' => 'INT', 'unsigned' => true],
            'batch_no' => ['type' => 'VARCHAR', 'constraint' => 60],
            'expired_date' => ['type' => 'DATE'],
            'qty_initial' => ['type' => 'INT', 'default' => 0],
            'qty_remaining' => ['type' => 'INT', 'default' => 0],
            'buy_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'received_at' => ['type' => 'DATE'],
            'supplier' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['medicine_id', 'expired_date', 'qty_remaining']);
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('medicine_id', 'medicines', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('medicine_batches', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('medicine_batches', true);
        $this->forge->dropTable('medicines', true);
        $this->forge->dropTable('lab_tests', true);
        $this->forge->dropTable('services', true);
        $this->forge->dropTable('icd9cm_codes', true);
        $this->forge->dropTable('icd10_codes', true);
    }
}
