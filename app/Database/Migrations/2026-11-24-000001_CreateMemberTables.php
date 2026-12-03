<?php

namespace App\Database\Migrations;

use App\Libraries\MemberSchema;
use CodeIgniter\Database\Migration;

/**
 * Staff members + creator/editor history. The logic lives in MemberSchema
 * so production (no shell) can run it lazily from the admin filter.
 */
class CreateMemberTables extends Migration
{
    public function up()
    {
        MemberSchema::install();
    }

    public function down()
    {
        foreach (MemberSchema::PIVOTS as [$pivot]) {
            $this->forge->dropTable($pivot, true);
        }
    }
}
