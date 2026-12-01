<x-layouts.app title="Notifikasi" heading="Notifikasi">
    @if ($notifications->isEmpty())
        <x-empty-state title="Belum ada notifikasi" icon="bell">
            Pemberitahuan tentang naskah, review, dan tenggat akan muncul di sini.
        </x-empty-state>
    @else
        <x-panel title="Semua notifikasi">
            <x-slot:actions>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read') }}">
                        @csrf
                        <x-button type="submit" variant="outline" size="sm"><x-icon name="check" class="h-4 w-4" /> Tandai semua dibaca</x-button>
                    </form>
                @endif
            </x-slot:actions>

            @foreach ($notifications as $n)
                @php $link = \App\Support\NotificationLink::for($n, auth()->user()); @endphp
                <div class="flex items-start gap-4 border-b border-line px-5 py-4 last:border-b-0 {{ $n->is_read ? '' : 'bg-gold-soft/40' }}">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n->is_read ? 'bg-transparent' : 'bg-gold' }}"></span>

                    <div class="min-w-0 flex-1">
                        @if ($link)
                            <a href="{{ route('notifications.open', $n) }}" class="text-sm font-semibold text-ink underline decoration-gold underline-offset-2">{{ $n->title }}</a>
                        @else
                            <p class="text-sm font-semibold text-ink">{{ $n->title }}</p>
                        @endif
                        @if ($n->message)
                            <p class="mt-0.5 text-sm text-ink-soft">{{ $n->message }}</p>
                        @endif
                        <p class="mt-1 text-xs text-muted">{{ $n->created_at->diffForHumans() }}</p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                        @unless ($n->is_read)
                            <form method="POST" action="{{ route('notifications.read-one', $n) }}">
                                @csrf
                                <x-button type="submit" variant="soft" size="sm">Tandai dibaca</x-button>
                            </form>
                        @endunless
                    </div>
                </div>
            @endforeach
        </x-panel>

        <div class="mt-6">{{ $notifications->links() }}</div>
    @endif
</x-layouts.app>