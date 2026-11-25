<?php

use App\Enums\RoleSlug;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Schema;

it('menampilkan notifikasi milik pengguna saja', function () {
    $user  = userWithRole(RoleSlug::Author);
    $other = userWithRole(RoleSlug::Author);

    UserNotification::create(['user_id' => $user->id, 'type' => 'role_assigned', 'title' => 'Notifikasi milik saya']);
    UserNotification::create(['user_id' => $other->id, 'type' => 'role_assigned', 'title' => 'Notifikasi orang lain']);

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Notifikasi milik saya')
        ->assertDontSee('Notifikasi orang lain');
});

it('menandai semua notifikasi pengguna sebagai dibaca', function () {
    $user  = userWithRole(RoleSlug::Author);
    $other = userWithRole(RoleSlug::Author);

    UserNotification::create(['user_id' => $user->id, 'type' => 'role_assigned', 'title' => 'Satu']);
    UserNotification::create(['user_id' => $user->id, 'type' => 'role_assigned', 'title' => 'Dua']);
    $untouched = UserNotification::create(['user_id' => $other->id, 'type' => 'role_assigned', 'title' => 'Tiga']);

    $this->actingAs($user)->post(route('notifications.read'))->assertRedirect();

    expect(UserNotification::where('user_id', $user->id)->where('is_read', false)->count())->toBe(0)
        ->and($untouched->fresh()->is_read)->toBeFalse();
});

it('memakai tabel user_notifications agar tidak bentrok dengan notifikasi bawaan Laravel', function () {
    expect(Schema::hasTable('user_notifications'))->toBeTrue()
        ->and(Schema::hasTable('notifications'))->toBeFalse();
});

it('kembali ke halaman notifikasi saat notifikasi tanpa tujuan dibuka, dan tetap menandainya dibaca', function () {
    $user         = userWithRole(RoleSlug::Author);
    $notification = UserNotification::create(['user_id' => $user->id, 'type' => 'role_assigned', 'title' => 'Tanpa tujuan']);

    $this->actingAs($user)
        ->get(route('notifications.open', $notification))
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()->is_read)->toBeTrue()
        ->and($notification->fresh()->read_at)->not->toBeNull();
});

it('menolak membuka notifikasi milik pengguna lain', function () {
    $user         = userWithRole(RoleSlug::Author);
    $other        = userWithRole(RoleSlug::Author);
    $notification = UserNotification::create(['user_id' => $other->id, 'type' => 'role_assigned', 'title' => 'Bukan milik saya']);

    $this->actingAs($user)->get(route('notifications.open', $notification))->assertForbidden();

    expect($notification->fresh()->is_read)->toBeFalse();
});
