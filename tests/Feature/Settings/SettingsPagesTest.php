<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\JournalTemplate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->user = User::factory()->create([
        'affiliation' => 'Universitas Contoh',
        'interests'   => 'machine learning, sistem informasi',
        'bio'         => 'Peneliti sistem informasi.',
    ]);
    userWithRole(RoleSlug::Author, Journal::factory()->create(), 'active', $this->user);
});

it('menampilkan profil sebagai detail, dengan Edit yang membuka panel samping', function () {
    $this->actingAs($this->user)->get(route('settings.profile'))
        ->assertOk()
        ->assertSee($this->user->email)
        ->assertSee('Universitas Contoh')
        ->assertSee('machine learning')
        ->assertSee('Peneliti sistem informasi.')
        ->assertSee('Ubah profil')
        ->assertSee('action="'.route('settings.profile.update').'"', false);
});

it('menyimpan profil dan kembali ke halaman profil', function () {
    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'Nama Baru'])
        ->assertRedirect(route('settings.profile'));

    expect($this->user->fresh()->name)->toBe('Nama Baru');
});

it('menampilkan password tersembunyi dengan tombol Ubah password yang membuka panel samping', function () {
    $this->actingAs($this->user)->get(route('settings.password'))
        ->assertOk()
        ->assertSee('Ubah password')
        ->assertSee('action="'.route('settings.password.update').'"', false);
});

it('menampilkan peran saya dengan tombol Daftar yang membuka modal pendaftaran', function () {
    Journal::factory()->create(['name' => 'Jurnal Pilihan Daftar']);

    $this->actingAs($this->user)->get(route('settings.roles'))
        ->assertOk()
        ->assertSee('Peran saya')
        ->assertSee('Daftar peran baru')
        ->assertSee('Jurnal Pilihan Daftar')
        ->assertSee('action="'.route('settings.roles.store').'"', false);
});

it('mengunggah foto profil, menggantinya, dan menghapus berkas lama', function () {
    Storage::fake(JournalTemplate::DISK);

    $this->actingAs($this->user)->put(route('settings.profile.update'), [
        'name'  => $this->user->name,
        'photo' => UploadedFile::fake()->image('a.jpg'),
    ])->assertRedirect(route('settings.profile'));

    $first = $this->user->fresh()->photo_path;
    expect($first)->toStartWith("users/{$this->user->id}/");
    Storage::disk(JournalTemplate::DISK)->assertExists($first);

    $this->actingAs($this->user)->put(route('settings.profile.update'), [
        'name'  => $this->user->name,
        'photo' => UploadedFile::fake()->image('b.png'),
    ]);

    Storage::disk(JournalTemplate::DISK)->assertMissing($first);
    Storage::disk(JournalTemplate::DISK)->assertExists($this->user->fresh()->photo_path);
});

it('menghapus foto profil bila diminta', function () {
    Storage::fake(JournalTemplate::DISK);
    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'photo' => UploadedFile::fake()->image('a.jpg')]);
    $path = $this->user->fresh()->photo_path;

    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'remove_photo' => 1]);

    expect($this->user->fresh()->photo_path)->toBeNull();
    Storage::disk(JournalTemplate::DISK)->assertMissing($path);
});

it('menolak foto profil yang bukan gambar atau terlalu besar', function () {
    Storage::fake(JournalTemplate::DISK);

    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrors('photo');
    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'photo' => UploadedFile::fake()->image('a.jpg')->size(6000)])
        ->assertSessionHasErrors('photo');
});

it('hanya melayani foto profil kepada pemiliknya yang login', function () {
    Storage::fake(JournalTemplate::DISK);
    $this->actingAs($this->user)->get(route('settings.photo'))->assertNotFound();

    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'photo' => UploadedFile::fake()->image('a.jpg')]);

    $this->actingAs($this->user)->get(route('settings.photo'))->assertOk();
    auth()->logout();
    $this->get(route('settings.photo'))->assertRedirect(route('login'));
});
