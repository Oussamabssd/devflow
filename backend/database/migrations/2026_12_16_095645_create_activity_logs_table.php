<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organization_id');

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('project_id')->nullable();
            $table->foreignId('task_id')->nullable();

            $table->string('action', 100);

            $table->jsonb('properties')->default('{}');

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['organization_id', 'created_at'],
                'activity_logs_org_created_at_index'
            );

            $table->index(
                ['task_id', 'created_at'],
                'activity_logs_task_created_at_index'
            );
        });

        DB::statement("
            ALTER TABLE activity_logs
            ADD CONSTRAINT activity_logs_project_organization_foreign
            FOREIGN KEY (project_id, organization_id)
            REFERENCES projects (id, organization_id)
        ");

        DB::statement("
            ALTER TABLE activity_logs
            ADD CONSTRAINT activity_logs_task_project_foreign
            FOREIGN KEY (task_id, project_id)
            REFERENCES tasks (id, project_id)
        ");

        DB::statement("
            ALTER TABLE activity_logs
            ADD CONSTRAINT activity_logs_task_requires_project_check
            CHECK (task_id IS NULL OR project_id IS NOT NULL)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
