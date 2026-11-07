<?php

namespace App\Http\Controllers\Editorial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Editorial\UploadGalleyRequest;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\Submission;
use App\Services\ProductionBlockedException;
use App\Services\ProductionManager;
use App\Support\ArticleOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Tab Produksi di detail naskah: galley PDF dan metadata artikel (SE yang bertugas dan EIC). */
class ProductionController extends Controller
{
    public function storeGalley(UploadGalleyRequest $request, Journal $journal, Submission $submission, ProductionManager $production): RedirectResponse
    {
        try {
            $production->addGalley(
                $submission,
                $request->user(),
                $request->file('file'),
                $request->input('label'),
                filled($request->input('replace_id')) ? (int) $request->input('replace_id') : null
            );
        } catch (ProductionBlockedException $e) {
            return $this->back($request, $journal, $submission)->withErrors([$e->field ?? 'production' => $e->getMessage()]);
        }

        return $this->back($request, $journal, $submission)->with('status', filled($request->input('replace_id')) ? 'Galley diganti.' : 'Galley ditambahkan.');
    }

    public function destroyGalley(Request $request, Journal $journal, Submission $submission, ProductionFile $productionFile, ProductionManager $production): RedirectResponse
    {
        Gate::authorize('editProduction', $submission);

        try {
            $production->removeGalley($submission, $request->user(), $productionFile);
        } catch (ProductionBlockedException $e) {
            return $this->back($request, $journal, $submission)->withErrors([$e->field ?? 'production' => $e->getMessage()]);
        }

        return $this->back($request, $journal, $submission)->with('status', 'Galley dihapus.');
    }

    public function downloadGalley(Journal $journal, Submission $submission, ProductionFile $productionFile): StreamedResponse
    {
        Gate::authorize('viewProduction', $submission);

        abort_unless(Storage::disk($productionFile->disk)->exists($productionFile->storage_path), 404);

        return Storage::disk($productionFile->disk)->download($productionFile->storage_path, $productionFile->file_name);
    }

    public function updateMetadata(Request $request, Journal $journal, Submission $submission, ProductionManager $production): RedirectResponse
    {
        Gate::authorize('editProduction', $submission);

        $data = $request->validate(
            [
                'keywords'        => ['nullable', 'string', 'max:1000'],
                'language'        => ['nullable', Rule::in(array_keys(ArticleOptions::languages()))],
                'license_url'     => ['nullable', Rule::in(array_keys(ArticleOptions::licenses()))],
                'references_text' => ['nullable', 'string', 'max:100000'],
                'doi'             => ['nullable', 'string', 'max:100', 'regex:/^10\.\d{4,9}\/\S+$/', Rule::unique('article_metadata', 'doi')->ignore($submission->metadata?->id)],
            ],
            [
                'keywords.max'   => 'Kata kunci maksimal 1000 karakter.',
                'language.in'    => 'Pilih bahasa dari daftar.',
                'license_url.in' => 'Pilih lisensi dari daftar.',
                'doi.regex'      => 'DOI harus berformat 10.xxxx/sufiks, misalnya 10.12345/jti.2026.0001.',
                'doi.unique'     => 'DOI ini sudah dipakai artikel lain.',
                'doi.max'        => 'DOI maksimal 100 karakter.',
            ],
            ['keywords' => 'kata kunci', 'language' => 'bahasa', 'license_url' => 'lisensi', 'references_text' => 'daftar pustaka', 'doi' => 'DOI']
        );

        try {
            $production->saveMetadata($submission, $request->user(), $data);
        } catch (ProductionBlockedException $e) {
            return $this->back($request, $journal, $submission)->withInput()->withErrors([$e->field ?? 'production' => $e->getMessage()]);
        }

        return $this->back($request, $journal, $submission)->with('status', 'Metadata artikel disimpan.');
    }

    /** Kembali ke tab Produksi pada halaman detail naskah: EIC di Semua Naskah, Section Editor di Naskah Saya. */
    private function back(Request $request, Journal $journal, Submission $submission): RedirectResponse
    {
        $url = $request->user()->can('viewAsEditor', $submission)
            ? route('journal.editorial.submissions.show', [$journal, $submission])
            : route('journal.editorial.assigned.show', [$journal, $submission]);

        return redirect($url.'#produksi');
    }
}
