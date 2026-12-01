<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Navigation;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->journal = Journal::factory()->create();
    $this->user    = userWithRole(RoleSlug::Author, $this->journal, 'active', User::factory()->create(['name' => 'Rina Header', 'email' => 'rina@header.test']));
});

function dashboardParts(object $test, string $route = 'submissions.index'): array
{
    $html = $test->actingAs($test->user)->get(route($route))->assertOk()->getContent();

    return [
        'header'  => Str::betweenFirst($html, '<header', '</header>'),
        'sidebar' => Str::betweenFirst($html, '<aside', '</aside>'),
    ];
}

function unreadNotifications(User $user, int $count): void
{
    foreach (range(1, $count) as $number) {
        UserNotification::create(['user_id' => $user->id, 'type' => 'role_assigned', 'title' => "Notifikasi {$number}"]);
    }
}

it('menaruh lonceng notifikasi berangka di header, bukan di menu samping', function () {
    unreadNotifications($this->user, 3);

    ['header' => $header, 'sidebar' => $sidebar] = dashboardParts($this);

    expect($header)->toContain('href="'.route('notifications.index').'"')->toContain('aria-label="Notifikasi, 3 belum dibaca"')
        ->and($sidebar)->not->toContain(route('notifications.index'))->toContain(route('settings.profile'));
});

it('tidak menampilkan angka bila semua sudah dibaca dan membatasi angka di 99+', function () {
    expect(dashboardParts($this)['header'])->toContain('aria-label="Notifikasi"')->not->toContain('tabular-nums');

    unreadNotifications($this->user, 101);

    expect(dashboardParts($this)['header'])->toContain('99+');
});

it('menandai lonceng saat halaman Notifikasi dibuka', function () {
    expect(dashboardParts($this, 'notifications.index')['header'])->toContain('aria-current="page"')
        ->and(dashboardParts($this)['header'])->not->toContain('aria-current="page"');
});

it('menaruh menu profil di header berisi nama, email, peran, pengaturan, beranda, dan keluar', function () {
    ['header' => $header, 'sidebar' => $sidebar] = dashboardParts($this);

    expect($header)->toContain('aria-label="Menu profil: Rina Header, Author"')
        ->toContain('rina@header.test')
        ->toContain('Pengaturan akun')
        ->toContain('Ke beranda publik')
        ->toContain('action="'.route('logout').'"')
        ->not->toContain('Ganti peran')
        ->and($sidebar)->not->toContain(route('logout'))->not->toContain('Rina Header');
});

it('memindahkan pemilih peran ke menu profil', function () {
    grantRole($this->user, RoleSlug::Reviewer, $this->journal);

    ['header' => $header, 'sidebar' => $sidebar] = dashboardParts($this);

    expect($header)->toContain('Ganti peran')->toContain('action="'.route('context.update').'"')
        ->and($sidebar)->not->toContain('Ganti peran');
});

it('tidak lagi memasukkan Notifikasi ke daftar menu samping', function () {
    $assignment = $this->user->journalRoles()->with(['role', 'journal'])->first();

    expect(collect(Navigation::for($assignment))->pluck('label')->all())->toBe(['Kirim Naskah', 'Naskah', 'Pengaturan']);
});
