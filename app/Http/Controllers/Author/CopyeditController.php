<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Copyediting;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Services\CopyeditAuthorResponder;
use App\Services\CopyeditingBlockedException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Author memeriksa hasil sunting: unduh berkas, lalu setuju atau minta perbaikan (sekali). */
class CopyeditController extends Controller
{
    public function respond(Request $request, Submission $submission, CopyeditAuthorResponder $responder): RedirectResponse
    {
        Gate::authorize('answerCopyedit', $submission);

        $data = $request->validate(
            [
                'author_response'       => ['required', Rule::in(Copyediting::RESPONSES)],
                'author_response_notes' => ['nullable', 'string', 'max:5000', 'required_if:author_response,'.Copyediting::RESPONSE_CHANGES_REQUESTED],
            ],
            [
                'author_response.required'          => 'Pilih setuju atau minta perbaikan.',
                'author_response.in'                => 'Pilih setuju atau minta perbaikan.',
                'author_response_notes.required_if' => 'Jelaskan perbaikan yang Anda minta.',
                'author_response_notes.max'         => 'Catatan maksimal 5000 karakter.',
            ],
            ['author_response' => 'jawaban', 'author_response_notes' => 'catatan']
        );

        try {
            $responder->respond($submission, $request->user(), $data['author_response'], $data['author_response_notes'] ?? null);
        } catch (CopyeditingBlockedException $e) {
            return redirect()->route('submissions.show', $submission)->withInput()->withErrors([$e->field ?? 'copyedit' => $e->getMessage()]);
        }

        return redirect()->route('submissions.show', $submission)->with('status', $data['author_response'] === Copyediting::RESPONSE_APPROVED
            ? 'Hasil sunting disetujui.'
            : 'Permintaan perbaikan dikirim ke Copy Editor.');
    }

    /** Hasil sunting yang sudah dikirim ke author; berkas lain tidak pernah disajikan lewat rute ini. */
    public function download(Submission $submission, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('viewCopyedit', $submission);

        abort_unless($file->file_stage === SubmissionFile::STAGE_COPYEDIT && $file->visible_to_author, 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }
}
