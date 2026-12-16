
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('task_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('original_name');
            $table->text('storage_path');
            $table->string('disk', 50)->default('local');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('size');

            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();
        });

        DB::statement("
            ALTER TABLE attachments
            ADD CONSTRAINT attachments_size_check
            CHECK (size > 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
