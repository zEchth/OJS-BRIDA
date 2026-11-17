<?php

namespace App\Http\Controllers\Author;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Author\AgreeRequirementsRequest;
use App\Http\Requests\Author\StoreSubmissionRequest;
use App\Http\Requests\Author\UpdateMetadataRequest;
use App\Http\Requests\Author\UpdateSubmissionRequest;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Services\SubmissionNotReadyException;
use App\Services\SubmissionSubmitter;
use App\Support\Countries;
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
        $submission->update($request->validated());

        return redirect()
            ->route('wizard.requirements', $submission)
            ->with('status', 'Pilihan disimpan.');
    }

    /** Langkah 1: checklist persyaratan dan template yang cocok. */
    public function requirements(Submission $submission): View
    {
        Gate::authorize('update', $submission);

        $journal = $submission->journal;

        $agreedContents = collect($submission->requirements_snapshot ?? [])->pluck('content')->all();

        return view('author.wizard-requirements', [
            'submission'     => $submission,
            'journal'        => $journal,
            'requirements'   => $journal->submissionRequirements()->where('is_active', true)->get(),
            'agreedContents' => $agreedContents,
            'licenseAgreed'  => filled($journal->licenseName()) && $submission->license_url === $journal->license_url && $submission->copyright_holder === $journal->copyright_holder,
            'templates'      => $journal->templates()
                ->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('manuscript_type_id')->orWhere('manuscript_type_id', $submission->manuscript_type_id))
                ->get(),
        ]);
    }

    /**
     * Menyetujui persyaratan: menyalin butir yang dicentang ke snapshot, mencatat lisensi jurnal yang disetujui
     * (null bila jurnal belum menetapkan lisensi) dan pemegang hak ciptanya, lalu lanjut ke unggah berkas.
     */
    public function agreeRequirements(AgreeRequirementsRequest $request, Submission $submission): RedirectResponse
    {
        // Hanya butir yang benar-benar dicentang author (butir wajib sudah dipastikan oleh request)
        $snapshot = $submission->journal->submissionRequirements()
            ->where('is_active', true)
            ->whereIn('id', array_map('intval', (array) $request->input('agreed', [])))
            ->get()
            ->map(fn ($requirement) => ['content' => $requirement->content, 'is_required' => $requirement->is_required])
            ->values()
            ->all();

        $submission->update([
            'requirements_snapshot'  => $snapshot,
            'requirements_agreed_at' => now(),
            'license_url'            => $submission->journal->licenseName() ? $submission->journal->license_url : null,
            'copyright_holder'       => $submission->journal->copyright_holder,
        ]);

        return redirect()->route('wizard.upload', $submission);
    }

    /** Langkah 2: naskah utama (wajib) dan berkas pendukung. */
    public function upload(Submission $submission): View|RedirectResponse
    {
        Gate::authorize('update', $submission);

        if ($submission->requirements_agreed_at === null) {
            return redirect()->route('wizard.requirements', $submission);
        }

        $files = $submission->files;

        return view('author.wizard-upload', [
            'submission'    => $submission,
            'journal'       => $submission->journal,
            'manuscript'    => $files->firstWhere('file_type', SubmissionFile::TYPE_MANUSCRIPT),
            'supplementary' => $files->where('file_type', SubmissionFile::TYPE_SUPPLEMENTARY)->values(),
        ]);
    }

    /** Langkah 3: metadata naskah. */
    public function metadata(Submission $submission): View|RedirectResponse
    {
        Gate::authorize('update', $submission);

        if ($submission->requirements_agreed_at === null) {
            return redirect()->route('wizard.requirements', $submission);
        }

        if (! $submission->files()->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)->exists()) {
            return redirect()->route('wizard.upload', $submission)->withErrors(['file' => 'Unggah berkas naskah utama terlebih dahulu.']);
        }

        // Idempoten: pengirim menjadi penulis pertama dari profilnya saat daftar pertama kali dibuka
        $submission->ensureSubmitterContributor();

        return view('author.wizard-metadata', [
            'submission'   => $submission,
            'journal'      => $submission->journal,
            'keywords'     => implode(', ', $submission->keywords ?? []),
            'contributors' => $submission->contributors()->get(),
            'countries'    => Countries::all(),
        ]);
    }

    public function updateMetadata(UpdateMetadataRequest $request, Submission $submission): RedirectResponse
    {
        $data = $request->validated();

        $submission->update([
            'prefix'              => $data['prefix'] ?? null,
            'title'               => $data['title'],
            'subtitle'            => $data['subtitle'] ?? null,
            'abstract'            => $data['abstract'] ?? null,
            'comments_for_editor' => $data['comments_for_editor'] ?? null,
            'keywords'            => ($data['keywords'] ?? []) ?: null,
        ]);

        return redirect()->route('wizard.confirm', $submission)->with('status', 'Metadata disimpan.');
    }

    /** Langkah 4: ringkasan dan kesiapan kirim. */
    public function confirm(Submission $submission, SubmissionSubmitter $submitter): View
    {
        Gate::authorize('update', $submission);

        $submission->load(['journal', 'section', 'manuscriptType', 'files', 'contributors']);

        return view('author.wizard-confirm', [
            'submission' => $submission,
            'journal'    => $submission->journal,
            'blockers'   => $submitter->blockers($submission),
            'countries'  => Countries::all(),
        ]);
    }

    /** Finish Submission. Pengiriman ganda (klik dua kali) cukup diarahkan ke layar sukses tanpa mengubah apa pun. */
    public function submit(Request $request, Submission $submission, SubmissionSubmitter $submitter): RedirectResponse
    {
        if ($submission->author_id === $request->user()->id && ! $submission->isDraft()) {
            return redirect()->route('wizard.done', $submission);
        }

        Gate::authorize('update', $submission);

        try {
            $submitter->submit($submission, $request->user());
        } catch (SubmissionNotReadyException) {
            return redirect()->route('wizard.confirm', $submission)
                ->withErrors(['submit' => 'Naskah belum dapat dikirim. Lengkapi hal-hal yang tercantum di bawah.']);
        }

        return redirect()->route('wizard.done', $submission);
    }

    /** Langkah 5: layar sukses. */
    public function done(Submission $submission): View|RedirectResponse
    {
        Gate::authorize('view', $submission);

        if ($submission->isDraft()) {
            return redirect()->route('wizard.confirm', $submission);
        }

        return view('author.wizard-done', ['submission' => $submission, 'journal' => $submission->journal]);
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
