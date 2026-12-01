<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->restrictOnDelete();
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('manuscript_type_id');
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('section_editor_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('prefix', 50)->nullable();
            $table->string('title', 255);
            $table->string('subtitle', 255)->nullable();
            $table->text('abstract')->nullable();
            $table->text('comments_for_editor')->nullable();
            // Kata kunci sebagai array string (3 sampai 8 butir, wajib saat kirim)
            $table->json('keywords')->nullable();

            // draft | submitted | returned_for_fix | desk_rejected | in_review | awaiting_decision | rejected
            // | revision_required | revision_submitted | in_copyediting | in_production
            // | scheduled | published | withdrawn
            $table->string('status', 50)->default('draft');
            // Tahap kecil saat ini (nilai sama dengan journal_stage_deadlines.stage), NULL untuk draft / status akhir
            $table->string('current_stage', 30)->nullable();
            $table->timestamp('stage_entered_at')->nullable();
            $table->timestamp('due_at')->nullable();

            $table->timestamp('requirements_agreed_at')->nullable();
            // Salinan butir Persyaratan Pengiriman yang disetujui author: [{content, is_required}, ...]
            $table->json('requirements_snapshot')->nullable();
            $table->timestamp('section_editor_assigned_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['journal_id', 'status', 'due_at']);
            $table->index(['section_editor_id', 'status']);
            $table->index(['author_id', 'status']);

            // FK komposit: seksi dan jenis naskah wajib berasal dari jurnal yang sama dengan naskah
            $table->foreign(['section_id', 'journal_id'])
                ->references(['id', 'journal_id'])->on('sections')
                ->restrictOnDelete();
            $table->foreign(['manuscript_type_id', 'journal_id'])
                ->references(['id', 'journal_id'])->on('manuscript_types')
                ->restrictOnDelete();
        });

        Schema::create('submission_authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 150);
            $table->string('email', 255);
            $table->string('affiliation', 255)->nullable();
            $table->char('country', 2)->nullable();
            $table->string('orcid', 50)->nullable();
            $table->string('contributor_role', 30)->default('author'); // author | translator | contributor
            $table->unsignedInteger('author_order')->default(1);
            $table->boolean('is_corresponding')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_authors');
        Schema::dropIfExists('submissions');
    }
};
