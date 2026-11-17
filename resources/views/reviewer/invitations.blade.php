{{-- reviewer/invitations.blade.php -- Undangan review yang menunggu jawaban. Tanpa data author (double-blind). --}}
<x-layouts.app title="Undangan" heading="Review">
    <x-reviewer-tabs :journal="$journal" active="invitations" :stats="$stats" />

    @if ($errors->has('invitation'))
        <x-alert type="error" class="mb-4">{{ $errors->first('invitation') }}</x-alert>
    @endif

    @if ($invitations->isEmpty())
        <x-panel>
            <div class="p-5">
                <x-empty-state title="Tidak ada undangan yang menunggu" icon="inbox">Undangan menelaah naskah dari Section Editor akan muncul di sini.</x-empty-state>
            </div>
        </x-panel>
    @else
        <div class="space-y-3">
            @foreach ($invitations as $review)
                @php $submission = $review->round->submission; @endphp
                <article x-data="{ abstract: false, decline: {{ $errors->has('decline_reason') && (int) old('review_id') === $review->id ? 'true' : 'false' }} }" x-on:keydown.escape.window="decline = false"
                         class="overflow-hidden rounded-lg border border-line-strong bg-white shadow-card">
                    <div class="space-y-2 px-4 py-3">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <x-submission-id :id="$submission->id" />
                            @if ($submission->section?->name)
                                <span class="text-[0.6875rem] font-semibold text-ink/70">{{ $submission->section->name }}</span>
                            @endif
                            <span class="ml-auto flex items-center gap-1.5 text-xs text-muted"><x-icon name="clock" class="h-3.5 w-3.5" /> Jawab sebelum <x-due-badge :at="$review->response_due_at" /></span>
                        </div>
                        <h2 class="text-sm font-bold tracking-tight text-ink">{{ $submission->display_title }}</h2>
                        <div>
                            <p class="whitespace-pre-line text-xs text-ink/80" x-bind:class="! abstract && 'line-clamp-2'">{{ $submission->abstract ?: 'Abstrak belum tersedia.' }}</p>
                            @if (mb_strlen((string) $submission->abstract) > 160)
                                <button type="button" x-on:click="abstract = ! abstract" class="mt-1 inline-flex items-center gap-1 text-[0.6875rem] font-semibold text-ink hover:underline">
                                    <span x-text="abstract ? 'Sembunyikan abstrak' : 'Lihat abstrak lengkap'">Lihat abstrak lengkap</span>
                                    <x-icon name="chevron-down" class="h-3 w-3 transition-transform" x-bind:class="abstract && 'rotate-180'" />
                                </button>
                            @endif
                        </div>
                    </div>

                    <footer class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-sand/60 px-4 py-2.5">
                        <x-button type="button" variant="outline" size="sm" x-on:click="decline = true">Tolak undangan</x-button>
                        <form method="POST" action="{{ route('journal.review.invitations.accept', [$journal, $review]) }}">
                            @csrf
                            <x-button type="submit" variant="gold" size="sm">Terima undangan</x-button>
                        </form>
                    </footer>

                    <div x-show="decline" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="decline-title-{{ $review->id }}">
                        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-show="decline" x-transition.opacity.duration.150ms x-on:click="decline = false" aria-hidden="true"></div>

                        <form method="POST" action="{{ route('journal.review.invitations.decline', [$journal, $review]) }}"
                              data-confirm="Tolak undangan ini? Section Editor akan diberi tahu."
                              x-show="decline" x-transition.duration.150ms
                              class="relative flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-xl border border-line-strong bg-white shadow-pop">
                            @csrf
                            <input type="hidden" name="review_id" value="{{ $review->id }}">

                            <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                                <h2 id="decline-title-{{ $review->id }}" class="text-sm font-bold tracking-tight text-ink">Tolak undangan {{ $submission->display_id }}</h2>
                                <button type="button" class="rounded-md p-1.5 text-muted transition hover:bg-sand hover:text-ink" x-on:click="decline = false" aria-label="Tutup"><x-icon name="x" class="h-5 w-5" /></button>
                            </header>

                            <div class="space-y-3 overflow-y-auto px-5 py-4 text-sm">
                                <p class="text-xs text-muted">{{ $submission->display_title }}</p>
                                <x-textarea name="decline_reason" label="Alasan menolak" rows="4" maxlength="2000" required :value="(int) old('review_id') === $review->id ? old('decline_reason') : ''" />
                            </div>

                            <footer class="flex justify-end gap-2 border-t border-line bg-sand/60 px-5 py-3">
                                <x-button type="button" variant="outline" size="sm" x-on:click="decline = false">Batal</x-button>
                                <x-button type="submit" variant="danger" size="sm">Tolak undangan</x-button>
                            </footer>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-muted">
            <span>Menampilkan {{ $invitations->firstItem() }}–{{ $invitations->lastItem() }} dari {{ $invitations->total() }}</span>
            {{ $invitations->links() }}
        </div>
    @endif
</x-layouts.app>
