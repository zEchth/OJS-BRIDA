<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Http\Requests\Author\ContributorRequest;
use App\Models\Submission;
use App\Models\SubmissionAuthor;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Daftar penulis naskah. Co-author hanya tercatat: tanpa email undangan dan tanpa akses ke naskah.
 * Pengirim adalah baris dengan user_id = author_id; baris itu tidak pernah dihapus.
 */
class ContributorController extends Controller
{
    public function store(ContributorRequest $request, Submission $submission): RedirectResponse
    {
        $data = $request->validated();

        $submission->contributors()->create($data + [
            'user_id'          => $this->linkedUserId($submission, $data['email']),
            'contributor_role' => 'author',
            'author_order'     => (int) $submission->contributors()->max('author_order') + 1,
            'is_corresponding' => false,
        ]);

        return $this->back($submission, 'Penulis ditambahkan.');
    }

    public function update(ContributorRequest $request, Submission $submission, SubmissionAuthor $contributor): RedirectResponse
    {
        $data = $request->validated();

        // Baris pengirim tetap tertaut ke akun pengirim; baris lain ditautkan ulang menurut email
        if ($contributor->user_id !== $submission->author_id) {
            $data['user_id'] = $this->linkedUserId($submission, $data['email']);
        }

        $contributor->update($data);

        return $this->back($submission, 'Data penulis disimpan.');
    }

    public function destroy(Submission $submission, SubmissionAuthor $contributor): RedirectResponse
    {
        Gate::authorize('update', $submission);

        if ($contributor->user_id === $submission->author_id) {
            return $this->back($submission)->withErrors(['contributors' => 'Penulis pengirim tidak dapat dihapus.']);
        }

        if ($contributor->is_corresponding) {
            return $this->back($submission)->withErrors(['contributors' => 'Pindahkan tanda penulis korespondensi ke penulis lain sebelum menghapus penulis ini.']);
        }

        $contributor->delete();
        $submission->renumberContributors();

        return $this->back($submission, 'Penulis dihapus.');
    }

    /** Menaikkan atau menurunkan urutan; nomor disusun ulang 1..n agar tidak pernah kembar. */
    public function move(Request $request, Submission $submission, SubmissionAuthor $contributor): RedirectResponse
    {
        Gate::authorize('update', $submission);

        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        $ids   = $submission->contributors()->pluck('id')->all();
        $index = array_search($contributor->id, $ids, true);
        $swap  = $direction === 'up' ? $index - 1 : $index + 1;

        if ($swap < 0 || $swap >= count($ids)) {
            return $this->back($submission);
        }

        [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];

        foreach ($ids as $position => $id) {
            SubmissionAuthor::whereKey($id)->update(['author_order' => $position + 1]);
        }

        return $this->back($submission);
    }

    /** Memindahkan tanda korespondensi: tepat satu penulis korespondensi per naskah. */
    public function markCorresponding(Submission $submission, SubmissionAuthor $contributor): RedirectResponse
    {
        Gate::authorize('update', $submission);

        DB::transaction(function () use ($submission, $contributor) {
            $submission->contributors()->update(['is_corresponding' => false]);
            $contributor->update(['is_corresponding' => true]);
        });

        return $this->back($submission, 'Penulis korespondensi diperbarui.');
    }

    /**
     * Akun yang emailnya cocok, atau null. Akun pengirim tidak pernah ditautkan ke co-author
     * supaya baris pengirim tetap unik.
     */
    private function linkedUserId(Submission $submission, string $email): ?int
    {
        $userId = User::where('email', $email)->value('id');

        return $userId === $submission->author_id ? null : $userId;
    }

    private function back(Submission $submission, ?string $status = null): RedirectResponse
    {
        $redirect = redirect()->to(route('wizard.metadata', $submission).'#penulis');

        return $status ? $redirect->with('status', $status) : $redirect;
    }
}
