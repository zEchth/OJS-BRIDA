<?php

use App\Enums\RoleSlug;
use App\Models\Journal;
use App\Models\JournalTemplate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

it('menampilkan nama dan email sekali di kepala kartu, dengan Edit sebagai satu-satunya tombol emas', function () {
    $html = $this->actingAs($this->user)->get(route('settings.profile'))->assertOk()->getContent();

    // Isi halaman tanpa panel samping (formulir Edit memuat nama dan email sebagai nilai isian)
    $main = Str::before(Str::betweenFirst($html, '<main', '</main>'), 'role="dialog"');

    expect($main)->not->toContain('Nama lengkap')->not->toContain('>Email<')
        ->and(substr_count($main, e($this->user->email)))->toBe(1)
        ->and(substr_count($main, 'bg-gold text-ink shadow-btn-gold'))->toBe(1);
});

it('menyusun data profil dalam baris: hanya Negara dan ORCID yang berdampingan', function () {
    $html = $this->actingAs($this->user)->get(route('settings.profile'))
        ->assertSeeInOrder(['Afiliasi / instansi', 'Negara', 'ORCID iD', 'Bidang keahlian', 'Biografi singkat'])
        ->getContent();

    $list = Str::betweenFirst(Str::after($html, '<dl class="grid lg:grid-cols-2">'), '', '</dl>');

    expect(substr_count($list, 'lg:col-span-2'))->toBe(3)
        ->and(substr_count($list, 'lg:border-r'))->toBe(1);
});

it('menulis Belum diisi untuk biografi dan bidang keahlian yang kosong', function () {
    $this->user->update(['bio' => null, 'interests' => null, 'affiliation' => 'Terisi', 'country' => 'ID', 'orcid' => '0000-0002-1825-0097']);

    $html = $this->actingAs($this->user)->get(route('settings.profile'))->assertOk()->getContent();

    expect(substr_count(Str::betweenFirst($html, '<main', '</main>'), 'Belum diisi'))->toBe(2);
});

it('memecah bidang keahlian menjadi label tanpa butir kosong atau kembar, paling banyak 12', function () {
    $user = User::factory()->make(['interests' => ' tata kota, ,sampah,tata kota,'.implode(',', range(1, 20))]);

    expect($user->interestTags())->toHaveCount(12)
        ->and(array_slice($user->interestTags(), 0, 3))->toBe(['tata kota', 'sampah', '1'])
        ->and(User::factory()->make(['interests' => null])->interestTags())->toBe([]);
});

it('menyimpan profil dan kembali ke halaman profil', function () {
    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'Nama Baru', 'email' => $this->user->email])
        ->assertRedirect(route('settings.profile'));

    expect($this->user->fresh()->name)->toBe('Nama Baru');
});

it('menampilkan password tersembunyi dengan tombol Ubah password yang membuka panel samping', function () {
    $this->actingAs($this->user)->get(route('settings.profile'))
        ->assertOk()
        ->assertSee('Disembunyikan')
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
        'email' => $this->user->email,
        'photo' => UploadedFile::fake()->image('a.jpg'),
    ])->assertRedirect(route('settings.profile'));

    $first = $this->user->fresh()->photo_path;
    expect($first)->toStartWith("users/{$this->user->id}/");
    Storage::disk(JournalTemplate::DISK)->assertExists($first);

    $this->actingAs($this->user)->put(route('settings.profile.update'), [
        'name'  => $this->user->name,
        'email' => $this->user->email,
        'photo' => UploadedFile::fake()->image('b.png'),
    ]);

    Storage::disk(JournalTemplate::DISK)->assertMissing($first);
    Storage::disk(JournalTemplate::DISK)->assertExists($this->user->fresh()->photo_path);
});

it('menghapus foto profil bila diminta', function () {
    Storage::fake(JournalTemplate::DISK);
    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'email' => $this->user->email, 'photo' => UploadedFile::fake()->image('a.jpg')]);
    $path = $this->user->fresh()->photo_path;

    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'email' => $this->user->email, 'remove_photo' => 1]);

    expect($this->user->fresh()->photo_path)->toBeNull();
    Storage::disk(JournalTemplate::DISK)->assertMissing($path);
});

