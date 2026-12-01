<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\SitePage;
use App\Models\UserNotification;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** @return array{header: string, main: string} */
function pageParts(string $html): array
{
    return ['header' => Str::betweenFirst($html, '<header', '</header>'), 'main' => Str::betweenFirst($html, '<main', '</main>')];
}

it('menaruh tombol tindakan halaman di isi halaman, bukan di header', function (RoleSlug $role, Closure $url, string $needle) {
    $journal = Journal::factory()->create();
    $user    = userWithRole($role, $role === RoleSlug::SystemAdmin ? null : $journal);
    UserNotification::create(['user_id' => $user->id, 'type' => 'role_assigned', 'title' => 'Uji']);

    ['header' => $header, 'main' => $main] = pageParts($this->actingAs($user)->get($url($journal))->assertOk()->getContent());

    expect($main)->toContain($needle)->and($header)->not->toContain($needle);
})->with([
    'Notifikasi'            => [RoleSlug::Author, fn (Journal $journal) => route('notifications.index'), 'Tandai semua dibaca'],
    'Naskah author'         => [RoleSlug::Author, fn (Journal $journal) => route('submissions.index'), 'Kirim Naskah'],
    'Pengguna & Peran'      => [RoleSlug::JournalAdmin, fn (Journal $journal) => route('journal.manage.members.index', $journal), "open-add-member')"],
    'Pengguna Admin Sistem' => [RoleSlug::SystemAdmin, fn (Journal $journal) => route('admin.users.index'), "open-add-user')"],
    'Jurnal Admin Sistem'   => [RoleSlug::SystemAdmin, fn (Journal $journal) => route('admin.journals.index'), 'Tambah Jurnal Baru'],
    'Edisi'                 => [RoleSlug::Eic, fn (Journal $journal) => route('journal.editorial.issues.index', $journal), 'Edisi baru'],
    'Detail jurnal'         => [RoleSlug::SystemAdmin, fn (Journal $journal) => route('admin.journals.show', $journal), 'editOpen = true"'],
    'Detail halaman portal' => [RoleSlug::SystemAdmin, fn (Journal $journal) => route('admin.site-pages.show', SitePage::query()->firstOrFail()), 'editOpen = true"'],
]);

it('tidak lagi menaruh slot actions pada layout dasbor di halaman mana pun', function () {
    $offenders = collect(File::allFiles(resource_path('views')))->filter(function ($file) {
        $content = $file->getContents();
        $start   = strpos($content, '<x-layouts.app');
        if ($start === false) {
            return false;
        }

        return preg_match('/\G\s*(?:\{\{--.*?--\}\}\s*)?<x-slot:actions>/s', $content, $match, 0, strpos($content, ">\n", $start) + 2) === 1;
    });

    expect($offenders->map->getRelativePathname()->values()->all())->toBe([])
        ->and(File::get(resource_path('views/components/layouts/app.blade.php')))->not->toContain('$actions');
});
