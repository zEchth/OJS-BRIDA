{{-- reviewer/invitations.blade.php -- Undangan review yang menunggu jawaban. Tanpa data author (double-blind). --}}
<x-layouts.app title="Undangan" heading="Undangan">
    @if ($errors->has('invitation'))
        <x-alert type="error" class="mb-6">{{ $errors->first('invitation') }}</x-alert>
    @endif

    @if ($invitations->isEmpty())
        <x-panel>
            <div class="p-5">
                <x-empty-state title="Tidak ada undangan yang menunggu" icon="inbox">Undangan menelaah naskah dari Section Editor akan muncul di sini.</x-empty-state>
            </div>
        </x-panel>
    @else
        <div class="space-y-6">
            @foreach ($invitations as $review)
                @php $submission = $review->round->submission; @endphp
                <x-panel>
                    <div class="space-y-3 p-5">
                        <div class="flex flex-wrap items-center gap-3">
                            <x-submission-id :id="$submission->id" />
                            <x-badge tone="neutral">{{ $submission->section?->name }}</x-badge>
                            <span class="ml-auto flex items-center gap-2 text-sm text-muted">Jawab sebelum <x-due-badge :at="$review->response_due_at" /></span>
                        </div>
                        <h2 class="text-lg font-bold tracking-tight text-ink">{{ $submission->display_title }}</h2>
                        <p class="whitespace-pre-line text-sm text-ink/80">{{ $submission->abstract ?: 'Abstrak belum tersedia.' }}</p>
                    </div>

                    <div class="grid divide-y divide-line border-t border-line lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                        <div class="flex items-center p-5">
                            <form method="POST" action="{{ route('journal.review.invitations.accept', [$journal, $review]) }}">
                                @csrf
                                <x-button type="submit" variant="gold">Terima undangan</x-button>
                            </form>
                        </div>
                        <div class="p-5">
                            <form method="POST" action="{{ route('journal.review.invitations.decline', [$journal, $review]) }}" class="space-y-3">
                                @csrf
                                <x-textarea name="decline_reason" label="Alasan menolak" rows="2" maxlength="2000" required />
                                <div class="flex justify-end">
                                    <x-button type="submit" variant="outline">Tolak undangan</x-button>
                                </div>
                            </form>
                        </div>
                    </div>
                </x-panel>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-muted">
            <span>Menampilkan {{ $invitations->firstItem() }}–{{ $invitations->lastItem() }} dari {{ $invitations->total() }}</span>
            {{ $invitations->links() }}
        </div>
    @endif
</x-layouts.app>
