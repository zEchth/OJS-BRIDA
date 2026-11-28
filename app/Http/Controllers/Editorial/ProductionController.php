<?php

namespace App\Http\Controllers\Editorial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Editorial\UploadGalleyRequest;
use App\Models\Journal;
use App\Models\ProductionFile;
use App\Models\Submission;
use App\Services\CrossrefDepositor;
use App\Services\CrossrefXml;
use App\Services\DoiGenerationException;
use App\Services\DoiGenerator;
use App\Services\ProductionBlockedException;
use App\Services\ProductionManager;
use App\Services\ProductionProofManager;
use App\Support\ArticleOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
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

    /** Mengirim galley ke author untuk diperiksa (sekali). */
    public function sendProof(Request $request, Journal $journal, Submission $submission, ProductionProofManager $proofs): RedirectResponse
    {
        Gate::authorize('sendProof', $submission);

        $data = $request->validate(
            ['sent_notes' => ['nullable', 'string', 'max:5000']],
            ['sent_notes.max' => 'Catatan maksimal 5000 karakter.'],
            ['sent_notes' => 'catatan']
        );

        try {
            $proofs->send($submission, $request->user(), $data['sent_notes'] ?? null);
        } catch (ProductionBlockedException $e) {
            return $this->back($request, $journal, $submission)->withErrors([$e->field ?? 'production' => $e->getMessage()]);
        }

        return $this->back($request, $journal, $submission)->with('status', 'Galley dikirim ke author untuk diperiksa.');
    }

    public function downloadGalley(Journal $journal, Submission $submission, ProductionFile $productionFile): StreamedResponse
    {
        Gate::authorize('viewProduction', $submission);

        abort_unless(Storage::disk($productionFile->disk)->exists($productionFile->storage_path), 404);

        return Storage::disk($productionFile->disk)->download($productionFile->storage_path, $productionFile->file_name);
    }

    /** Membuat DOI otomatis untuk artikel ini bila jurnal punya prefix dan DOI belum terisi. */
    public function generateDoi(Request $request, Journal $journal, Submission $submission, DoiGenerator $dois): RedirectResponse
    {
        Gate::authorize('editProduction', $submission);

        if (blank($journal->doi_prefix)) {
            return $this->back($request, $journal, $submission)->withErrors(['production' => 'Prefix DOI jurnal belum diisi. Isi di Crossref & DOI.']);
        }

        if (filled($submission->metadata?->doi)) {
            return $this->back($request, $journal, $submission)->withErrors(['production' => 'Artikel ini sudah punya DOI.']);
        }

        try {
            $dois->ensure($submission);
        } catch (DoiGenerationException $e) {
            return $this->back($request, $journal, $submission)->withErrors(['production' => $e->getMessage()]);
        }

        return $this->back($request, $journal, $submission)->with('status', 'DOI dibuat.');
    }

    /** Menampilkan atau mengunduh XML deposit Crossref artikel ini; tidak mengirim apa pun ke Crossref. */
    public function crossrefXml(Request $request, Journal $journal, Submission $submission, CrossrefXml $xml): View|Response|RedirectResponse
    {
        Gate::authorize('previewCrossrefXml', $submission);

        $submission->loadMissing('metadata');
        $issue = $submission->issueArticle?->issue;

        if ($issue === null || blank($submission->metadata?->doi)) {
            return $this->back($request, $journal, $submission)->withErrors(['production' => 'XML Crossref hanya bisa dilihat untuk artikel yang sudah masuk edisi dan punya DOI.']);
        }

        $content = $xml->build($submission, $submission->metadata, $issue, $journal);

        if ($request->boolean('unduh')) {
            return response($content, 200, [
                'Content-Type'        => 'application/xml; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="crossref-'.$submission->display_id.'.xml"',
            ]);
        }

        return view('editorial.crossref-xml', ['journal' => $journal, 'submission' => $submission, 'xml' => $content]);
    }

    /** Mendaftarkan atau mengirim ulang DOI artikel terbit ke Crossref (EIC). */
    public function registerDoi(Request $request, Journal $journal, Submission $submission, CrossrefDepositor $crossref): RedirectResponse
    {
        Gate::authorize('registerDoi', $submission);

        $data = $request->validate(['doi' => $this->doiRules($journal, $submission)], $this->doiMessages($journal), ['doi' => 'DOI']);

        try {
            $crossref->register($submission, $request->user(), $data['doi'] ?? null);
        } catch (ProductionBlockedException|DoiGenerationException $e) {
            return $this->back($request, $journal, $submission)->withInput()->withErrors(['production' => $e->getMessage()]);
        }

        return $this->back($request, $journal, $submission)->with('status', 'Pendaftaran DOI masuk antrean. Statusnya diperbarui setelah Crossref memproses.');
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
                'doi'             => $this->doiRules($journal, $submission),
            ],
            [
                'keywords.max'   => 'Kata kunci maksimal 1000 karakter.',
                'language.in'    => 'Pilih bahasa dari daftar.',
                'license_url.in' => 'Pilih lisensi dari daftar.',
                ...$this->doiMessages($journal),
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

    /**
     * DOI isian manual. Bila jurnal punya prefix, DOI wajib memakai prefix itu karena Crossref menolak prefix lain.
     *
     * @return list<mixed>
     */
    private function doiRules(Journal $journal, Submission $submission): array
    {
        return [
            'nullable', 'string', 'max:100', 'regex:/^10\.\d{4,9}\/\S+$/',
            ...(filled($journal->doi_prefix) ? ["starts_with:{$journal->doi_prefix}/"] : []),
            Rule::unique('article_metadata', 'doi')->ignore($submission->metadata?->id),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function doiMessages(Journal $journal): array
    {
        return [
            'doi.regex'       => 'DOI harus berformat 10.xxxx/sufiks, misalnya 10.12345/jti.2026.0001.',
            'doi.starts_with' => "DOI harus diawali prefix jurnal ini: {$journal->doi_prefix}/.",
            'doi.unique'      => 'DOI ini sudah dipakai artikel lain.',
            'doi.max'         => 'DOI maksimal 100 karakter.',
        ];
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
