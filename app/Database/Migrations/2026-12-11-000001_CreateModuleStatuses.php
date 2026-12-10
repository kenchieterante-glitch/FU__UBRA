<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Statuses the administrator adds in Settings, kept per module, and the one picked for a waste station on a day.
 * A row with a builtin_key holds the administrator's own wording for a built-in status.
 */
class CreateModuleStatuses extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS module_statuses (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            module VARCHAR(40) NOT NULL,
            label VARCHAR(30) NOT NULL,
            color VARCHAR(12) NOT NULL DEFAULT 'blue',
            meaning VARCHAR(160) NULL,
            builtin_key VARCHAR(20) NULL,
            created_at DATETIME NULL,
            UNIQUE KEY uq_module_label (module, label)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS waste_station_status (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            station_id INT NOT NULL,
            status_date DATE NOT NULL,
            status_id INT UNSIGNED NOT NULL,
            set_by VARCHAR(120) NULL,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_station_day (station_id, status_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS waste_station_status');
        $this->db->query('DROP TABLE IF EXISTS module_statuses');
    }
}
