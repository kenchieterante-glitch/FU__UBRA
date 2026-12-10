<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Every safety equipment replacement: what was replaced, when, by whom, and the old and new dates. */
class CreateEquipmentReplacements extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS equipment_replacements (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            source VARCHAR(10) NOT NULL,
            item_id INT NOT NULL,
            equipment_type VARCHAR(60) NOT NULL,
            code VARCHAR(80) NOT NULL,
            building VARCHAR(150) NULL,
            floor VARCHAR(60) NULL,
            old_expires_on DATE NULL,
            replaced_on DATE NOT NULL,
            new_expires_on DATE NOT NULL,
            replaced_by VARCHAR(120) NULL,
            notes VARCHAR(255) NULL,
            created_at DATETIME NULL,
            KEY ix_replaced_on (replaced_on)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS equipment_replacements');
    }
}
