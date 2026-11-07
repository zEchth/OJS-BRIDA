<?php

namespace App\Support;

use App\Models\UserJournalRole;
use Illuminate\Support\Facades\Route;

class Navigation
{
    /**
     * Setiap item: [label, ikon, nama route atau null, pola penanda aktif (string atau array, opsional)].
     * Route null atau belum terdaftar = tampil abu-abu "segera",
     * dan otomatis aktif begitu route-nya dibuat di fase berikutnya.
     * Route berawalan "journal." otomatis diberi parameter jurnal dari penugasan aktif.
     *
     * @return array<int, array{label: string, icon: string, href: ?string, active: bool, badge: ?int}>
     */
    public static function for(?UserJournalRole $assignment, int $unread = 0): array
    {
        $items = match ($assignment?->role->slug) {
            'system_admin' => [
                ['Dasbor',   'home',      'dashboard'],
                ['Jurnal',   'book-open', 'admin.journals.index', 'admin.journals.*'],
                ['Pengguna', 'users',     'admin.users.index',    'admin.users.*'],
                ['Kategori', 'folder',    null],
                ['Peran',    'shield',    'admin.roles.index',    'admin.roles.*'],
            ],
            'journal_admin' => [
                ['Dasbor',               'home',      'dashboard'],
                ['Pengaturan Jurnal',    'sliders',   'journal.manage.settings.edit',  'journal.manage.settings.*'],
                ['Seksi & Jenis Naskah', 'layers',    'journal.manage.structure',      ['journal.manage.structure', 'journal.manage.sections.*', 'journal.manage.types.*']],
                ['Tenggat Tahap',        'clock',     'journal.manage.deadlines.edit', 'journal.manage.deadlines.*'],
                ['Pengguna & Peran',     'users',     'journal.manage.members.index',  'journal.manage.members.*'],
                ['Halaman Jurnal',       'file-text', 'journal.manage.pages.index',    ['journal.manage.pages.*', 'journal.manage.requirements.*', 'journal.manage.templates.*', 'journal.manage.cover.*']],
            ],
            'eic' => [
                ['Dasbor',             'home',            'dashboard'],
                ['Screening',          'clipboard-check', 'journal.editorial.screening', 'journal.editorial.screening*'],
                ['Menunggu Keputusan', 'check-circle',    'journal.editorial.decisions', 'journal.editorial.decisions*'],
                ['Semua Naskah',       'file-text',       'journal.editorial.submissions.index', 'journal.editorial.submissions.index'],
            ],
            'section_editor' => [
                ['Dasbor',          'home',            'dashboard'],
                ['Naskah Saya',     'file-text',       'journal.editorial.assigned.index', 'journal.editorial.assigned.*'],
                ['Evaluasi Review', 'clipboard-check', null],
                ['Periksa Revisi',  'pen-line',        null],
            ],
            'reviewer' => [
                ['Dasbor',          'home',     'dashboard'],
                ['Undangan',        'inbox',    'journal.review.invitations', 'journal.review.invitations*'],
                ['Review Berjalan', 'pen-line', 'journal.review.active', 'journal.review.active*'],
                ['Riwayat',         'clock',    'journal.review.history', 'journal.review.history*'],
            ],
            'copy_editor' => [
                ['Dasbor',    'home',         'dashboard'],
                ['Penugasan', 'inbox',        null],
                ['Selesai',   'check-circle', null],
            ],
            'author' => [
                ['Dasbor',       'home',      'dashboard'],
                ['Kirim Naskah', 'send',      'wizard.create', 'wizard.*'],
                ['Naskah Saya',  'file-text', 'submissions.index', 'submissions.*'],
            ],
            default => [
                ['Dasbor', 'home', 'dashboard'],
            ],
        };

        // Menu umum untuk semua peran
        $items[] = ['Notifikasi', 'bell',    'notifications.index', 'notifications.*'];
        $items[] = ['Pengaturan', 'sliders', 'settings.profile',    'settings.*'];

        return array_map(function (array $item) use ($unread, $assignment) {
            [$label, $icon, $routeName, $pattern] = array_pad($item, 4, null);

            $enabled = $routeName !== null && Route::has($routeName);
            $params  = [];

            if ($enabled && str_starts_with($routeName, 'journal.')) {
                if ($assignment?->journal) {
                    $params = ['journal' => $assignment->journal];
                } else {
                    $enabled = false;
                }
            }

            return [
                'label'  => $label,
                'icon'   => $icon,
                'href'   => $enabled ? route($routeName, $params) : null,
                'active' => $enabled && request()->routeIs(...(array) ($pattern ?? $routeName)),
                'badge'  => ($routeName === 'notifications.index' && $unread > 0) ? $unread : null,
            ];
        }, $items);
    }
}
