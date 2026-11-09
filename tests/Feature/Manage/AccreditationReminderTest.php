<?php

use App\Enums\RoleSlug;
use App\Mail\NotificationMail;
use App\Models\Journal;
use App\Models\JournalAccreditation;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\NotificationLink;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    Carbon::setTestNow('2026-11-10 08:00:00');

    $this->journal = Journal::factory()->create(['name' => 'Jurnal Pengingat']);
    $this->admin   = userWithRole(RoleSlug::JournalAdmin, $this->journal);
});

afterEach(fn () => Carbon::setTestNow());

function accreditationEndingIn(Journal $journal, int $days, array $extra = []): JournalAccreditation
{
    return JournalAccreditation::factory()->for($journal)->rank(2)->create(['valid_until' => today()->addDays($days), ...$extra]);
}

function runAccreditationReminder(): void
{
    test()->artisan('accreditation:send-expiry-reminders')->assertSuccessful();
}

describe('ambang pengingat', function () {
    it('mengirim pada tiap ambang 90, 30, dan 7 hari dengan pesan yang memuat peringkat dan tanggal', function (int $days) {
        accreditationEndingIn($this->journal, $days);

        runAccreditationReminder();

        $notification = UserNotification::where('user_id', $this->admin->id)->sole();

        expect($notification->type)->toBe('accreditation_expiring')
            ->and($notification->journal_id)->toBe($this->journal->id)
            ->and($notification->message)->toContain('SINTA 2')->toContain("{$days} hari")->toContain('Jurnal Pengingat');
        Mail::assertQueued(NotificationMail::class, fn (NotificationMail $mail) => $mail->hasTo($this->admin->email));
    })->with([90, 60, 30, 7, 1]);

    it('tidak mengirim bila sisa hari masih di atas ambang terbesar', function () {
        accreditationEndingIn($this->journal, 91);

        runAccreditationReminder();

        expect(UserNotification::count())->toBe(0);
        Mail::assertNothingQueued();
    });

    it('mengirim satu pemberitahuan "sudah berakhir" setelah lewat tanggal berakhir', function () {
        accreditationEndingIn($this->journal, -1);

        runAccreditationReminder();

        $notification = UserNotification::sole();

        expect($notification->type)->toBe('accreditation_expired')
            ->and($notification->message)->toContain('tidak lagi tampil di situs publik');
    });

    it('menghitung hari dari awal hari, bukan jam saat perintah berjalan', function () {
        accreditationEndingIn($this->journal, 0);

        runAccreditationReminder();

        expect(UserNotification::sole()->type)->toBe('accreditation_expiring')
            ->and(UserNotification::sole()->message)->toContain('0 hari');
    });
});

describe('dedup dan perhitungan ulang', function () {
    it('tidak mengirim ganda saat dijalankan dua kali pada ambang yang sama', function () {
        accreditationEndingIn($this->journal, 30);

        runAccreditationReminder();
        runAccreditationReminder();

        expect(UserNotification::count())->toBe(1)
            ->and(DB::table('accreditation_reminder_logs')->count())->toBe(1);
    });

    it('mengirim ambang berikutnya saat waktu berjalan, sekali per ambang', function () {
        accreditationEndingIn($this->journal, 30);
        runAccreditationReminder();

        Carbon::setTestNow(now()->addDays(10));
        runAccreditationReminder();
        expect(UserNotification::count())->toBe(1);

        Carbon::setTestNow(now()->addDays(13));
        runAccreditationReminder();
        runAccreditationReminder();
        expect(UserNotification::count())->toBe(2);

        Carbon::setTestNow(now()->addDays(8));
        runAccreditationReminder();
        expect(UserNotification::orderBy('id')->get()->pluck('type')->all())->toBe(['accreditation_expiring', 'accreditation_expiring', 'accreditation_expired']);
    });

    it('hanya mengirim ambang terdekat bila pemeriksaan terlewat beberapa hari', function () {
        accreditationEndingIn($this->journal, 5);

        runAccreditationReminder();

        expect(UserNotification::count())->toBe(1)
            ->and(DB::table('accreditation_reminder_logs')->pluck('threshold')->all())->toBe(['7']);
    });

    it('menghitung ulang ambang saat masa berlaku diperpanjang', function () {
        $accreditation = accreditationEndingIn($this->journal, 7);
        runAccreditationReminder();

        $accreditation->update(['valid_until' => today()->addDays(30)]);
        runAccreditationReminder();

        expect(UserNotification::count())->toBe(2)
            ->and(DB::table('accreditation_reminder_logs')->orderBy('id')->pluck('threshold')->all())->toBe(['7', '30']);
    });

    it('menghormati ambang dari konfigurasi dan mematikan pengingat sebelum berakhir bila kosong', function () {
        config(['accreditation.reminder_days' => [14]]);
        accreditationEndingIn($this->journal, 20);
        runAccreditationReminder();
        expect(UserNotification::count())->toBe(0);

        Carbon::setTestNow(now()->addDays(6));
        runAccreditationReminder();
        expect(UserNotification::count())->toBe(1);

        config(['accreditation.reminder_days' => []]);
        $other = Journal::factory()->create();
        userWithRole(RoleSlug::JournalAdmin, $other);
        accreditationEndingIn($other, 3);
        runAccreditationReminder();
        expect(UserNotification::where('journal_id', $other->id)->count())->toBe(0);

        accreditationEndingIn($other, -2, ['rank' => 1]);
        runAccreditationReminder();
        expect(UserNotification::where('journal_id', $other->id)->sole()->type)->toBe('accreditation_expired');
    });
});

