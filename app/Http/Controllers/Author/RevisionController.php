<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Http\Requests\Author\UploadRevisionFileRequest;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Services\RevisionBlockedException;
use App\Services\RevisionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Revisi naskah oleh author: unggah berkas draft, hapus berkas pendukung, dan kirim revisi. */
class RevisionController extends Controller
{
    public function storeFile(UploadRevisionFileRequest $request, Submission $submission, string $kind, RevisionManager $revisions): RedirectResponse
    {
        try {
            $revisions->addFile($submission, $request->user(), $request->file('file'), $kind);
        } catch (RevisionBlockedException $e) {
            return $this->back($submission)->withInput()->withErrors([$e->field ?? 'revision' => $e->getMessage()]);
        }

        return $this->back($submission)->with('status', match ($kind) {
            RevisionManager::KIND_MANUSCRIPT      => 'Naskah revisi disimpan.',
            RevisionManager::KIND_TRACKED_CHANGES => 'Naskah dengan tanda perubahan disimpan.',
            default                               => 'Berkas pendukung ditambahkan.',
        });
    }

    public function destroyFile(Request $request, Submission $submission, SubmissionFile $file, RevisionManager $revisions): RedirectResponse
    {
        Gate::authorize('revise', $submission);

        try {
            $revisions->removeFile($submission, $request->user(), $file);
        } catch (RevisionBlockedException $e) {
            return $this->back($submission)->withErrors([$e->field ?? 'revision' => $e->getMessage()]);
        }

        return $this->back($submission)->with('status', 'Berkas dihapus.');
    }

    public function submit(Request $request, Submission $submission, RevisionManager $revisions): RedirectResponse
    {
        Gate::authorize('revise', $submission);

        $data = $request->validate(
            ['author_response' => ['required', 'string', 'min:10', 'max:5000']],
            [
                'author_response.required' => 'Balasan untuk reviewer wajib diisi.',
                'author_response.min'      => 'Balasan untuk reviewer minimal 10 karakter.',
                'author_response.max'      => 'Balasan untuk reviewer maksimal 5000 karakter.',
            ],
            ['author_response' => 'balasan untuk reviewer']
        );

        try {
            $revisions->submit($submission, $request->user(), $data['author_response']);
        } catch (RevisionBlockedException $e) {
            return $this->back($submission)->withInput()->withErrors([$e->field ?? 'revision' => $e->getMessage()]);
        }

        return $this->back($submission)->with('status', 'Revisi dikirim. Section Editor akan memeriksanya.');
    }

    private function back(Submission $submission): RedirectResponse
    {
        return redirect()->route('submissions.show', $submission);
    }
}
