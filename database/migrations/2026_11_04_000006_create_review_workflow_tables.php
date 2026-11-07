<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->unsignedInteger('round_number')->default(1);
            $table->string('status', 20)->default('open'); // open | closed
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['submission_id', 'round_number']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_round_id')->constrained('review_rounds')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('invited_by')->constrained('users')->restrictOnDelete();
            // invited | accepted | declined | completed | cancelled
            $table->string('status', 20)->default('invited');
            $table->timestamp('invited_at')->useCurrent();
            $table->timestamp('response_due_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->text('decline_reason')->nullable();
            $table->timestamp('deadline')->nullable();
            $table->string('recommendation', 50)->nullable(); // accept | minor_revision | major_revision | reject
            $table->text('comments_to_author')->nullable();
            $table->text('comments_to_editor')->nullable(); // RAHASIA, tidak boleh terlihat author
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            // Undangan ulang di ronde yang sama: aktifkan kembali baris lama (status -> invited), bukan baris baru
            $table->unique(['review_round_id', 'reviewer_id']);
            $table->index(['reviewer_id', 'status']);
        });

        Schema::create('editor_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('review_round_id')->constrained('review_rounds')->cascadeOnDelete();
            $table->foreignId('section_editor_id')->constrained('users')->restrictOnDelete();
            $table->string('recommendation', 30); // accept | minor_revision | major_revision | reject
            $table->text('comments_to_eic')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('editorial_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('review_round_id')->nullable()->constrained('review_rounds')->nullOnDelete();
            $table->foreignId('editor_id')->constrained('users')->restrictOnDelete();
            $table->string('decision_stage', 20); // screening | review
            // send_to_review | desk_reject | minor_revision | major_revision | accept | reject
            $table->string('decision', 50);
            $table->text('comments_to_author')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamp('decided_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('submission_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('editorial_decision_id')->unique()->constrained('editorial_decisions')->cascadeOnDelete();
            $table->unsignedInteger('revision_number')->default(1);
            // awaiting_author | submitted | checked
            $table->string('status', 20)->default('awaiting_author');
            $table->timestamp('due_date')->nullable();
            $table->text('author_response')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->boolean('needs_re_review')->nullable(); // NULL = belum diperiksa
            $table->text('check_notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['submission_id', 'revision_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_revisions');
        Schema::dropIfExists('editorial_decisions');
        Schema::dropIfExists('editor_recommendations');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('review_rounds');
    }
};
