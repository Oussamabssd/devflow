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
        Schema::create('task_assignees', function (Blueprint $table) {
            $table->id();

            $table->foreignId('task_id');
            $table->foreignId('project_id');
            $table->foreignId('user_id');

            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                ['task_id', 'user_id'],
                'task_assignees_task_user_unique'
            );
            $table->index(
                ['project_id', 'user_id'],
                'task_assignees_project_user_index'
            );
        });

        DB::statement("
            ALTER TABLE task_assignees
            ADD CONSTRAINT task_assignees_task_project_foreign
            FOREIGN KEY (task_id, project_id)
            REFERENCES tasks (id, project_id)
            ON DELETE CASCADE
        ");

        DB::statement("
            ALTER TABLE task_assignees
            ADD CONSTRAINT task_assignees_project_user_foreign
            FOREIGN KEY (project_id, user_id)
            REFERENCES project_members (project_id, user_id)
            ON DELETE CASCADE
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_assignees');
    }
};
