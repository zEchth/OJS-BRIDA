<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Http\Requests\Author\UploadManuscriptRequest;
use App\Http\Requests\Author\UploadSupplementaryRequest;
use App\Models\Submission;
use App\Models\SubmissionFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Berkas naskah. Selalu disajikan lewat controller dengan Policy; tidak ada URL publik. */
class SubmissionFileController extends Controller
{
    /** Menyimpan naskah utama; bila sudah ada, baris diperbarui dan objek lama dihapus. */
    public function storeManuscript(UploadManuscriptRequest $request, Submission $submission): RedirectResponse
    {
        $stored = SubmissionFile::storeUpload($submission, $request->file('file'));

        $manuscript = $submission->files()->where('file_type', SubmissionFile::TYPE_MANUSCRIPT)->first();

        if ($manuscript) {
            $oldPath = $manuscript->storage_path;
            $oldDisk = $manuscript->disk;

            $manuscript->update($stored + ['uploaded_by' => $request->user()->id, 'uploaded_at' => now()]);

            // Objek lama dihapus setelah baris diperbarui agar tidak ada baris yang menunjuk berkas hilang
            Storage::disk($oldDisk)->delete($oldPath);
        } else {
            $submission->files()->create($stored + [
                'uploaded_by'         => $request->user()->id,
                'file_stage'          => 'submission',
                'file_type'           => SubmissionFile::TYPE_MANUSCRIPT,
                'visible_to_reviewer' => true,
            ]);
        }

        return redirect()->route('wizard.upload', $submission)->with('status', 'Naskah utama disimpan.');
    }

    public function storeSupplementary(UploadSupplementaryRequest $request, Submission $submission): RedirectResponse
    {
        $submission->files()->create(SubmissionFile::storeUpload($submission, $request->file('file')) + [
            'uploaded_by'         => $request->user()->id,
            'file_stage'          => 'submission',
            'file_type'           => SubmissionFile::TYPE_SUPPLEMENTARY,
            'visible_to_reviewer' => false,
        ]);

        return redirect()->route('wizard.upload', $submission)->with('status', 'Berkas pendukung ditambahkan.');
    }

    /** Menghapus berkas pendukung milik draft. Naskah utama hanya bisa diganti, tidak dihapus. */
    public function destroy(Submission $submission, SubmissionFile $file): RedirectResponse
    {
        Gate::authorize('update', $submission);
        abort_unless($file->file_type === SubmissionFile::TYPE_SUPPLEMENTARY, 403);

        $file->delete();
        $file->deleteStoredFile();

        return redirect()->route('wizard.upload', $submission)->with('status', 'Berkas pendukung dihapus.');
    }

    public function download(Submission $submission, SubmissionFile $file): StreamedResponse
    {
        Gate::authorize('downloadFile', $submission);

        // Lampiran review tidak boleh lewat rute ini; yang diteruskan EIC memakai rute lampiran keputusan
        abort_unless(in_array($file->file_stage, [SubmissionFile::STAGE_SUBMISSION, SubmissionFile::STAGE_REVISION], true), 404);
        abort_unless(Storage::disk($file->disk)->exists($file->storage_path), 404);

        return Storage::disk($file->disk)->download($file->storage_path, $file->file_name);
    }
}
