<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('file_type', 50); // pdf | html | xml | epub
            $table->string('label', 50)->nullable();
            $table->string('file_name', 255);
            $table->string('disk', 20)->default('s3');
            $table->string('storage_path', 255);
            $table->unsignedBigInteger('file_size')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('article_metadata', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->unique()->constrained('submissions')->cascadeOnDelete();
            $table->text('keywords')->nullable();
            $table->longText('references_text')->nullable();
            $table->string('doi', 100)->nullable()->unique();
            $table->string('language', 50)->nullable();
            $table->string('license_url', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->restrictOnDelete();
            $table->string('volume', 50);
            $table->string('number', 50);
            $table->unsignedSmallInteger('year');
            $table->string('title', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('status', 50)->default('draft'); // draft | scheduled | published | archived
            $table->timestamp('published_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['journal_id', 'volume', 'number', 'year']);
        });

        Schema::create('issue_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained('issues')->cascadeOnDelete();
            $table->foreignId('submission_id')->unique()->constrained('submissions')->restrictOnDelete();
            $table->unsignedInteger('sequence')->default(1);
            $table->string('page_start', 20)->nullable();
            $table->string('page_end', 20)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['issue_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_articles');
        Schema::dropIfExists('issues');
        Schema::dropIfExists('article_metadata');
        Schema::dropIfExists('production_files');
    }
};
