<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\ProductionFile;
use App\Models\ProductionProof;
use App\Models\Submission;
use App\Services\ProductionBlockedException;
use App\Services\ProductionProofManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Author memeriksa galley final: unduh, lalu setuju atau minta perbaikan (sekali). */
class ProofController extends Controller
{
    public function respond(Request $request, Submission $submission, ProductionProofManager $proofs): RedirectResponse
    {
        Gate::authorize('answerProof', $submission);

        $data = $request->validate(
            [
                'proof_response'       => ['required', Rule::in(ProductionProof::RESPONSES)],
                'proof_response_notes' => ['nullable', 'string', 'max:5000', 'required_if:proof_response,'.ProductionProof::RESPONSE_CHANGES_REQUESTED],
            ],
            [
                'proof_response.required'          => 'Pilih setuju atau minta perbaikan.',
                'proof_response.in'                => 'Pilih setuju atau minta perbaikan.',
                'proof_response_notes.required_if' => 'Jelaskan perbaikan yang Anda minta.',
                'proof_response_notes.max'         => 'Catatan maksimal 5000 karakter.',
            ],
            ['proof_response' => 'jawaban', 'proof_response_notes' => 'catatan']
        );

        try {
            $proofs->respond($submission, $request->user(), $data['proof_response'], $data['proof_response_notes'] ?? null);
        } catch (ProductionBlockedException $e) {
            return redirect()->route('submissions.show', $submission)->withInput()->withErrors([$e->field ?? 'proof' => $e->getMessage()]);
        }

        return redirect()->route('submissions.show', $submission)->with('status', $data['proof_response'] === ProductionProof::RESPONSE_APPROVED
            ? 'Galley disetujui.'
            : 'Permintaan perbaikan dikirim ke Section Editor.');
    }

    /** Galley yang dikirim untuk diperiksa; hanya milik naskah ini (scoped binding). */
    public function download(Submission $submission, ProductionFile $productionFile): StreamedResponse
    {
        Gate::authorize('viewProof', $submission);

        abort_unless(Storage::disk($productionFile->disk)->exists($productionFile->storage_path), 404);

        return Storage::disk($productionFile->disk)->download($productionFile->storage_path, $productionFile->file_name);
    }
}
