<?php

namespace App\Http\Controllers\Editorial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Editorial\IssueCoverRequest;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\JournalTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Sampul per edisi, dikelola EIC dari halaman susunan edisi. */
class IssueCoverController extends Controller
{
    public function update(IssueCoverRequest $request, Journal $journal, Issue $issue): RedirectResponse
    {
        $file = $request->file('cover');
        $path = $file->storeAs(
            "journals/{$journal->id}/issues/{$issue->id}/cover",
            str()->uuid().'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()),
            ['disk' => JournalTemplate::DISK],
        );

        $oldPath = $issue->cover_image;
        $issue->update(['cover_image' => $path]);
        $this->deleteStored($oldPath);

        return $this->backToShow($journal, $issue)->with('status', 'Sampul edisi disimpan.');
    }

    public function destroy(Journal $journal, Issue $issue): RedirectResponse
    {
        Gate::authorize('manageCover', $issue);

        $oldPath = $issue->cover_image;
        $issue->update(['cover_image' => null]);
        $this->deleteStored($oldPath);

        return $this->backToShow($journal, $issue)->with('status', 'Sampul edisi dihapus. Sampul jurnal dipakai kembali.');
    }

    private function backToShow(Journal $journal, Issue $issue): RedirectResponse
    {
        return redirect()->route('journal.editorial.issues.show', [$journal, $issue]);
    }

    private function deleteStored(?string $path): void
    {
        if ($path) {
            Storage::disk(JournalTemplate::DISK)->delete($path);
        }
    }
}
