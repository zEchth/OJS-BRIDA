<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('review_round_id')->nullable()->constrained('review_rounds')->nullOnDelete();
            $table->foreignId('revision_id')->nullable()->constrained('submission_revisions')->nullOnDelete();

            // submission | review | revision | copyedit
            $table->string('file_stage', 30)->default('submission');
            // manuscript | supplementary | figure | dataset | response_letter | review_attachment | copyedited
            $table->string('file_type', 50);
            $table->unsignedInteger('version_number')->default(1);
            $table->boolean('visible_to_reviewer')->default(false);

            $table->string('file_name', 255);
            $table->string('disk', 20)->default('s3');
            $table->string('storage_path', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['submission_id', 'file_stage']);
        });

        Schema::create('submission_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // NULL = aksi sistem
            $table->string('action', 50);
            $table->string('from_status', 50)->nullable();
            $table->string('to_status', 50)->nullable();
            $table->text('description')->nullable();
            // Data terstruktur, mis. {"from_editor_id": 3, "to_editor_id": 7}
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['submission_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_logs');
        Schema::dropIfExists('submission_files');
    }
};
