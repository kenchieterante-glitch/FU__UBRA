<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Columns that only took a fixed list now take any text, so statuses added in Settings can be saved. */
class StatusColumnsAcceptAddedStatuses extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE personnel MODIFY status VARCHAR(30) NULL DEFAULT 'Active'");
        $this->db->query("ALTER TABLE vehicles MODIFY availability VARCHAR(30) NOT NULL DEFAULT 'Available'");
        $this->db->query("ALTER TABLE vehicles MODIFY inspection_status VARCHAR(30) NOT NULL DEFAULT 'Due Soon'");
        $this->db->query("ALTER TABLE fire_extinguishers MODIFY status VARCHAR(30) NOT NULL DEFAULT 'New'");
    }

    public function down()
    {
        // Left as text on purpose: going back to a fixed list would blank any added status.
    }
}
