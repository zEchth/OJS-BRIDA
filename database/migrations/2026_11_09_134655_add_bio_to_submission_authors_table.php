<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submission_authors', function (Blueprint $table) {
            $table->text('bio')->nullable()->after('orcid');
        });
    }

    public function down(): void
    {
        Schema::table('submission_authors', function (Blueprint $table) {
            $table->dropColumn('bio');
        });
    }
};
