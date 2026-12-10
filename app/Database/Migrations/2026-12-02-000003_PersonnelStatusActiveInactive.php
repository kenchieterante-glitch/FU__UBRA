<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Personnel have two statuses only: Active and Inactive. People marked On Leave count as Active. */
class PersonnelStatusActiveInactive extends Migration
{
    public function up()
    {
        $this->db->query("UPDATE personnel SET status = 'Active' WHERE status = 'On Leave'");
    }

    public function down()
    {
        // Who was on leave is not kept, so there is nothing to restore.
    }
}
