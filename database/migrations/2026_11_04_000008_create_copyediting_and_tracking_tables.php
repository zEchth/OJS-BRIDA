<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('copyediting', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->unique()->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('copyeditor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('assigned'); // assigned | in_progress | completed
            $table->timestamp('due_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('deadline_extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->string('stage', 30);
            $table->foreignId('review_id')->nullable()->constrained('reviews')->nullOnDelete();
            $table->foreignId('revision_id')->nullable()->constrained('submission_revisions')->nullOnDelete();
            $table->foreignId('copyediting_id')->nullable()->constrained('copyediting')->nullOnDelete();
            $table->timestamp('old_due_at');
            $table->timestamp('new_due_at');
            $table->text('reason')->nullable();
            $table->foreignId('extended_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('stage', 30);
            $table->string('reminder_type', 20); // before_due | overdue | manual
            $table->string('channel', 20)->default('email'); // email | in_app
            $table->timestamp('due_at');
            $table->timestamp('sent_at')->useCurrent();

            $table->index(['submission_id', 'user_id', 'stage', 'due_at']);
        });

        // Notifikasi in-app milik aplikasi. Sengaja bukan `notifications` agar tidak bentrok
        // dengan tabel notifikasi bawaan Laravel (trait Notifiable).
        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('submission_id')->nullable()->constrained('submissions')->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('title', 255);
            $table->text('message')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['user_id', 'is_read', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('reminder_logs');
        Schema::dropIfExists('deadline_extensions');
        Schema::dropIfExists('copyediting');
    }
};
