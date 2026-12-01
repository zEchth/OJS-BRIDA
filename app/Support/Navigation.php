<?php

namespace App\Support;

use App\Models\UserJournalRole;
use Illuminate\Support\Facades\Route;

class Navigation
{
    /**
     * Setiap item: [label, ikon, nama route atau null, pola penanda aktif (string atau array, opsional), opsi].
     * Route null atau belum terdaftar = tampil abu-abu "segera",
     * dan otomatis aktif begitu route-nya dibuat di fase berikutnya.
     * Route berawalan "journal." otomatis diberi parameter jurnal dari penugasan aktif.
     *
     * Opsi: `filter` = item menaut ke ?filter=... dan aktif hanya untuk nilai itu; `exceptFilter` = item aktif kecuali
     * untuk nilai itu (dipakai dua item yang berbagi satu route); `count` = kunci angka antrean di NavigationCounts.
     *
     * Notifikasi dan menu profil tidak ada di sini: keduanya di header dasbor. Item `pinned` (Pengaturan) ditaruh di
     * dasar sidebar, terpisah dari menu kerja.
     *
     * @return array<int, array{label: string, icon: string, href: ?string, active: bool, pinned: bool, count: ?string}>
     */
    public static function for(?UserJournalRole $assignment): array
    {
        $items = match ($assignment?->role->slug) {
            'system_admin' => [
                ['Jurnal',   'book-open', 'admin.journals.index', 'admin.journals.*'],
                ['Pengguna', 'users',     'admin.users.index',    'admin.users.*'],
                ['Halaman Portal', 'file-text', 'admin.site-pages.index', 'admin.site-pages.*'],
                ['Peran',    'shield',    'admin.roles.index',    'admin.roles.*'],
            ],
            'journal_admin' => [
                ['Profil Jurnal',        'book-open', 'journal.manage.settings.edit',  ['journal.manage.settings.*', 'journal.manage.cover.*', 'journal.manage.crossref.*']],
                ['Situs Publik',         'globe',     'journal.manage.pages.index',    ['journal.manage.pages.*', 'journal.manage.announcements.*', 'journal.manage.team.*', 'journal.manage.links.*']],
                ['Pengiriman Naskah',    'send',      'journal.manage.flow.edit',      ['journal.manage.flow.*', 'journal.manage.requirements.*', 'journal.manage.templates.*']],
                ['Seksi & Jenis Naskah', 'layers',    'journal.manage.structure',      ['journal.manage.structure', 'journal.manage.sections.*', 'journal.manage.types.*']],
                ['Naskah',               'file-text', 'journal.manage.editors.index', ['journal.manage.editors.*', 'journal.manage.accepted.*']],
                ['Tenggat Tahap',        'clock',     'journal.manage.deadlines.edit', 'journal.manage.deadlines.*'],
                ['Pengguna & Peran',     'users',     'journal.manage.members.index',  'journal.manage.members.*'],
            ],
            'eic' => [
                ['Screening',          'inbox',     'journal.editorial.screening',         'journal.editorial.screening*', ['count' => 'screening']],
                ['Menunggu Keputusan', 'scale',     'journal.editorial.decisions',         'journal.editorial.decisions*', ['count' => 'decisions']],
                ['Copyediting',        'file-pen',  'journal.editorial.copyediting.index', 'journal.editorial.copyediting.*'],
                ['Semua naskah',       'file-text', 'journal.editorial.submissions.index', 'journal.editorial.submissions.index'],
                ['Edisi',              'book-open', 'journal.editorial.issues.index',      'journal.editorial.issues.*'],
            ],
            'section_editor' => [
                ['Semua naskah', 'file-text', 'journal.editorial.assigned.index',    'journal.editorial.assigned.*',     ['exceptFilter' => 'production']],
                ['Copyediting',  'file-pen',  'journal.editorial.copyediting.index', 'journal.editorial.copyediting.*',  ['count' => 'copyediting']],
                ['Production',   'layers',    'journal.editorial.assigned.index',    'journal.editorial.assigned.index', ['filter' => 'production', 'count' => 'production']],
            ],
            'reviewer' => [
                ['Undangan', 'mail',     'journal.review.invitations', 'journal.review.invitations*',                          ['count' => 'invitations']],
                ['Berjalan', 'pen-line', 'journal.review.active',      ['journal.review.active', 'journal.review.show'],       ['count' => 'active']],
                ['Riwayat',  'history',  'journal.review.history',     'journal.review.history'],
            ],
            'copy_editor' => [
                ['Penugasan', 'file-pen',     'journal.copyediting.index', 'journal.copyediting.*',     ['exceptFilter' => 'completed', 'count' => 'tasks']],
                ['Selesai',   'check-circle', 'journal.copyediting.index', 'journal.copyediting.index', ['filter' => 'completed']],
            ],
            'author' => [
                ['Kirim Naskah', 'send',      'wizard.create', 'wizard.*'],
                ['Naskah',       'file-text', 'submissions.index', 'submissions.*'],
            ],
            default => [
                ['Dasbor', 'home', 'dashboard'],
            ],
        };

        // Menu umum untuk semua peran
        $items[] = ['Pengaturan', 'settings', 'settings.profile',   'settings.*'];

        return array_map(function (array $item) use ($assignment) {
            [$label, $icon, $routeName, $pattern, $options] = array_pad($item, 5, null);

            $enabled = $routeName !== null && Route::has($routeName);
            $params  = [];

            if ($enabled && str_starts_with($routeName, 'journal.')) {
                if ($assignment?->journal) {
                    $params = ['journal' => $assignment->journal];
                } else {
                    $enabled = false;
                }
            }

            $filter = request()->query('filter');
            $active = $enabled && request()->routeIs(...(array) ($pattern ?? $routeName))
                && (! isset($options['filter']) || $filter === $options['filter'])
                && (! isset($options['exceptFilter']) || $filter !== $options['exceptFilter']);

            if (isset($options['filter'])) {
                $params['filter'] = $options['filter'];
            }

            return [
                'label'  => $label,
                'icon'   => $icon,
                'href'   => $enabled ? route($routeName, $params) : null,
                'active' => $active,
                'pinned' => $routeName === 'settings.profile',
                'count'  => $options['count'] ?? null,
            ];
        }, $items);
    }
}
