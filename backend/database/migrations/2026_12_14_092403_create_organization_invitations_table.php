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
        Schema::create('organization_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('role', 20)->default('member');
            $table->foreignId('invited_by')->constrained('users');
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
        DB::statement("
            ALTER TABLE organization_invitations
            ADD CONSTRAINT organization_invitations_role_check
            CHECK (role IN ('admin', 'member'))
        ");
        DB::statement("
            ALTER TABLE organization_invitations
            ADD CONSTRAINT organization_invitations_accept_revoke_check
            CHECK (NOT (accepted_at IS NOT NULL AND revoked_at IS NOT NULL))
        ");
        DB::statement("
            CREATE UNIQUE INDEX organization_invitations_pending_email_unique
            ON organization_invitations (organization_id, email)
            WHERE accepted_at IS NULL AND revoked_at IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organization_invitations');
    }
};
