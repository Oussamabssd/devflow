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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unique(['id', 'organization_id'], 'projects_id_organization_id_unique');
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();

            $table->string('status', 20)->default('active');

            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();

            $table->foreignId('created_by')->constrained('users');

            $table->timestamps();
            $table->softDeletes();
        });
        DB::statement("
            ALTER TABLE projects
            ADD CONSTRAINT projects_status_check
            CHECK (status IN ('active', 'archived'))
        ");

        DB::statement("
            ALTER TABLE projects
            ADD CONSTRAINT projects_dates_check
            CHECK (
                due_date IS NULL
                OR start_date IS NULL
                OR due_date >= start_date
            )
        ");

        DB::statement("
            CREATE UNIQUE INDEX projects_org_slug_active_unique
            ON projects (organization_id, slug)
            WHERE deleted_at IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
