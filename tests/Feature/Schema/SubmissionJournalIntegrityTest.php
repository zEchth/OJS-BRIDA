<?php

use App\Models\Journal;
use App\Models\ManuscriptType;
use App\Models\Section;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('menerima naskah yang seksi dan jenis naskahnya dari jurnal yang sama', function () {
    $journal = Journal::factory()->create();

    $id = insertSubmission([
        'journal_id'         => $journal->id,
        'section_id'         => Section::factory()->for($journal)->create()->id,
        'manuscript_type_id' => ManuscriptType::factory()->for($journal)->create()->id,
    ]);

    expect(DB::table('submissions')->where('id', $id)->exists())->toBeTrue();
});

it('menolak naskah yang seksinya milik jurnal lain', function () {
    $journal = Journal::factory()->create();

    insertSubmission([
        'journal_id'         => $journal->id,
        'section_id'         => Section::factory()->create()->id,
        'manuscript_type_id' => ManuscriptType::factory()->for($journal)->create()->id,
    ]);
})->throws(QueryException::class);

it('menolak naskah yang jenis naskahnya milik jurnal lain', function () {
    $journal = Journal::factory()->create();

    insertSubmission([
        'journal_id'         => $journal->id,
        'section_id'         => Section::factory()->for($journal)->create()->id,
        'manuscript_type_id' => ManuscriptType::factory()->create()->id,
    ]);
})->throws(QueryException::class);

it('menyimpan snapshot persyaratan pengiriman sebagai JSON', function () {
    $journal  = Journal::factory()->create();
    $snapshot = [['content' => 'Naskah orisinal.', 'is_required' => true]];

    $id = insertSubmission([
        'journal_id'            => $journal->id,
        'section_id'            => Section::factory()->for($journal)->create()->id,
        'manuscript_type_id'    => ManuscriptType::factory()->for($journal)->create()->id,
        'requirements_snapshot' => json_encode($snapshot),
    ]);

    expect(json_decode(DB::table('submissions')->where('id', $id)->value('requirements_snapshot'), true))
        ->toBe($snapshot);
});
