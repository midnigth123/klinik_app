<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKioskAndFinanceOpsTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('clinic_expenses')) {
            $this->forge->addField([
                'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'    => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'expense_date' => ['type' => 'DATE'],
                'category'     => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'operasional'],
                'description'  => ['type' => 'VARCHAR', 'constraint' => 255],
                'amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'created_by'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['branch_id', 'expense_date']);
            $this->forge->createTable('clinic_expenses', true);
        }

        if (! $this->db->tableExists('staff_shifts')) {
            $this->forge->addField([
                'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'  => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'staff_name' => ['type' => 'VARCHAR', 'constraint' => 120],
                'role_label' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Perawat / Asisten'],
                'shift_date' => ['type' => 'DATE'],
                'shift_name' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Pagi (08:00 - 15:00)'],
                'notes'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['branch_id', 'shift_date']);
            $this->forge->createTable('staff_shifts', true);
        }

        if (! $this->db->tableExists('assistant_commissions')) {
            $this->forge->addField([
                'id'          => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'   => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'comm_date'   => ['type' => 'DATE'],
                'staff_name'  => ['type' => 'VARCHAR', 'constraint' => 120],
                'action_name' => ['type' => 'VARCHAR', 'constraint' => 180],
                'amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'notes'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['branch_id', 'comm_date']);
            $this->forge->createTable('assistant_commissions', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('clinic_expenses', true);
        $this->forge->dropTable('staff_shifts', true);
        $this->forge->dropTable('assistant_commissions', true);
    }
}
