<?php

namespace App\Http\Controllers\Editorial;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use App\Services\DeadlineExtender;
use App\Services\DeadlineExtensionBlockedException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Perpanjangan tenggat review, revisi, copyediting, dan production oleh EIC atau Section Editor naskah. */
class DeadlineExtensionController extends Controller
{
    public function store(Request $request, Journal $journal, Submission $submission, DeadlineExtender $extender): RedirectResponse
    {
        Gate::authorize('extendDeadline', $submission);

        $data = $request->validate(
            [
                'target'       => ['required', Rule::in(DeadlineExtender::TARGETS)],
                'review_id'    => ['nullable', 'integer'],
                'new_due_date' => ['required', 'date', 'after:today'],
                'reason'       => ['required', 'string', 'max:1000'],
            ],
            [
                'new_due_date.required' => 'Tanggal baru wajib diisi.',
                'new_due_date.date'     => 'Tanggal baru bukan tanggal yang valid.',
                'new_due_date.after'    => 'Tanggal baru harus setelah hari ini.',
                'reason.required'       => 'Alasan perpanjangan wajib diisi.',
                'reason.max'            => 'Alasan maksimal 1000 karakter.',
            ],
            ['reason' => 'Alasan']
        );

        try {
            $extender->extend(
                $submission,
                $request->user(),
                $data['target'],
                isset($data['review_id']) ? (int) $data['review_id'] : null,
                Carbon::parse($data['new_due_date'])->endOfDay()->setMicrosecond(0),
                $data['reason']
            );
        } catch (DeadlineExtensionBlockedException $e) {
            return redirect($this->detailRoute($request->user(), $journal, $submission))
                ->withInput()
                ->withErrors([$e->field ?? 'new_due_date' => $e->getMessage()]);
        }

        return redirect($this->detailRoute($request->user(), $journal, $submission))->with('status', 'Tenggat diperpanjang.');
    }

    /** Halaman detail naskah: EIC di Semua Naskah, Section Editor di Naskah Saya. */
    private function detailRoute(User $user, Journal $journal, Submission $submission): string
    {
        return $user->can('viewAsEditor', $submission)
            ? route('journal.editorial.submissions.show', [$journal, $submission])
            : route('journal.editorial.assigned.show', [$journal, $submission]);
    }
}
