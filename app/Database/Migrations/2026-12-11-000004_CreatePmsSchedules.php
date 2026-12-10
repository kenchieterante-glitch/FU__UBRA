<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Preventive maintenance schedule: recurring tasks, and a log of each time one was done. */
class CreatePmsSchedules extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS pms_schedules (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(100) NOT NULL,
            area VARCHAR(150) NULL,
            every_count INT NOT NULL DEFAULT 1,
            every_unit VARCHAR(6) NOT NULL DEFAULT 'month',
            next_due DATE NOT NULL,
            remind_days INT NOT NULL DEFAULT 7,
            assigned_to VARCHAR(120) NULL,
            created_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS pms_logs (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            schedule_id INT UNSIGNED NOT NULL,
            title VARCHAR(100) NOT NULL,
            area VARCHAR(150) NULL,
            due_on DATE NULL,
            done_on DATE NOT NULL,
            done_by VARCHAR(120) NULL,
            notes VARCHAR(255) NULL,
            created_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS pms_logs');
        $this->db->query('DROP TABLE IF EXISTS pms_schedules');
    }
}
