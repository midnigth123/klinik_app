<?php

namespace App\Database\Migrations;

use App\Libraries\RbacRegistry;
use CodeIgniter\Database\Migration;

class CreateRbacPermissionsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'role_code'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'menu_key'   => ['type' => 'VARCHAR', 'constraint' => 60],
            'can_access' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['role_code', 'menu_key']);
        $this->forge->createTable('role_permissions', true, ['ENGINE' => 'InnoDB']);

        // Seed default permissions from RbacRegistry
        $matrix = RbacRegistry::defaultMatrix();
        $now    = date('Y-m-d H:i:s');
        $rows   = [];
        foreach ($matrix as $roleCode => $menus) {
            foreach ($menus as $menuKey => $allowed) {
                $rows[] = [
                    'role_code'  => $roleCode,
                    'menu_key'   => $menuKey,
                    'can_access' => $allowed ? 1 : 0,
                    'updated_at' => $now,
                ];
            }
        }
        if ($rows !== []) {
            $this->db->table('role_permissions')->insertBatch($rows);
        }
    }

    public function down()
    {
        $this->forge->dropTable('role_permissions', true);
    }
}
