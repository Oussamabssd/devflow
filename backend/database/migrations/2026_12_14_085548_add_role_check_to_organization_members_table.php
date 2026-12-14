<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE organization_members
            ADD CONSTRAINT organization_members_role_check
            CHECK (role IN ('owner', 'admin', 'member'))
        ");
    }

    /**         
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE organization_members
            DROP CONSTRAINT organization_members_role_check
        ");
    }
};
