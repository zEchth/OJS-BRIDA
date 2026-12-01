{{-- editorial/issues/show.blade.php -- Susunan edisi: artikel di dalamnya (urutan, halaman) dan artikel siap dijadwalkan yang bisa dimasukkan.
     Satu tombol emas saja (Terbitkan sekarang) di kartu Ringkasan edisi. Bilah Simpan halaman tampil hanya bila nomor
     halaman berbeda dari yang tersimpan, dan browser memperingatkan bila halaman ditinggalkan sebelum disimpan. --}}
<x-layouts.app :title="$issue->label()" :heading="$issue->label()" :back="route('journal.editorial.issues.index', $journal)" back-label="Edisi">
    @if ($issue->status === 'scheduled' && $issue->auto_publish_error)
        <x-alert type="warning" class="mb-3">Penerbitan otomatis edisi ini tertunda. {{ $issue->auto_publish_error }} Perbaiki masalahnya, edisi terbit otomatis pada pemeriksaan berikutnya, atau terbitkan manual.</x-alert>
    @endif
    @if ($errors->has('scheduled_for'))
        <x-alert type="error" class="mb-3">{{ $errors->first('scheduled_for') }}</x-alert>
    @endif

    <div class="mb-stack" x-data="{ scheduleOpen: @js($errors->has('scheduled_for')) }">
        <x-panel title="Ringkasan edisi">
            @canany(['update', 'schedule', 'publish', 'unschedule'], $issue)
                <x-slot:actions>
                    @can('update', $issue)
                        <x-button type="button" variant="outline" size="sm"
                                  x-on:click="$dispatch('issue-modal', {{ \Illuminate\Support\Js::from(['mode' => 'edit', 'action' => route('journal.editorial.issues.update', [$journal, $issue]), 'volume' => (string) $issue->volume, 'number' => (string) $issue->number, 'year' => (string) $issue->year, 'title' => (string) $issue->title, 'description' => (string) $issue->description]) }})">
                            <x-icon name="pen-line" class="h-4 w-4" /> Ubah data
                        </x-button>
                    @endcan
                    @can('schedule', $issue)
                        <x-button type="button" variant="outline" size="sm" x-on:click="scheduleOpen = true">Jadwalkan terbit</x-button>
                    @endcan
                    @can('unschedule', $issue)
                        <form method="POST" action="{{ route('journal.editorial.issues.unschedule', [$journal, $issue]) }}" data-confirm="Batalkan jadwal terbit? Edisi kembali menjadi draf.">
                            @csrf
                            <x-button type="submit" variant="outline" size="sm">Batalkan jadwal</x-button>
                        </form>
                    @endcan
                    @can('publish', $issue)
                        <form method="POST" action="{{ route('journal.editorial.issues.publish', [$journal, $issue]) }}" data-confirm="Terbitkan {{ $issue->label() }} sekarang? Semua artikelnya terbit dan tidak dapat ditarik kembali.">
                            @csrf
                            <x-button type="submit" variant="gold" size="sm">Terbitkan sekarang</x-button>
                        </form>
                    @endcan
                </x-slot:actions>
            @endcanany

            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 p-panel text-sm">
                <x-badge :tone="$issue->statusTone()">{{ $issue->statusLabel() }}</x-badge>
                @if ($issue->title)<span class="font-semibold text-ink">{{ $issue->title }}</span>@endif
                <span class="text-muted">{{ $articles->count() }} artikel</span>
                @if ($issue->published_at)<span class="text-muted">{{ $issue->isPublished() ? 'Terbit '.\App\Support\Wita::format($issue->published_at) : 'Dijadwalkan '.\App\Support\Wita::date($issue->published_at) }}</span>@endif
            </div>
        </x-panel>

        @can('schedule', $issue)
            <x-form-modal model="scheduleOpen" title="Jadwalkan terbit" :action="route('journal.editorial.issues.schedule', [$journal, $issue])" submit="Jadwalkan" width="max-w-md">
                <p class="text-sm text-muted">Edisi terbit otomatis pada tanggal yang dipilih. Semua artikelnya ikut berstatus terjadwal.</p>
                <x-input size="compact" type="date" name="scheduled_for" label="Tanggal terbit" required :value="old('scheduled_for')" />
            </x-form-modal>
        @endcan
    </div>

    @if ($errors->has('issue') || $errors->has('submission_id') || $errors->has('pages'))
        <x-alert type="error" class="mb-3">{{ $errors->first('issue') ?: ($errors->first('submission_id') ?: $errors->first('pages')) }}</x-alert>
    @endif
    @if (! $canCompose)
        <x-alert type="info" class="mb-3">
            Edisi ini {{ $issue->isPublished() ? 'sudah terbit' : 'diarsipkan' }} sehingga susunannya tidak dapat diubah. Untuk menerbitkan artikel lain, buat edisi baru lalu masukkan artikelnya di sana.
            @can('create', [\App\Models\Issue::class, $journal])
                <button type="button" class="ml-1 font-semibold underline" x-on:click="$dispatch('issue-modal', { mode: 'new' })">Buat edisi baru</button>
            @endcan
        </x-alert>
    @endif

    <div class="space-y-stack" x-data="{ addOpen: {{ session('open_add') ? 'true' : 'false' }} }">
        <x-panel title="Artikel dalam edisi" icon="layers">
            @if ($canCompose)
                <x-slot:actions>
                    <x-button type="button" variant="outline" size="sm" x-on:click="addOpen = true"><x-icon name="plus" class="h-4 w-4" /> Tambah artikel{{ $candidates->isNotEmpty() ? ' ('.$candidates->count().')' : '' }}</x-button>
                </x-slot:actions>
            @endif
            @if ($articles->isNotEmpty())
                @php
                    // Nilai tersimpan tiap kolom halaman yang bisa diubah, untuk membandingkan dengan isian
                    $savedPages = $canCompose
                        ? $articles->reject(fn ($article) => in_array($article->id, $conflicts, true))
                            ->flatMap(fn ($article) => ["pages[{$article->id}][start]" => $article->page_start, "pages[{$article->id}][end]" => $article->page_end])
                            ->all()
                        : [];
                @endphp
                <div @if ($canCompose) x-data="unsavedForm" x-on:input="check()" @endif>
                    <x-table :reorderable="$canCompose">
                        <x-slot:head>
                            <tr>
                                <th scope="col" class="px-3 py-2">No</th>
                                <th scope="col" class="px-3 py-2">Artikel</th>
                                <th scope="col" class="px-3 py-2">Halaman</th>
                                @if ($canCompose)<th scope="col" class="px-3 py-2 text-right">Aksi</th>@endif
                            </tr>
                        </x-slot:head>
                        @foreach ($articles as $article)
                            @php $own = in_array($article->id, $conflicts, true); @endphp
                            <tr class="bg-white" data-reorder-item data-reorder-title="{{ $article->submission->display_id }}" @if ($canCompose && ! $own) data-move-url="{{ route('journal.editorial.issues.articles.move', [$journal, $issue, $article]) }}" @endif>
                                <td class="px-3 py-2 tabular-nums text-ink-soft">
                                    <span class="inline-flex items-center gap-2">
                                        @if ($canCompose && ! $own)
                                            <x-reorder-handle :label="$article->submission->display_id.' '.\Illuminate\Support\Str::limit($article->submission->display_title, 50)" />
                                        @endif
                                        <span data-reorder-number>{{ $loop->iteration }}</span>
                                    </span>
                                </td>
                                <td class="max-w-xs px-3 py-2">
                                    <p class="line-clamp-2 text-sm font-semibold text-ink" title="{{ $article->submission->display_title }}">{{ $article->submission->display_title }}</p>
                                    <p class="text-xs text-muted">{{ $article->submission->display_id }} · {{ $article->submission->author->name }}@if ($own) · Anda penulisnya, hanya EIC lain yang dapat mengaturnya @endif</p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-2">
                                    @if ($canCompose && ! $own)
                                        <span class="inline-flex items-center gap-1">
                                            <input form="pages-form" name="pages[{{ $article->id }}][start]" value="{{ old('pages.'.$article->id.'.start', $article->page_start) }}" aria-label="Halaman awal {{ $article->submission->display_id }}" maxlength="20"
                                                   class="w-14 rounded-md border border-control bg-white px-2 py-1 text-sm text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20">
                                            <span class="text-muted">–</span>
                                            <input form="pages-form" name="pages[{{ $article->id }}][end]" value="{{ old('pages.'.$article->id.'.end', $article->page_end) }}" aria-label="Halaman akhir {{ $article->submission->display_id }}" maxlength="20"
                                                   class="w-14 rounded-md border border-control bg-white px-2 py-1 text-sm text-ink focus:border-gold focus:outline-none focus:ring-2 focus:ring-gold/20">
                                        </span>
                                    @else
                                        <span class="text-sm text-ink-soft">{{ $article->page_start ? $article->page_start.($article->page_end ? '–'.$article->page_end : '') : '-' }}</span>
                                    @endif
                                </td>
                                @if ($canCompose)
                                    <td class="px-3 py-2">
                                        <div class="flex items-center justify-end gap-1">
                                            @unless ($own)
                                                <form method="POST" action="{{ route('journal.editorial.issues.articles.destroy', [$journal, $issue, $article]) }}" data-confirm="Keluarkan artikel ini dari edisi?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Keluarkan dari edisi" aria-label="Keluarkan {{ $article->submission->display_id }}"
                                                            class="flex h-7 w-7 items-center justify-center rounded-md border border-line-strong text-bad transition hover:bg-bad-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-bad/40"><x-icon name="x" class="h-3.5 w-3.5" /></button>
                                                </form>
                                            @endunless
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </x-table>

                    @if ($canCompose)
                        <form id="pages-form" x-ref="form" x-show="dirty" x-cloak method="POST" action="{{ route('journal.editorial.issues.pages.update', [$journal, $issue]) }}"
                              data-saved="{{ json_encode((object) $savedPages) }}" class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-warn-soft/60 px-3 py-2">
                            @csrf
                            @method('PUT')
                            <p class="mr-auto text-xs font-semibold text-warn" role="status">Ada perubahan nomor halaman yang belum disimpan.</p>
                            <x-button type="button" variant="outline" size="sm" x-on:click="reset()">Batal</x-button>
                            <x-button type="submit" variant="primary" size="sm">Simpan halaman</x-button>
                        </form>
                    @endif
                </div>
            @else
                <x-empty-state class="m-4 py-8!" icon="layers" title="Belum ada artikel">
                    Artikel yang sudah siap dijadwalkan akan tersedia untuk dimasukkan ke edisi ini.
                </x-empty-state>
            @endif
        </x-panel>

        @can('manageCover', $issue)
            <x-panel title="Sampul edisi">
                <div class="flex flex-col gap-6 p-panel sm:flex-row">
                    <x-issue-cover :issue="$issue" :journal="$journal" size="lg" />

                    <div class="min-w-0 flex-1 space-y-3">
                        @if ($issue->cover_image)
                            <x-file-row name="Sampul edisi" :thumb="$issue->coverUrl($journal)" :url="$issue->coverUrl($journal)" meta="Menggantikan sampul jurnal untuk edisi ini" badge="Terpasang"
                                        :delete-action="route('journal.editorial.issues.cover.destroy', [$journal, $issue])" confirm="Hapus sampul edisi dan kembali memakai sampul jurnal?" />
                        @else
                            <p class="text-sm text-muted">Belum ada sampul edisi, sehingga sampul jurnal yang dipakai.</p>
                        @endif

                        <form method="POST" action="{{ route('journal.editorial.issues.cover.update', [$journal, $issue]) }}" enctype="multipart/form-data">
                            @csrf
                            <x-file-upload submit :max-size="5 * 1024 * 1024" name="cover" label="Unggah sampul edisi" accept=".jpg,.jpeg,.png,.webp"
                                           hint="JPG, PNG, atau WEBP. Maksimal 5 MB, minimal 300 × 400 piksel. Disarankan rasio 3:4 (potret); gambar dipotong otomatis agar pas." required />
                        </form>
                    </div>
                </div>
            </x-panel>
        @endcan

        @if ($canCompose)
            <x-side-panel model="addOpen" title="Tambah artikel ke edisi" readonly width="max-w-xl">
                @if ($candidates->isEmpty())
                    <p class="text-sm text-muted">Belum ada artikel siap. Artikel harus sudah di tahap production (copyediting ditutup), punya galley PDF, serta bahasa dan lisensi terisi di tab Produksi. Naskah yang Anda tulis sendiri tidak ditampilkan.</p>
                @else
                    <ul class="divide-y divide-line overflow-hidden rounded-lg border border-line-strong bg-white">
                        @foreach ($candidates as $candidate)
                            <li class="flex items-center justify-between gap-3 px-3 py-2">
                                <span class="min-w-0">
                                    <span class="line-clamp-2 text-sm font-semibold text-ink" title="{{ $candidate->display_title }}">{{ $candidate->display_title }}</span>
                                    <span class="text-xs text-muted">{{ $candidate->display_id }} · {{ $candidate->author->name }}</span>
                                </span>
                                <form method="POST" action="{{ route('journal.editorial.issues.articles.store', [$journal, $issue]) }}">
                                    @csrf
                                    <input type="hidden" name="submission_id" value="{{ $candidate->id }}">
                                    <x-button type="submit" variant="outline" size="sm">Masukkan</x-button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-side-panel>
        @endif
    </div>

    @include('editorial.issues.partials.issue-modal')
</x-layouts.app>
