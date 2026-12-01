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

it('membuka panel berisi lima notifikasi terbaru milik pengguna di bawah lonceng', function () {
    foreach (range(1, 7) as $number) {
        UserNotification::create(['user_id' => $this->user->id, 'type' => 'role_assigned', 'title' => "Kabar nomor {$number}", 'message' => "Isi nomor {$number}", 'created_at' => now()->subMinutes(10 - $number)]);
    }

    UserNotification::create(['user_id' => User::factory()->create()->id, 'type' => 'role_assigned', 'title' => 'Kabar orang lain']);

    $newest = UserNotification::where('title', 'Kabar nomor 7')->sole();

    ['header' => $header] = dashboardParts($this);

    expect($header)->toContain('aria-controls="panel-notifikasi"')
        ->toContain('href="'.route('notifications.open', $newest).'"')
        ->toContain('Isi nomor 7')
        ->toContain('Kabar nomor 3')
        ->toContain('Tandai semua dibaca')
        ->toContain('action="'.route('notifications.read').'"')
        ->toContain('Lihat semua notifikasi')
        ->not->toContain('Kabar nomor 2')
        ->not->toContain('Kabar orang lain')
        ->and(strpos($header, 'Kabar nomor 7'))->toBeLessThan(strpos($header, 'Kabar nomor 6'))
        ->and(UserNotification::where('user_id', $this->user->id)->where('is_read', true)->count())->toBe(0);
});

it('menampilkan keadaan kosong di panel dan menyembunyikan Tandai semua dibaca bila tidak ada yang belum dibaca', function () {
    expect(dashboardParts($this)['header'])->toContain('Belum ada notifikasi.')
        ->toContain('Lihat semua notifikasi')
        ->not->toContain('Tandai semua dibaca');
});

it('hanya menautkan lonceng tanpa panel di halaman Notifikasi', function () {
    unreadNotifications($this->user, 2);

    expect(dashboardParts($this, 'notifications.index')['header'])->toContain('href="'.route('notifications.index').'"')
        ->not->toContain('panel-notifikasi')
        ->not->toContain('Tandai semua dibaca');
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

it('menaruh Pengaturan di dasar sidebar, terpisah dari menu kerja', function () {
    $assignment = $this->user->journalRoles()->with(['role', 'journal'])->first();

    ['sidebar' => $sidebar] = dashboardParts($this);

    expect(collect(Navigation::for($assignment))->where('pinned', true)->pluck('label')->all())->toBe(['Pengaturan'])
        ->and(Str::after($sidebar, 'mt-auto border-t'))->toContain('href="'.route('settings.profile').'"')->not->toContain('href="'.route('submissions.index').'"')
        ->and(Str::before($sidebar, 'mt-auto border-t'))->toContain('href="'.route('submissions.index').'"')->not->toContain(route('settings.profile'));
});

it('menautkan nama jurnal di header ke halaman publiknya di tab baru', function () {
    $eic = userWithRole(RoleSlug::Eic, $this->journal);

    $header = Str::betweenFirst($this->actingAs($eic)->get(route('journal.editorial.screening', $this->journal))->assertOk()->getContent(), '<header', '</header>');

    expect($header)->toMatch('#<a href="'.preg_quote(route('journal.home', $this->journal), '#').'" target="_blank" rel="noopener"#')
        ->toContain('aria-label="'.e($this->journal->name).', buka halaman publik jurnal di tab baru"');
});

it('menampilkan nama jurnal sebagai teks biasa bila jurnalnya belum aktif', function () {
    $journal = Journal::factory()->create(['status' => 'pending_config']);
    $manager = userWithRole(RoleSlug::JournalAdmin, $journal);

    $header = Str::betweenFirst($this->actingAs($manager)->get(route('journal.manage.settings.edit', $journal))->assertOk()->getContent(), '<header', '</header>');

    expect($header)->toContain(e($journal->name))->not->toContain('href="'.route('journal.home', $journal).'"')->not->toContain('buka halaman publik jurnal');
});

it('tidak menautkan jurnal di header bagi Author', function () {
    expect(dashboardParts($this)['header'])->not->toContain('buka halaman publik jurnal');
});

it('tidak lagi memasukkan Notifikasi ke daftar menu samping', function () {
    $assignment = $this->user->journalRoles()->with(['role', 'journal'])->first();

    expect(collect(Navigation::for($assignment))->pluck('label')->all())->toBe(['Kirim Naskah', 'Naskah', 'Pengaturan']);
});