describe('yang dilewati', function () {
    it('melewati jurnal tidak aktif, tanpa tanggal berakhir, dan catatan yang sudah digantikan', function () {
        $pending = Journal::factory()->pending()->create();
        userWithRole(RoleSlug::JournalAdmin, $pending);
        accreditationEndingIn($pending, 7);

        $open = Journal::factory()->create();
        userWithRole(RoleSlug::JournalAdmin, $open);
        JournalAccreditation::factory()->for($open)->create(['valid_until' => null]);

        // Catatan lama hampir berakhir, tetapi sudah digantikan catatan terbaru yang masih lama berlaku
        accreditationEndingIn($this->journal, 7, ['rank' => 3, 'sk_number' => 'SK-LAMA']);
        JournalAccreditation::factory()->for($this->journal)->rank(2)->create(['sk_number' => 'SK-BARU', 'valid_until' => today()->addYears(4)]);

        runAccreditationReminder();

        expect(UserNotification::count())->toBe(0);
    });

    it('hanya mengirim ke Admin Jurnal aktif jurnal itu', function () {
        $inactive = userWithRole(RoleSlug::JournalAdmin, $this->journal);
        $inactive->update(['is_active' => false]);
        $pendingRole = userWithRole(RoleSlug::JournalAdmin, $this->journal, 'pending');
        $eic         = userWithRole(RoleSlug::Eic, $this->journal);
        $outsider    = userWithRole(RoleSlug::JournalAdmin, Journal::factory()->create());
        accreditationEndingIn($this->journal, 7);

        runAccreditationReminder();

        expect(UserNotification::pluck('user_id')->all())->toBe([$this->admin->id])
            ->and(User::whereKey([$inactive->id, $pendingRole->id, $eic->id, $outsider->id])->count())->toBe(4);
    });

    it('mengirim ke setiap Admin Jurnal aktif', function () {
        $second = userWithRole(RoleSlug::JournalAdmin, $this->journal);
        accreditationEndingIn($this->journal, 7);

        runAccreditationReminder();

        expect(UserNotification::pluck('user_id')->sort()->values()->all())->toBe(collect([$this->admin->id, $second->id])->sort()->values()->all());
    });
});

describe('tautan notifikasi', function () {
    it('menaut ke isian akreditasi di Atur Jurnal hanya bagi Admin Jurnal yang berhak', function () {
        accreditationEndingIn($this->journal, 7);
        runAccreditationReminder();
        $notification = UserNotification::sole();

        expect(NotificationLink::for($notification, $this->admin))->toBe(route('journal.manage.settings.edit', $this->journal).'#akreditasi')
            ->and(NotificationLink::for($notification, userWithRole(RoleSlug::Author, $this->journal)))->toBeNull();
    });
});

