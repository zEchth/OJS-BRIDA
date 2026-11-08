<?php

use App\Models\Journal;
use App\Models\User;
use App\Models\UserNotification;

it('menyimpan notifikasi tanpa naskah yang menautkan ke jurnal', function () {
    $journal = Journal::factory()->create();
    $user    = User::factory()->create();

    $notification = UserNotification::create([
        'user_id' => $user->id, 'journal_id' => $journal->id, 'type' => 'role_requested', 'title' => 'Permintaan',
    ]);

    expect($notification->fresh()->journal->is($journal))->toBeTrue();
});

it('ikut terhapus bersama jurnalnya', function () {
    $journal = Journal::factory()->create();
    $user    = User::factory()->create();

    UserNotification::create(['user_id' => $user->id, 'journal_id' => $journal->id, 'type' => 'role_requested', 'title' => 'x']);
    $journal->delete();

    $this->assertDatabaseMissing('user_notifications', ['user_id' => $user->id, 'type' => 'role_requested']);
});
