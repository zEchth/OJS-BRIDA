<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['journal_id', 'name']);
            // Target FK komposit dari submissions: menjamin naskah dan seksinya berada di jurnal yang sama
            $table->unique(['id', 'journal_id']);
        });

        Schema::create('manuscript_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['journal_id', 'name']);
            // Target FK komposit dari submissions: menjamin naskah dan jenis naskahnya berada di jurnal yang sama
            $table->unique(['id', 'journal_id']);
        });

        Schema::create('section_editors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['section_id', 'user_id']);
        });

        Schema::create('journal_stage_deadlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            // screening | editor_assignment | reviewer_response | review | editor_evaluation
            // | eic_decision | revision | revision_check | copyediting | production
            $table->string('stage', 30);
            $table->unsignedInteger('duration_days');
            $table->unsignedInteger('reminder_days_before')->default(3);
            $table->unsignedInteger('overdue_reminder_every_days')->default(2);
            $table->unsignedInteger('max_extension_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['journal_id', 'stage']);
        });

        // Halaman statis jurnal: Author Guidelines, Focus & Scope, Editorial Board, dst.
        Schema::create('journal_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->string('slug', 100);
            $table->string('title', 150);
            $table->longText('content')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['journal_id', 'slug']);
        });

        // Template manuskrip yang bisa diunduh author
        Schema::create('journal_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->foreignId('manuscript_type_id')->nullable()->constrained('manuscript_types')->nullOnDelete();
            $table->string('label', 150);
            $table->string('language', 10)->nullable();
            $table->string('file_name', 255);
            $table->string('disk', 20)->default('s3');
            $table->string('storage_path', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Checklist "Persyaratan Pengiriman" pada wizard Kirim Naskah
        Schema::create('journal_submission_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->text('content');
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_submission_requirements');
        Schema::dropIfExists('journal_templates');
        Schema::dropIfExists('journal_pages');
        Schema::dropIfExists('journal_stage_deadlines');
        Schema::dropIfExists('section_editors');
        Schema::dropIfExists('manuscript_types');
        Schema::dropIfExists('sections');
    }
};