describe('status akreditasi', function () {
    it('menurunkan status dari catatan', function () {
        $status = fn (array $state) => JournalAccreditation::factory()->for($this->journal)->make($state)->status();

        expect($status(['valid_until' => today()->addDays(200)]))->toBe('valid')
            ->and($status(['valid_until' => today()->addDays(90)]))->toBe('expiring')
            ->and($status(['valid_until' => today()->addDays(91)]))->toBe('valid')
            ->and($status(['valid_until' => today()->subDay()]))->toBe('expired')
            ->and($status(['sk_number' => null, 'valid_until' => null]))->toBe('incomplete')
            ->and($status(['sk_number' => '', 'valid_until' => today()->addYears(2)]))->toBe('incomplete');
    });
});

describe('Admin Sistem dan Atur Jurnal', function () {
    beforeEach(function () {
        $this->sysadmin = userWithRole(RoleSlug::SystemAdmin);

        $this->soon       = Journal::factory()->create(['name' => 'Jurnal Segera']);
        $this->ended      = Journal::factory()->create(['name' => 'Jurnal Berakhir']);
        $this->incomplete = Journal::factory()->create(['name' => 'Jurnal Belum Lengkap']);
        $this->healthy    = Journal::factory()->create(['name' => 'Jurnal Sehat']);
        $this->none       = Journal::factory()->create(['name' => 'Jurnal Tanpa Akreditasi']);

        accreditationEndingIn($this->soon, 20);
        JournalAccreditation::factory()->for($this->ended)->expired()->create();
        JournalAccreditation::factory()->for($this->incomplete)->create(['sk_number' => null, 'valid_until' => null]);
        JournalAccreditation::factory()->for($this->healthy)->create();
    });

    it('menandai status pada kolom akreditasi daftar jurnal', function () {
        $this->actingAs($this->sysadmin)->get(route('admin.journals.index'))
            ->assertOk()
            ->assertSee('Akreditasi: Segera berakhir')
            ->assertSee('Akreditasi: Berakhir')
            ->assertSee('Akreditasi: Perlu dilengkapi');
    });

    it('menyaring daftar menurut status akreditasi dan menampilkan chip', function (string $status, string $visible, array $hidden) {
        $response = $this->actingAs($this->sysadmin)->get(route('admin.journals.index', ['accreditation_status' => $status]))
            ->assertOk()
            ->assertSee($visible);

        foreach ($hidden as $name) {
            $response->assertDontSee($name);
        }
    })->with([
        'segera berakhir'  => ['expiring', 'Jurnal Segera', ['Jurnal Berakhir', 'Jurnal Belum Lengkap', 'Jurnal Sehat', 'Jurnal Tanpa Akreditasi']],
        'berakhir'         => ['expired', 'Jurnal Berakhir', ['Jurnal Segera', 'Jurnal Belum Lengkap', 'Jurnal Sehat', 'Jurnal Tanpa Akreditasi']],
        'perlu dilengkapi' => ['incomplete', 'Jurnal Belum Lengkap', ['Jurnal Segera', 'Jurnal Berakhir', 'Jurnal Sehat', 'Jurnal Tanpa Akreditasi']],
    ]);

    it('hanya menilai catatan terbaru saat menyaring', function () {
        // Catatan lama sudah berakhir, tetapi sudah digantikan catatan terbaru yang sehat
        JournalAccreditation::factory()->for($this->healthy)->expired()->create(['sk_number' => 'SK-LAMA']);
        JournalAccreditation::factory()->for($this->healthy)->create(['sk_number' => 'SK-TERBARU']);

        $this->actingAs($this->sysadmin)->get(route('admin.journals.index', ['accreditation_status' => 'expired']))
            ->assertSee('Jurnal Berakhir')
            ->assertDontSee('Jurnal Sehat');
    });

    it('menampilkan peringatan di atas Atur Jurnal untuk ketiga kondisi, tidak untuk yang sehat', function () {
        $page = fn (Journal $journal) => $this->actingAs(userWithRole(RoleSlug::JournalAdmin, $journal))->get(route('journal.manage.settings.edit', $journal));

        $page($this->soon)->assertSee('Akreditasi segera berakhir')->assertSee('href="#akreditasi"', false);
        $page($this->ended)->assertSee('Akreditasi sudah berakhir');
        $page($this->incomplete)->assertSee('Data akreditasi perlu dilengkapi');
        $page($this->healthy)->assertDontSee('Akreditasi segera berakhir')->assertDontSee('Akreditasi sudah berakhir')->assertDontSee('perlu dilengkapi');
        $page($this->none)->assertDontSee('Akreditasi segera berakhir')->assertDontSee('perlu dilengkapi');
    });
});
