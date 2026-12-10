<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Notifications have two statuses only: Active (still needs action) and Inactive (dealt with). */
class NotificationStatusActiveInactive extends Migration
{
    public function up()
    {
        $this->db->query("UPDATE notifications SET status = CASE
            WHEN status IN ('Pending', 'Notified', '', 'Active') THEN 'Active'
            WHEN status = 'Draft' THEN 'Draft'
            ELSE 'Inactive' END");
    }

    public function down()
    {
        // The earlier words (Verified, Assigned, ...) are not kept, so there is nothing to restore.
    }
}
