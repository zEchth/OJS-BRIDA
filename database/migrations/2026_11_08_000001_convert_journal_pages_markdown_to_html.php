<?php

use App\Support\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Konten halaman jurnal berpindah dari Markdown ke HTML (editor teks kaya). */
    public function up(): void
    {
        DB::table('journal_pages')->whereNotNull('content')->orderBy('id')->each(function ($page) {
            $html = Str::markdown((string) $page->content, [
                'html_input'         => 'strip',
                'allow_unsafe_links' => false,
            ]);

            DB::table('journal_pages')->where('id', $page->id)->update(['content' => RichText::sanitize($html)]);
        });
    }

    public function down(): void
    {
        // Konversi satu arah: HTML tidak dikembalikan ke Markdown.
    }
};
