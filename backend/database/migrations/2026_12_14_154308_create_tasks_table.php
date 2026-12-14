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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('todo');
            $table->string('priority', 20)->default('medium');
            $table->integer('position')->default(0);
            $table->foreignId('created_by')->constrained('users');
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['id', 'project_id'], 'tasks_id_project_id_unique');

            $table->index(
                ['project_id', 'status', 'position'],
                'tasks_project_status_position_index'
            );

            $table->index(
                ['project_id', 'due_date'],
                'tasks_project_due_date_index'
            );
            
            $table->index('parent_id', 'tasks_parent_id_index');
        });

        DB::statement("
            ALTER TABLE tasks
            ADD CONSTRAINT tasks_parent_project_foreign
            FOREIGN KEY (parent_id, project_id)
            REFERENCES tasks (id, project_id)
            ON DELETE CASCADE
        ");
        DB::statement("
            ALTER TABLE tasks
            ADD CONSTRAINT tasks_status_check
            CHECK (status IN ('todo', 'in_progress', 'in_review', 'done', 'blocked'))
        ");
        DB::statement("
            ALTER TABLE tasks
            ADD CONSTRAINT tasks_priority_check
            CHECK (priority IN ('low', 'medium', 'high', 'urgent'))
        ");
        DB::statement("
            ALTER TABLE tasks
            ADD CONSTRAINT tasks_position_check
            CHECK (position >= 0)
        ");
        DB::statement("
            ALTER TABLE tasks
            ADD CONSTRAINT tasks_dates_check
            CHECK (
                due_date IS NULL
                OR start_date IS NULL
                OR due_date >= start_date
            )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
