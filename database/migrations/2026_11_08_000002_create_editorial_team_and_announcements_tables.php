<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editorial_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['journal_id', 'name']);
        });

        Schema::create('editorial_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->foreignId('editorial_role_id')->constrained('editorial_roles')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('affiliation', 200)->nullable();
            $table->string('orcid', 19)->nullable();
            $table->string('email', 150)->nullable();
            $table->boolean('show_email')->default(false);
            $table->string('photo_path', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['journal_id', 'editorial_role_id', 'sort_order']);
        });

        Schema::create('journal_announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('slug', 120);
            $table->longText('content')->nullable();
            $table->string('cover_image', 255)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();

            $table->unique(['journal_id', 'slug']);
            $table->index(['journal_id', 'is_published', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_announcements');
        Schema::dropIfExists('editorial_members');
        Schema::dropIfExists('editorial_roles');
    }
};
