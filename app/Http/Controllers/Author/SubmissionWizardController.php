<?php

namespace App\Http\Controllers\Author;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Author\StoreSubmissionRequest;
use App\Http\Requests\Author\UpdateSubmissionRequest;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Wizard Kirim Naskah (URL global Author). Langkah 0: pilih jurnal, seksi, dan jenis naskah. */
class SubmissionWizardController extends Controller
{
    public function create(Request $request): View
    {
        $journals = Journal::openToAuthor($request->user())
            ->with([
                'sections'        => fn ($query) => $query->where('is_active', true),
                'manuscriptTypes' => fn ($query) => $query->where('is_active', true),
            ])
            ->orderBy('name')
            ->get();

        return view('author.wizard-start', [
            'submission'     => null,
            'journals'       => $journals,
            'journalOptions' => $this->journalOptions($journals),
        ]);
    }

    public function store(StoreSubmissionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Kolom title NOT NULL: draft baru berjudul kosong sampai langkah Metadata disimpan
        $submission = Submission::create([
            'journal_id'         => $data['journal_id'],
            'section_id'         => $data['section_id'],
            'manuscript_type_id' => $data['manuscript_type_id'],
            'author_id'          => $request->user()->id,
            'title'              => '',
            'status'             => SubmissionStatus::Draft,
        ]);

        return redirect()
            ->route('wizard.requirements', $submission)
            ->with('status', 'Draft dibuat. Lanjutkan ke langkah Persyaratan.');
    }

    public function edit(Submission $submission): View
    {
        Gate::authorize('update', $submission);

        $journal = $submission->journal()->with([
            'sections'        => fn ($query) => $query->where('is_active', true),
            'manuscriptTypes' => fn ($query) => $query->where('is_active', true),
        ])->first();

        return view('author.wizard-start', [
            'submission'     => $submission,
            'journals'       => collect([$journal]),
            'journalOptions' => $this->journalOptions(collect([$journal])),
        ]);
    }

    public function update(UpdateSubmissionRequest $request, Submission $submission): RedirectResponse
    {
        Gate::authorize('update', $submission);

        $submission->update($request->validated());

        return redirect()
            ->route('wizard.requirements', $submission)
            ->with('status', 'Pilihan disimpan.');
    }

    /** Sementara: tampilan kerangka sampai tiket Langkah 1 (Persyaratan) dibangun. */
    public function requirements(Submission $submission): View
    {
        Gate::authorize('update', $submission);

        return view('author.wizard-pending', ['submission' => $submission, 'current' => 1]);
    }

    /**
     * @param  Collection<int, Journal>  $journals
     * @return list<array{id: int, name: string, sections: list<array{id: int, name: string}>, types: list<array{id: int, name: string}>}>
     */
    private function journalOptions($journals): array
    {
        return $journals->map(fn (Journal $journal) => [
            'id'       => $journal->id,
            'name'     => $journal->name,
            'sections' => $journal->sections->map(fn ($section) => ['id' => $section->id, 'name' => $section->name])->values()->all(),
            'types'    => $journal->manuscriptTypes->map(fn ($type) => ['id' => $type->id, 'name' => $type->name])->values()->all(),
        ])->values()->all();
    }
}
