<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Unit, asset custodian and classification of each facility (building), kept beside the building list. */
class CreateFacilityDetails extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS facility_details (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            building VARCHAR(150) NOT NULL,
            department_id INT(11) NULL,
            asset_custodian VARCHAR(120) NULL,
            classification VARCHAR(20) NOT NULL DEFAULT 'Regular',
            updated_at DATETIME NULL,
            UNIQUE KEY uq_facility_building (building)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS facility_details');
    }
}
