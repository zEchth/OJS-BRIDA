<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat versi sebuah review: satu baris per kirim/edit. `reviews` menyimpan versi terbaru.
        Schema::create('review_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('reviews')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('recommendation', 50);
            $table->text('comments_to_author');
            $table->text('comments_to_editor')->nullable(); // RAHASIA, tidak boleh terlihat author
            $table->json('files')->nullable(); // snapshot lampiran: [{id, file_name, file_size}]
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['review_id', 'version_number']);
        });

        Schema::table('submission_files', function (Blueprint $table) {
            $table->foreignId('review_id')->nullable()->after('review_round_id')->constrained('reviews')->nullOnDelete();
            $table->boolean('visible_to_author')->default(false)->after('visible_to_reviewer');
        });
    }

    public function down(): void
    {
        Schema::table('submission_files', function (Blueprint $table) {
            $table->dropConstrainedForeignId('review_id');
            $table->dropColumn('visible_to_author');
        });

        Schema::dropIfExists('review_revisions');
    }
};
