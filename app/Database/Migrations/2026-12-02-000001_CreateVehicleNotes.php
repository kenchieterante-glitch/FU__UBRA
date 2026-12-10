<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Notes people post on a vehicle record (Vehicle Management > vehicle details). */
class CreateVehicleNotes extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'vehicle_id' => ['type' => 'INT', 'constraint' => 11],
            'note'       => ['type' => 'TEXT'],
            'posted_by'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('vehicle_id');
        $this->forge->createTable('vehicle_notes', true);
    }

    public function down()
    {
        $this->forge->dropTable('vehicle_notes', true);
    }
}
