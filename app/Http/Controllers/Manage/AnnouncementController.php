<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Journal;
use App\Models\JournalTemplate;
use App\Support\RichText;
use App\Support\Wita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Journal $journal): View
    {
        $announcements = $journal->announcements()->latestFirst()->get();

        return view('manage.announcements', compact('journal', 'announcements'));
    }

    public function create(Journal $journal): View
    {
        return view('manage.announcement-form', ['journal' => $journal, 'announcement' => new Announcement(['is_published' => false])]);
    }

    public function store(Request $request, Journal $journal): RedirectResponse
    {
        $data = $this->validated($request);

        $announcement              = new Announcement($data);
        $announcement->journal_id  = $journal->id;
        $announcement->cover_image = $this->storeCover($request, $journal);
        $announcement->save();

        return redirect()->route('journal.manage.announcements.index', $journal)->with('status', 'Pengumuman disimpan.');
    }

    public function edit(Journal $journal, Announcement $announcement): View
    {
        return view('manage.announcement-form', compact('journal', 'announcement'));
    }

    public function update(Request $request, Journal $journal, Announcement $announcement): RedirectResponse
    {
        $data = $this->validated($request);

        $oldCover = $announcement->cover_image;
        $cover    = $this->storeCover($request, $journal);

        if ($cover) {
            $data['cover_image'] = $cover;
        } elseif ($request->boolean('remove_cover')) {
            $data['cover_image'] = null;
        }

        $announcement->update($data);

        if ($oldCover && $oldCover !== $announcement->cover_image) {
            $this->deleteStored($oldCover);
        }

        return redirect()->route('journal.manage.announcements.index', $journal)->with('status', 'Pengumuman disimpan.');
    }

    public function destroy(Journal $journal, Announcement $announcement): RedirectResponse
    {
        $cover = $announcement->cover_image;
        $announcement->delete();
        $this->deleteStored($cover);

        return redirect()->route('journal.manage.announcements.index', $journal)->with('status', 'Pengumuman dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $request->merge([
            'is_published' => $request->input('status') === 'published',
            'is_pinned'    => $request->boolean('is_pinned'),
        ]);

        $data = $request->validate(
            [
                'title'        => ['required', 'string', 'max:200'],
                'content'      => ['nullable', 'string', 'max:200000'],
                'status'       => ['required', 'in:draft,published'],
                'published_at' => ['nullable', 'date', 'before:2037-12-31'],
                'expires_at'   => ['nullable', 'date', 'before:2037-12-31'],
                'is_pinned'    => ['boolean'],
                'cover'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            [
                'cover.image' => 'Berkas harus berupa gambar.',
                'cover.mimes' => 'Sampul harus berformat JPG, PNG, atau WEBP.',
                'cover.max'   => 'Ukuran sampul maksimal 5 MB.',
            ],
            ['title' => 'judul', 'content' => 'isi', 'published_at' => 'tanggal terbit', 'expires_at' => 'tanggal kedaluwarsa', 'cover' => 'sampul']
        );

        $publishedAt = $this->parseWita($data['published_at'] ?? null);
        $expiresAt   = $this->parseWita($data['expires_at'] ?? null);

        if ($request->boolean('is_published') && ! $publishedAt) {
            $publishedAt = now();
        }

        if ($expiresAt && $publishedAt && $expiresAt->lte($publishedAt)) {
            throw ValidationException::withMessages([
                'expires_at' => 'Tanggal kedaluwarsa harus setelah tanggal terbit.',
            ]);
        }

        return [
            'title'        => $data['title'],
            'content'      => RichText::sanitize($data['content'] ?? null),
            'is_published' => $request->boolean('is_published'),
            'published_at' => $publishedAt,
            'expires_at'   => $expiresAt,
            'is_pinned'    => $request->boolean('is_pinned'),
        ];
    }

    /** Isian datetime-local dibaca sebagai WITA lalu disimpan sebagai UTC. */
    private function parseWita(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value, Wita::TIMEZONE)->utc() : null;
    }

    private function storeCover(Request $request, Journal $journal): ?string
    {
        $file = $request->file('cover');

        if (! $file) {
            return null;
        }

        return $file->storeAs(
            "journals/{$journal->id}/announcements",
            str()->uuid().'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()),
            ['disk' => JournalTemplate::DISK],
        ) ?: null;
    }

    private function deleteStored(?string $path): void
    {
        if ($path) {
            Storage::disk(JournalTemplate::DISK)->delete($path);
        }
    }
}
