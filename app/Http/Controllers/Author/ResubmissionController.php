<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Http\Requests\Author\FixManuscriptRequest;
use App\Http\Requests\Author\FixSupplementaryRequest;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Services\SubmissionFixBlockedException;
use App\Services\SubmissionFixer;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Perbaikan berkas dan pengiriman ulang naskah yang dikembalikan EIC pada screening. */
class ResubmissionController extends Controller
{
    public function storeManuscript(FixManuscriptRequest $request, Submission $submission, SubmissionFixer $fixer): RedirectResponse
    {
        return $this->run($submission, fn () => $fixer->replaceManuscript($submission, $request->user(), $request->file('file')), 'Naskah utama diganti.');
    }

    public function storeSupplementary(FixSupplementaryRequest $request, Submission $submission, SubmissionFixer $fixer): RedirectResponse
    {
        return $this->run($submission, fn () => $fixer->addSupplementary($submission, $request->user(), $request->file('file')), 'Berkas pendukung ditambahkan.');
    }

    public function destroyFile(Request $request, Submission $submission, SubmissionFile $file, SubmissionFixer $fixer): RedirectResponse
    {
        Gate::authorize('fixFiles', $submission);

        return $this->run($submission, fn () => $fixer->removeSupplementary($submission, $request->user(), $file), 'Berkas pendukung dihapus.');
    }

    public function submit(Request $request, Submission $submission, SubmissionFixer $fixer): RedirectResponse
    {
        Gate::authorize('fixFiles', $submission);

        return $this->run($submission, fn () => $fixer->resubmit($submission, $request->user()), 'Naskah dikirim ulang dan menunggu screening.');
    }

    private function run(Submission $submission, Closure $action, string $status): RedirectResponse
    {
        $back = redirect()->route('submissions.show', $submission);

        try {
            $action();
        } catch (SubmissionFixBlockedException $e) {
            return $back->withInput()->withErrors([$e->field ?? 'fix' => $e->getMessage()]);
        }

        return $back->with('status', $status);
    }
}
