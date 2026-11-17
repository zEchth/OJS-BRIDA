{{-- components/copy-editor-tabs.blade.php
     Tab menu Copyediting untuk Copy Editor: Penugasan (yang berjalan) dan Selesai, dengan kartu ringkasan di atasnya.
     Hanya dipakai di rute ber-middleware role:copy_editor, jadi tidak memeriksa peran lagi.
     Props : journal, active (tasks | completed), stats (kartu ringkasan dari CopyEditorStats, dihitung controller) --}}
@props(['journal', 'active' => 'tasks', 'stats'])

<x-stat-grid :stats="$stats" />

<x-tab-nav label="Copyediting" :active="$active" class="mt-6" :tabs="[
    'tasks'     => ['label' => 'Penugasan', 'url' => route('journal.copyediting.index', $journal)],
    'completed' => ['label' => 'Selesai', 'url' => route('journal.copyediting.index', [$journal, 'filter' => 'completed'])],
]" />
