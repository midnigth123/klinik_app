<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAppointmentsAndRmeMediaTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('appointments')) {
            $this->forge->addField([
                'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'        => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'patient_id'       => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'patient_name'     => ['type' => 'VARCHAR', 'constraint' => 150],
                'patient_phone'    => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'polyclinic_id'    => ['type' => 'INT', 'unsigned' => true],
                'doctor_id'        => ['type' => 'INT', 'unsigned' => true],
                'appointment_date' => ['type' => 'DATE'],
                'appointment_time' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => '09:00'],
                'guarantor_type'   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'umum'],
                'notes'            => ['type' => 'TEXT', 'null' => true],
                'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'terjadwal'],
                'visit_id'         => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'wa_reminded_at'   => ['type' => 'DATETIME', 'null' => true],
                'created_by'       => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['branch_id', 'appointment_date', 'status']);
            $this->forge->createTable('appointments', true);
        }

        if (! $this->db->tableExists('rme_media')) {
            $this->forge->addField([
                'id'               => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'branch_id'        => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
                'visit_id'         => ['type' => 'BIGINT', 'unsigned' => true],
                'patient_id'       => ['type' => 'BIGINT', 'unsigned' => true],
                'category'         => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'penunjang'],
                'title'            => ['type' => 'VARCHAR', 'constraint' => 160],
                'file_path'        => ['type' => 'VARCHAR', 'constraint' => 255],
                'mime_type'        => ['type' => 'VARCHAR', 'constraint' => 80],
                'file_size'        => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
                'notes'            => ['type' => 'TEXT', 'null' => true],
                'uploaded_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
                'uploaded_by_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['visit_id', 'patient_id']);
            $this->forge->createTable('rme_media', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('appointments', true);
        $this->forge->dropTable('rme_media', true);
    }
}