it('mempertahankan foto lama bila penyimpanan foto baru gagal', function () {
    Storage::fake(JournalTemplate::DISK);
    Storage::disk(JournalTemplate::DISK)->put('users/lama.jpg', 'foto');
    $this->user->update(['photo_path' => 'users/lama.jpg']);

    $failingDisk = Mockery::mock(Storage::disk(JournalTemplate::DISK))->makePartial();
    $failingDisk->shouldReceive('putFileAs')->andReturnFalse();
    Storage::set(JournalTemplate::DISK, $failingDisk);

    $this->actingAs($this->user)->put(route('settings.profile.update'), [
        'name'  => $this->user->name,
        'email' => $this->user->email,
        'photo' => UploadedFile::fake()->image('b.png'),
    ]);

    expect($this->user->fresh()->photo_path)->toBe('users/lama.jpg');
    Storage::disk(JournalTemplate::DISK)->assertExists('users/lama.jpg');
});

it('menjawab 304 tanpa membaca berkas bila foto profil belum berubah', function () {
    Storage::fake(JournalTemplate::DISK);
    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'email' => $this->user->email, 'photo' => UploadedFile::fake()->image('a.jpg')]);
    $etag = $this->actingAs($this->user)->get(route('settings.photo'))->assertOk()->headers->get('ETag');

    $untouchedDisk = Mockery::mock(Storage::disk(JournalTemplate::DISK))->makePartial();
    $untouchedDisk->shouldNotReceive('exists', 'response', 'readStream');
    Storage::set(JournalTemplate::DISK, $untouchedDisk);

    $this->actingAs($this->user)->get(route('settings.photo'), ['If-None-Match' => $etag])
        ->assertStatus(304)
        ->assertContent('');
});

it('menolak foto profil yang bukan gambar atau terlalu besar', function () {
    Storage::fake(JournalTemplate::DISK);

    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'email' => $this->user->email, 'photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrors('photo');
    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'email' => $this->user->email, 'photo' => UploadedFile::fake()->image('a.jpg')->size(6000)])
        ->assertSessionHasErrors('photo');
});

it('hanya melayani foto profil kepada pemiliknya yang login', function () {
    Storage::fake(JournalTemplate::DISK);
    $this->actingAs($this->user)->get(route('settings.photo'))->assertNotFound();

    $this->actingAs($this->user)->put(route('settings.profile.update'), ['name' => 'X', 'email' => $this->user->email, 'photo' => UploadedFile::fake()->image('a.jpg')]);

    $this->actingAs($this->user)->get(route('settings.photo'))->assertOk();
    auth()->logout();
    $this->get(route('settings.photo'))->assertRedirect(route('login'));
});

it('meminta konfirmasi lewat link sesudah password benar, sebelum email diganti', function () {
    Mail::fake();

    $this->actingAs($this->user)->put(route('settings.profile.update'), [
        'name'           => $this->user->name,
        'email'          => 'baru@contoh.id',
        'email_password' => 'password',
    ])->assertRedirect(route('settings.profile'));

    expect($this->user->fresh()->pending_email)->toBe('baru@contoh.id');
});

it('menolak ganti email tanpa atau dengan password yang salah', function () {
    $payload = ['name' => $this->user->name, 'email' => 'baru@contoh.id'];
    $old     = $this->user->email;

    $this->actingAs($this->user)->put(route('settings.profile.update'), $payload)
        ->assertSessionHasErrors(['email_password' => 'Masukkan password Anda untuk mengganti email.']);
    $this->actingAs($this->user)->put(route('settings.profile.update'), $payload + ['email_password' => 'salah'])->assertSessionHasErrors('email_password');

    expect($this->user->fresh()->email)->toBe($old);
});

it('menolak email yang sudah dipakai akun lain', function () {
    $other = User::factory()->create();

    $this->actingAs($this->user)->put(route('settings.profile.update'), [
        'name' => $this->user->name, 'email' => $other->email, 'email_password' => 'password',
    ])->assertSessionHasErrors('email');
});

it('mengarahkan URL lama kata sandi ke halaman profil', function () {
    $this->actingAs($this->user)->get('/settings/password')->assertRedirect('/settings/profile');
});

it('mengubah password lalu kembali ke halaman profil', function () {
    $this->actingAs($this->user)->put(route('settings.password.update'), [
        'current_password'      => 'password',
        'password'              => 'kataSandiBaru123',
        'password_confirmation' => 'kataSandiBaru123',
    ])->assertRedirect(route('settings.profile'));

    expect(Hash::check('kataSandiBaru123', $this->user->fresh()->password))->toBeTrue();
});
