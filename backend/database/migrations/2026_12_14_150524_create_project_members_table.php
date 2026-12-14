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
        Schema::create('project_members', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_id');
            $table->foreignId('organization_id');
            $table->foreignId('user_id');

            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('joined_at')->nullable();

            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
            $table->index(['organization_id', 'user_id']);
        });

        DB::statement("
            ALTER TABLE project_members
            ADD CONSTRAINT project_members_project_organization_foreign
            FOREIGN KEY (project_id, organization_id)
            REFERENCES projects (id, organization_id)
            ON DELETE CASCADE
        ");

        DB::statement("
            ALTER TABLE project_members
            ADD CONSTRAINT project_members_organization_user_foreign
            FOREIGN KEY (organization_id, user_id)
            REFERENCES organization_members (organization_id, user_id)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_members');
    }
};
