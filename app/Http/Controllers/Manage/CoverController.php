<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\JournalTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CoverController extends Controller
{
    public function edit(Journal $journal): View
    {
        return view('manage.cover', compact('journal'));
    }

    public function update(Request $request, Journal $journal): RedirectResponse
    {
        $request->validate(
            ['cover' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=300,min_height=400']],
            [
                'cover.image'      => 'Berkas harus berupa gambar.',
                'cover.mimes'      => 'Sampul harus berformat JPG, PNG, atau WEBP.',
                'cover.max'        => 'Ukuran sampul maksimal 5 MB.',
                'cover.dimensions' => 'Ukuran sampul minimal 300 × 400 piksel.',
            ],
            ['cover' => 'sampul']
        );

        $file = $request->file('cover');
        $path = $file->storeAs(
            "journals/{$journal->id}/cover",
            str()->uuid().'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()),
            ['disk' => JournalTemplate::DISK],
        );

        $oldPath = $journal->cover_image;
        $journal->update(['cover_image' => $path]);
        $this->deleteStored($oldPath);

        return redirect()
            ->route('journal.manage.cover.edit', $journal)
            ->with('status', 'Sampul disimpan.');
    }

    public function destroy(Journal $journal): RedirectResponse
    {
        $oldPath = $journal->cover_image;
        $journal->update(['cover_image' => null]);
        $this->deleteStored($oldPath);

        return redirect()
            ->route('journal.manage.cover.edit', $journal)
            ->with('status', 'Sampul dihapus. Tampilan kembali ke sampul bawaan.');
    }

    private function deleteStored(?string $path): void
    {
        if ($path) {
            Storage::disk(JournalTemplate::DISK)->delete($path);
        }
    }
}
