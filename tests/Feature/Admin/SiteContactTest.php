<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\SiteContact;

beforeEach(function () {
    $this->sysAdmin = userWithRole(RoleSlug::SystemAdmin);

    $this->valid = [
        'address'       => "Jl. Contoh No. 1\nKota Makassar",
        'email'         => 'kontak@brida.test',
        'phone'         => '(0411) 123456',
        'service_hours' => 'Senin–Jumat, 08.00–16.00 WITA',
    ];
});

it('menyediakan kontak portal awal dari migration sehingga footer tetap terisi', function () {
    expect(SiteContact::count())->toBe(1)
        ->and(SiteContact::current()->email)->toBe('balitbangdamks@gmail.com');

    $this->get(route('home'))->assertOk()
        ->assertSee('Jl. Ahmad Yani No 2')
        ->assertSee('mailto:balitbangdamks@gmail.com', false);
});

it('menampilkan formulir kontak portal di Halaman Portal untuk Admin Sistem', function () {
    $this->actingAs($this->sysAdmin)->get(route('admin.site-pages.index'))
        ->assertOk()
        ->assertSee('Kontak portal')
        ->assertSee(route('admin.site-contact.update'), false);
});

it('menyimpan kontak portal dan menampilkannya di footer halaman publik', function () {
    $this->actingAs($this->sysAdmin)->put(route('admin.site-contact.update'), $this->valid)
        ->assertRedirect(route('admin.site-pages.index'))
        ->assertSessionHas('status');

    expect(SiteContact::count())->toBe(1)
        ->and(SiteContact::current()->only(array_keys($this->valid)))->toBe($this->valid);

    $journal = Journal::factory()->create(['status' => 'active']);

    foreach ([route('home'), route('journal.home', $journal)] as $url) {
        $this->get($url)->assertOk()
            ->assertSee('Jl. Contoh No. 1')
            ->assertSee('mailto:kontak@brida.test', false)
            ->assertSee('tel:0411123456', false)
            ->assertSee('Senin–Jumat, 08.00–16.00 WITA')
            ->assertDontSee('balitbangdamks@gmail.com');
    }
});

it('menyembunyikan telepon dan jam layanan bila dikosongkan', function () {
    $this->actingAs($this->sysAdmin)->put(route('admin.site-contact.update'), array_merge($this->valid, ['phone' => '', 'service_hours' => '']))
        ->assertSessionHasNoErrors();

    expect(SiteContact::current()->phone)->toBeNull()->and(SiteContact::current()->service_hours)->toBeNull();

    $this->get(route('home'))->assertDontSee('tel:', false)->assertDontSee('Senin–Jumat');
});

it('menolak kontak portal yang tidak valid', function (array $override, string $field) {
    $this->actingAs($this->sysAdmin)->put(route('admin.site-contact.update'), array_merge($this->valid, $override))
        ->assertSessionHasErrors($field);
})->with([
    'alamat kosong'          => [['address' => ''], 'address'],
    'email kosong'           => [['email' => ''], 'email'],
    'email tidak valid'      => [['email' => 'bukan-email'], 'email'],
    'telepon berisi huruf'   => [['phone' => 'telepon kami'], 'phone'],
    'alamat terlalu panjang' => [['address' => str_repeat('a', 501)], 'address'],
]);

it('hanya Admin Sistem yang boleh mengubah kontak portal', function () {
    $journalAdmin = userWithRole(RoleSlug::JournalAdmin, Journal::factory()->create());

    $this->actingAs($journalAdmin)->put(route('admin.site-contact.update'), $this->valid)->assertForbidden();

    expect(SiteContact::current()->email)->toBe('balitbangdamks@gmail.com');
});

it('mengarahkan tamu ke halaman masuk saat mengubah kontak portal', function () {
    $this->put(route('admin.site-contact.update'), $this->valid)->assertRedirect(route('login'));

    expect(SiteContact::current()->email)->toBe('balitbangdamks@gmail.com');
});
