<?php

use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\JournalController as AdminJournalController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\SiteContactController as AdminSiteContactController;
use App\Http\Controllers\Admin\SitePageController as AdminSitePageController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\PrivacyConsentController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Author\ContributorController;
use App\Http\Controllers\Author\CopyeditController as AuthorCopyeditController;
use App\Http\Controllers\Author\MySubmissionController;
use App\Http\Controllers\Author\ProofController as AuthorProofController;
use App\Http\Controllers\Author\ResubmissionController;
use App\Http\Controllers\Author\RevisionController;
use App\Http\Controllers\Author\SubmissionFileController;
use App\Http\Controllers\Author\SubmissionWizardController;
use App\Http\Controllers\ContextController;
use App\Http\Controllers\CopyEditor\TaskController as CopyEditorTaskController;
use App\Http\Controllers\CrossrefSettingsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Editorial\AssignedSubmissionController;
use App\Http\Controllers\Editorial\CopyeditingController;
use App\Http\Controllers\Editorial\DeadlineExtensionController;
use App\Http\Controllers\Editorial\DecisionController;
use App\Http\Controllers\Editorial\IssueController;
use App\Http\Controllers\Editorial\IssueCoverController;
use App\Http\Controllers\Editorial\ProductionController;
use App\Http\Controllers\Editorial\ScreeningController;
use App\Http\Controllers\Editorial\SectionEditorController;
use App\Http\Controllers\Editorial\SubmissionController as EditorialSubmissionController;
use App\Http\Controllers\EmailChangeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JournalArchiveController;
use App\Http\Controllers\Manage\AcceptedSubmissionController;
use App\Http\Controllers\Manage\AnnouncementController as ManageAnnouncementController;
use App\Http\Controllers\Manage\CoverController;
use App\Http\Controllers\Manage\DeadlineController;
use App\Http\Controllers\Manage\EditorAssignmentController;
use App\Http\Controllers\Manage\EditorialTeamController as ManageEditorialTeamController;
use App\Http\Controllers\Manage\JournalLinkController;
use App\Http\Controllers\Manage\JournalSettingsController;
use App\Http\Controllers\Manage\ManuscriptTypeController;
use App\Http\Controllers\Manage\MemberController;
use App\Http\Controllers\Manage\PageController;
use App\Http\Controllers\Manage\PublicationFlowController;
use App\Http\Controllers\Manage\RequirementController;
use App\Http\Controllers\Manage\SectionController;
use App\Http\Controllers\Manage\StructureController;
use App\Http\Controllers\Manage\TemplateController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\Reviewer\InvitationController;
use App\Http\Controllers\Reviewer\ReviewAttachmentController;
use App\Http\Controllers\Reviewer\ReviewController;
use App\Http\Controllers\RoleRegistrationController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Site\AnnouncementController as SiteAnnouncementController;
use App\Http\Controllers\Site\EditorialTeamController as SiteEditorialTeamController;
use App\Http\Controllers\Site\FileController;
use App\Http\Controllers\Site\JournalPageController;
use App\Http\Controllers\Site\SitePageController;
use App\Models\Journal;
use App\Services\ArticleCitation;
use App\Services\PublicCatalog;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------
// Publik
// ---------------------------------------------------------------
Route::get('/', HomeController::class)->name('home');
Route::get('/cari', [PortalController::class, 'index'])->name('portal');

// Halaman portal (Tentang, Legalitas, Akreditasi, Kebijakan Privasi); isi diatur Admin Sistem
Route::get('/tentang', [SitePageController::class, 'show'])->defaults('slug', 'tentang')->name('site.tentang');
Route::get('/legalitas', [SitePageController::class, 'show'])->defaults('slug', 'legalitas')->name('site.legalitas');
Route::get('/akreditasi', [SitePageController::class, 'show'])->defaults('slug', 'akreditasi')->name('site.akreditasi');
Route::get('/kebijakan-privasi', [SitePageController::class, 'show'])->defaults('slug', 'kebijakan-privasi')->name('site.privacy');
Route::get('/media/{file}', [SitePageController::class, 'media'])
    ->where('file', '[A-Za-z0-9\-]+\.(jpg|jpeg|png|webp)')
    ->name('site.media');

// ---------------------------------------------------------------
// Auth
// ---------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'store'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Verifikasi email (tanpa middleware verified/privacy agar tidak berputar).
// Tautan ditandatangani relatif lalu digabung dengan APP_URL, sehingga host tautan tidak bisa
// diarahkan lewat header Host permintaan.
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed:relative', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

// Persetujuan Kebijakan Privasi (tanpa middleware privacy agar tidak berputar)
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/privacy-consent', [PrivacyConsentController::class, 'show'])->name('privacy.consent');
    Route::post('/privacy-consent', [PrivacyConsentController::class, 'store'])->name('privacy.consent.store');
});

// ---------------------------------------------------------------
// Area login (global): "context" membagikan peran aktif dan menu sidebar ke view
// ---------------------------------------------------------------
Route::middleware(['auth', 'active', 'verified', 'privacy', 'context'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/context', [ContextController::class, 'update'])->name('context.update');

    // Notifikasi
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read-one');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');

    // Wizard Kirim Naskah (Author). Kelayakan jurnal diperiksa di request, kepemilikan naskah lewat Policy.
    Route::prefix('submissions')->name('wizard.')->group(function () {
        Route::get('/new', [SubmissionWizardController::class, 'create'])->name('create');
        Route::post('/', [SubmissionWizardController::class, 'store'])->middleware('throttle:author-uploads')->name('store');
        Route::get('/{submission}/start', [SubmissionWizardController::class, 'edit'])->name('edit');
        Route::put('/{submission}/start', [SubmissionWizardController::class, 'update'])->name('update');
        Route::get('/{submission}/requirements', [SubmissionWizardController::class, 'requirements'])->name('requirements');
        Route::post('/{submission}/requirements', [SubmissionWizardController::class, 'agreeRequirements'])->name('requirements.agree');
        Route::get('/{submission}/upload', [SubmissionWizardController::class, 'upload'])->name('upload');
        Route::get('/{submission}/metadata', [SubmissionWizardController::class, 'metadata'])->name('metadata');
        Route::put('/{submission}/metadata', [SubmissionWizardController::class, 'updateMetadata'])->name('metadata.update');
        Route::get('/{submission}/confirm', [SubmissionWizardController::class, 'confirm'])->name('confirm');
        Route::post('/{submission}/submit', [SubmissionWizardController::class, 'submit'])->name('submit');
        Route::get('/{submission}/done', [SubmissionWizardController::class, 'done'])->name('done');

        // Penulis: {contributor} di-scope ke relasi contributors() milik {submission}
        Route::post('/{submission}/contributors', [ContributorController::class, 'store'])->name('contributors.store');
        Route::put('/{submission}/contributors/{contributor}', [ContributorController::class, 'update'])->scopeBindings()->name('contributors.update');
        Route::delete('/{submission}/contributors/{contributor}', [ContributorController::class, 'destroy'])->scopeBindings()->name('contributors.destroy');
        Route::post('/{submission}/contributors/{contributor}/move', [ContributorController::class, 'move'])->scopeBindings()->name('contributors.move');
        Route::post('/{submission}/contributors/{contributor}/corresponding', [ContributorController::class, 'markCorresponding'])->scopeBindings()->name('contributors.corresponding');

        // Berkas naskah: {file} di-scope ke relasi files() milik {submission}
        Route::post('/{submission}/files/manuscript', [SubmissionFileController::class, 'storeManuscript'])->middleware('throttle:author-uploads')->name('files.manuscript');
        Route::post('/{submission}/files/supplementary', [SubmissionFileController::class, 'storeSupplementary'])->middleware('throttle:author-uploads')->name('files.supplementary');
        Route::delete('/{submission}/files/{file}', [SubmissionFileController::class, 'destroy'])->scopeBindings()->name('files.destroy');
    });

    // Naskah Saya. Didaftarkan setelah grup wizard agar /submissions/new tidak tertangkap {submission}.
    Route::get('/submissions', [MySubmissionController::class, 'index'])->name('submissions.index');
    Route::get('/submissions/{submission}', [MySubmissionController::class, 'show'])->name('submissions.show');
    Route::delete('/submissions/{submission}', [MySubmissionController::class, 'destroy'])->name('submissions.destroy');
    Route::post('/submissions/{submission}/withdraw', [MySubmissionController::class, 'withdraw'])->name('submissions.withdraw');
    Route::post('/submissions/{submission}/revision/files/{kind}', [RevisionController::class, 'storeFile'])->whereIn('kind', ['manuscript', 'supplementary', 'tracked_changes'])->middleware('throttle:author-uploads')->name('revision.files.store');
    Route::delete('/submissions/{submission}/revision/files/{file}', [RevisionController::class, 'destroyFile'])->scopeBindings()->name('revision.files.destroy');
    Route::post('/submissions/{submission}/revision/submit', [RevisionController::class, 'submit'])->name('revision.submit');
    // Perbaikan berkas dan kirim ulang naskah yang dikembalikan pada screening
    Route::post('/submissions/{submission}/fix/manuscript', [ResubmissionController::class, 'storeManuscript'])->middleware('throttle:author-uploads')->name('submissions.fix.manuscript');
    Route::post('/submissions/{submission}/fix/supplementary', [ResubmissionController::class, 'storeSupplementary'])->middleware('throttle:author-uploads')->name('submissions.fix.supplementary');
    Route::delete('/submissions/{submission}/fix/files/{file}', [ResubmissionController::class, 'destroyFile'])->scopeBindings()->name('submissions.fix.files.destroy');
    Route::post('/submissions/{submission}/fix/resubmit', [ResubmissionController::class, 'submit'])->name('submissions.fix.resubmit');
    Route::get('/submissions/{submission}/decision-files/{file}', [MySubmissionController::class, 'downloadDecisionFile'])->withoutScopedBindings()->name('submissions.decision-files.download');

    // Hasil copyediting: jawaban author dan unduhan hasil sunting yang sudah dikirim kepadanya
    Route::post('/submissions/{submission}/copyedit/respond', [AuthorCopyeditController::class, 'respond'])->name('submissions.copyedit.respond');
    Route::get('/submissions/{submission}/copyedit-files/{file}', [AuthorCopyeditController::class, 'download'])->scopeBindings()->name('submissions.copyedit-files.download');

    // Pemeriksaan galley final: jawaban author dan unduhan galley yang dikirim kepadanya
    Route::post('/submissions/{submission}/proof/respond', [AuthorProofController::class, 'respond'])->name('submissions.proof.respond');
    Route::get('/submissions/{submission}/proof-files/{productionFile}', [AuthorProofController::class, 'download'])->scopeBindings()->name('submissions.proof-files.download');

    // Unduh berkas naskah milik sendiri (juga dipakai Naskah Saya)
    Route::get('/submissions/{submission}/files/{file}', [SubmissionFileController::class, 'download'])
        ->scopeBindings()
        ->name('submissions.files.download');

    // Pengaturan akun
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::redirect('/', '/settings/profile');

        Route::get('/profile', [SettingsController::class, 'profile'])->name('profile');
        Route::put('/profile', [SettingsController::class, 'updateProfile'])->name('profile.update');
        Route::get('/photo', [SettingsController::class, 'photo'])->name('photo');

        Route::get('/email/confirm/{hash}', [EmailChangeController::class, 'confirm'])->name('email.confirm');
        Route::post('/email/resend', [EmailChangeController::class, 'resend'])->middleware('throttle:3,10')->name('email.resend');
        Route::delete('/email/pending', [EmailChangeController::class, 'cancel'])->name('email.cancel');

        Route::get('/password', fn () => redirect()->route('settings.profile'));
        Route::put('/password', [SettingsController::class, 'updatePassword'])->name('password.update');

        Route::get('/roles', [RoleRegistrationController::class, 'index'])->name('roles');
        Route::post('/roles', [RoleRegistrationController::class, 'store'])->name('roles.store');
    });
});

// ---------------------------------------------------------------
// Admin Sistem (global, tidak terikat jurnal)
// ---------------------------------------------------------------
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'verified', 'privacy', 'context', 'role:system_admin'])
    ->group(function () {
        Route::get('/', fn () => redirect()->route('dashboard'))->name('index');

        // Jurnal
        Route::resource('journals', AdminJournalController::class)->except(['edit', 'destroy']);
        Route::patch('journals/{journal}/status', [AdminJournalController::class, 'updateStatus'])->name('journals.status');
        Route::post('journals/{journal}/staff', [AssignmentController::class, 'storeForJournal'])->name('journals.staff.store');

        // Pengguna
        Route::get('users/suggest', [AdminUserController::class, 'suggest'])->name('users.suggest');
        Route::resource('users', AdminUserController::class)->except(['create', 'edit', 'destroy']);
        Route::post('users/{user}/reset-link', [AdminUserController::class, 'sendResetLink'])->name('users.reset-link');
        Route::post('users/{user}/assignments', [AssignmentController::class, 'storeForUser'])->name('users.assignments.store');

        // Penugasan peran
        Route::post('assignments/{assignment}/approve', [AssignmentController::class, 'approve'])->name('assignments.approve');
        Route::post('assignments/{assignment}/reject', [AssignmentController::class, 'reject'])->name('assignments.reject');
        Route::patch('assignments/{assignment}/toggle', [AssignmentController::class, 'toggle'])->name('assignments.toggle');
        Route::delete('assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');

        // Halaman portal (Tentang, Legalitas, Akreditasi)
        Route::post('site-pages/image', [AdminSitePageController::class, 'image'])->name('site-pages.image');
        Route::get('site-pages', [AdminSitePageController::class, 'index'])->name('site-pages.index');
        Route::get('site-pages/{sitePage}', [AdminSitePageController::class, 'show'])->name('site-pages.show');
        Route::put('site-pages/{sitePage}', [AdminSitePageController::class, 'update'])->name('site-pages.update');
        Route::put('site-contact', [AdminSiteContactController::class, 'update'])->name('site-contact.update');

        // Ringkasan peran
        Route::get('roles', [AdminRoleController::class, 'index'])->name('roles.index');
    });

// ---------------------------------------------------------------
// Terikat jurnal: /j/{slug-jurnal}/...
// ---------------------------------------------------------------
// scopeBindings: setiap model anak ({section}, {type}, {page}, ...) di-resolve lewat relasi
// jurnal di URL, sehingga ID milik jurnal lain menghasilkan 404 tanpa cek manual di controller.
Route::prefix('j/{journal:slug}')
    ->name('journal.')
    ->scopeBindings()
    ->group(function () {

        // Publik (hanya jurnal aktif)
        Route::get('/', function (Journal $journal) {
            $catalog     = app(PublicCatalog::class);
            $latestIssue = $catalog->latestIssue($journal);

            return view('public.journal-home', [
                'journal'       => $journal,
                'latestIssue'   => $latestIssue,
                'issueArticles' => $latestIssue ? $catalog->issueArticles($latestIssue) : collect(),
            ]);
        })->middleware('journal')->name('home');

        Route::get('arsip', [JournalArchiveController::class, 'index'])
            ->middleware('journal')
            ->name('archive');

        Route::get('edisi/{issue}', [JournalArchiveController::class, 'show'])
            ->middleware('journal')
            ->name('issue');

        Route::get('edisi/{issue}/sampul', [FileController::class, 'issueCover'])
            ->middleware('journal')
            ->name('issue.cover');

        Route::get('artikel/{article}', [ArticleController::class, 'show'])
            ->whereNumber('article')
            ->middleware('journal')
            ->name('article');

        Route::get('artikel/{article}/unduh/{galley}', [ArticleController::class, 'download'])
            ->whereNumber(['article', 'galley'])
            ->middleware('journal')
            ->name('article.download');

        Route::get('artikel/{article}/kutip/{format}', [ArticleController::class, 'cite'])
            ->whereNumber('article')
            ->whereIn('format', ArticleCitation::DOWNLOAD_FORMATS)
            ->middleware('journal')
            ->name('article.cite');

        Route::get('p/{slug}', [JournalPageController::class, 'show'])
            ->middleware('journal')
            ->name('page');

        Route::get('tim-editorial', [SiteEditorialTeamController::class, 'show'])
            ->middleware('journal')
            ->name('team');

        Route::get('tim-editorial/{editorialMember}/foto', [SiteEditorialTeamController::class, 'photo'])
            ->whereNumber('editorialMember')
            ->middleware('journal:any')
            ->name('team.photo');

        Route::get('pengumuman', [SiteAnnouncementController::class, 'index'])
            ->middleware('journal')
            ->name('announcements.index');

        Route::get('pengumuman/{announcement:slug}', [SiteAnnouncementController::class, 'show'])
            ->middleware('journal')
            ->name('announcements.show');

        Route::get('pengumuman/{announcement:slug}/sampul', [SiteAnnouncementController::class, 'cover'])
            ->middleware('journal')
            ->name('announcements.cover');

        Route::get('sampul', [FileController::class, 'cover'])
            ->middleware('journal')
            ->name('cover');

        Route::get('media/{file}', [FileController::class, 'media'])
            ->where('file', '[A-Za-z0-9\-]+\.(jpg|jpeg|png|webp)')
            ->middleware('journal:any')
            ->name('media');

        Route::get('tautan/{link}/logo', [FileController::class, 'link'])
            ->whereNumber('link')
            ->middleware('journal:any')
            ->name('link.image');

        Route::get('template/{template}', [FileController::class, 'template'])
            ->middleware('journal')
            ->name('template.download');

        // Admin Jurnal + Admin Sistem (boleh untuk jurnal yang belum aktif agar bisa dikonfigurasi)
        Route::prefix('manage')
            ->name('manage.')
            ->middleware(['journal:any', 'auth', 'active', 'verified', 'privacy', 'context', 'role:journal_admin,system_admin'])
            ->group(function () {
                Route::get('/', fn (Journal $journal) => redirect()->route('dashboard'))->name('index');

                // Pengaturan jurnal
                Route::get('settings', [JournalSettingsController::class, 'edit'])->name('settings.edit');
                Route::put('settings', [JournalSettingsController::class, 'update'])->name('settings.update');

                // Crossref dan prefix DOI (tab Atur Jurnal)
                Route::get('crossref', [CrossrefSettingsController::class, 'edit'])->name('crossref.edit');
                Route::put('crossref', [CrossrefSettingsController::class, 'update'])->name('crossref.update');

                // Seksi dan jenis naskah
                Route::get('structure', [StructureController::class, 'index'])->name('structure');

                Route::post('sections', [SectionController::class, 'store'])->name('sections.store');
                Route::put('sections/{section}', [SectionController::class, 'update'])->name('sections.update');
                Route::delete('sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
                Route::post('sections/{section}/editors', [SectionController::class, 'addEditor'])->name('sections.editors.store');
                Route::delete('sections/{section}/editors/{editor}', [SectionController::class, 'removeEditor'])->name('sections.editors.destroy');

                Route::post('types', [ManuscriptTypeController::class, 'store'])->name('types.store');
                Route::put('types/{type}', [ManuscriptTypeController::class, 'update'])->name('types.update');
                Route::delete('types/{type}', [ManuscriptTypeController::class, 'destroy'])->name('types.destroy');

                // Tenggat tahap
                Route::get('deadlines', [DeadlineController::class, 'edit'])->name('deadlines.edit');
                Route::put('deadlines', [DeadlineController::class, 'update'])->name('deadlines.update');

                // Pengguna dan peran di jurnal ini
                Route::get('members', [MemberController::class, 'index'])->name('members.index');
                Route::post('members', [MemberController::class, 'store'])->name('members.store');
                Route::post('members/{assignment}/approve', [MemberController::class, 'approve'])->name('members.approve');
                Route::post('members/{assignment}/reject', [MemberController::class, 'reject'])->name('members.reject');
                Route::patch('members/{assignment}/toggle', [MemberController::class, 'toggle'])->name('members.toggle');
                Route::delete('members/{assignment}', [MemberController::class, 'destroy'])->name('members.destroy');

                // Naskah diterima (belum terbit): Admin Jurnal hanya bisa menghentikan, tanpa membuka isi
                Route::get('accepted', [AcceptedSubmissionController::class, 'index'])->name('accepted.index');
                Route::get('editors', [EditorAssignmentController::class, 'index'])->name('editors.index');
                Route::post('editors/{submission}', [EditorAssignmentController::class, 'update'])->name('editors.update');
                Route::post('accepted/{submission}/terminate', [AcceptedSubmissionController::class, 'terminate'])->name('accepted.terminate');

                // Halaman jurnal (Quick Menu)
                Route::get('pages', [PageController::class, 'index'])->name('pages.index');
                Route::post('pages', [PageController::class, 'store'])->name('pages.store');
                Route::post('pages/image', [PageController::class, 'image'])->name('pages.image');
                Route::post('pages/defaults', [PageController::class, 'defaults'])->name('pages.defaults');
                Route::put('pages/{page}', [PageController::class, 'update'])->name('pages.update');
                Route::post('pages/{page}/move', [PageController::class, 'move'])->name('pages.move');
                Route::delete('pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');

                // Tim editorial
                Route::get('team', [ManageEditorialTeamController::class, 'index'])->name('team.index');
                Route::put('team/intro', [ManageEditorialTeamController::class, 'updateIntro'])->name('team.intro.update');
                Route::post('team/roles', [ManageEditorialTeamController::class, 'storeRole'])->name('team.roles.store');
                Route::put('team/roles/{editorialRole}', [ManageEditorialTeamController::class, 'updateRole'])->name('team.roles.update');
                Route::post('team/roles/{editorialRole}/move', [ManageEditorialTeamController::class, 'moveRole'])->name('team.roles.move');
                Route::delete('team/roles/{editorialRole}', [ManageEditorialTeamController::class, 'destroyRole'])->name('team.roles.destroy');
                Route::post('team/members', [ManageEditorialTeamController::class, 'storeMember'])->name('team.members.store');
                Route::put('team/members/{editorialMember}', [ManageEditorialTeamController::class, 'updateMember'])->name('team.members.update');
                Route::post('team/members/{editorialMember}/move', [ManageEditorialTeamController::class, 'moveMember'])->name('team.members.move');
                Route::delete('team/members/{editorialMember}', [ManageEditorialTeamController::class, 'destroyMember'])->name('team.members.destroy');

                // Alur publikasi
                Route::get('flow', [PublicationFlowController::class, 'edit'])->name('flow.edit');
                Route::put('flow', [PublicationFlowController::class, 'update'])->name('flow.update');
                Route::post('flow/reset', [PublicationFlowController::class, 'reset'])->name('flow.reset');

                // Pengumuman
                Route::get('announcements', [ManageAnnouncementController::class, 'index'])->name('announcements.index');
                Route::post('announcements', [ManageAnnouncementController::class, 'store'])->name('announcements.store');
                Route::put('announcements/{announcement}', [ManageAnnouncementController::class, 'update'])->name('announcements.update');
                Route::delete('announcements/{announcement}', [ManageAnnouncementController::class, 'destroy'])->name('announcements.destroy');

                // Persyaratan pengiriman
                Route::get('requirements', [RequirementController::class, 'index'])->name('requirements.index');
                Route::post('requirements', [RequirementController::class, 'store'])->name('requirements.store');
                Route::get('requirements/{requirement}/edit', [RequirementController::class, 'edit'])->name('requirements.edit');
                Route::put('requirements/{requirement}', [RequirementController::class, 'update'])->name('requirements.update');
                Route::post('requirements/{requirement}/move', [RequirementController::class, 'move'])->name('requirements.move');
                Route::delete('requirements/{requirement}', [RequirementController::class, 'destroy'])->name('requirements.destroy');

                // Template manuskrip
                Route::get('templates', [TemplateController::class, 'index'])->name('templates.index');
                Route::post('templates', [TemplateController::class, 'store'])->name('templates.store');
                Route::get('templates/{template}/edit', [TemplateController::class, 'edit'])->name('templates.edit');
                Route::put('templates/{template}', [TemplateController::class, 'update'])->name('templates.update');
                Route::delete('templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');
                Route::get('templates/{template}/download', [TemplateController::class, 'download'])->name('templates.download');

                // Tautan sidebar (Diindeks oleh dan Tools)
                Route::get('links', [JournalLinkController::class, 'index'])->name('links.index');
                Route::post('links', [JournalLinkController::class, 'store'])->name('links.store');
                Route::put('links/{link}', [JournalLinkController::class, 'update'])->name('links.update');
                Route::post('links/{link}/move', [JournalLinkController::class, 'move'])->name('links.move');
                Route::delete('links/{link}', [JournalLinkController::class, 'destroy'])->name('links.destroy');

                // Sampul jurnal
                Route::get('cover', [CoverController::class, 'edit'])->name('cover.edit');
                Route::post('cover', [CoverController::class, 'update'])->name('cover.update');
                Route::delete('cover', [CoverController::class, 'destroy'])->name('cover.destroy');
            });

        // Editorial (EIC, Section Editor, Admin Jurnal)
        Route::prefix('editorial')
            ->name('editorial.')
            ->middleware(['journal', 'auth', 'active', 'verified', 'privacy', 'context', 'role:eic,section_editor,journal_admin'])
            ->group(function () {
                Route::get('/', fn (Journal $journal) => 'Area Editorial: '.e($journal->name))->name('index');

                // EIC
                Route::middleware('role:eic')->group(function () {
                    Route::get('screening', [ScreeningController::class, 'index'])->name('screening');
                    Route::get('submissions', [EditorialSubmissionController::class, 'index'])->name('submissions.index');
                    Route::get('submissions/{submission}', [EditorialSubmissionController::class, 'show'])->name('submissions.show');
                    Route::get('submissions/{submission}/reviews/{review}/files/{file}', [EditorialSubmissionController::class, 'downloadReviewFile'])->name('submissions.reviews.files.download');
                    Route::post('submissions/{submission}/send-to-review', [EditorialSubmissionController::class, 'sendToReview'])->name('submissions.send-to-review');
                    Route::get('decisions', [DecisionController::class, 'index'])->name('decisions');
                    Route::get('issues', [IssueController::class, 'index'])->name('issues.index');
                    Route::post('issues', [IssueController::class, 'store'])->name('issues.store');
                    Route::get('issues/{issue}', [IssueController::class, 'show'])->name('issues.show');
                    Route::post('issues/{issue}/schedule', [IssueController::class, 'schedule'])->name('issues.schedule');
                    Route::post('issues/{issue}/publish', [IssueController::class, 'publish'])->name('issues.publish');
                    Route::post('issues/{issue}/unschedule', [IssueController::class, 'unschedule'])->name('issues.unschedule');
                    Route::post('issues/{issue}/articles', [IssueController::class, 'addArticle'])->name('issues.articles.store');
                    Route::put('issues/{issue}/pages', [IssueController::class, 'updatePages'])->name('issues.pages.update');
                    Route::delete('issues/{issue}/articles/{article}', [IssueController::class, 'removeArticle'])->scopeBindings()->name('issues.articles.destroy');
                    Route::post('issues/{issue}/articles/{article}/move', [IssueController::class, 'moveArticle'])->scopeBindings()->name('issues.articles.move');
                    Route::put('issues/{issue}', [IssueController::class, 'update'])->name('issues.update');
                    Route::post('issues/{issue}/archive', [IssueController::class, 'archive'])->name('issues.archive');
                    Route::post('issues/{issue}/restore', [IssueController::class, 'restore'])->name('issues.restore');
                    Route::post('issues/{issue}/cover', [IssueCoverController::class, 'update'])->name('issues.cover.update');
                    Route::delete('issues/{issue}/cover', [IssueCoverController::class, 'destroy'])->name('issues.cover.destroy');
                    Route::post('submissions/{submission}/decision', [EditorialSubmissionController::class, 'decide'])->name('submissions.decide');
                    Route::post('submissions/{submission}/section-editor', [SectionEditorController::class, 'update'])->name('submissions.section-editor');
                    Route::post('submissions/{submission}/terminate', [EditorialSubmissionController::class, 'terminate'])->name('submissions.terminate');
                    Route::post('submissions/{submission}/return-for-fix', [EditorialSubmissionController::class, 'returnForFix'])->name('submissions.return-for-fix');
                    Route::post('submissions/{submission}/desk-reject', [EditorialSubmissionController::class, 'deskReject'])->name('submissions.desk-reject');
                    Route::get('submissions/{submission}/files/{file}', [EditorialSubmissionController::class, 'downloadFile'])->name('submissions.files.download');
                });

                // Copyediting: EIC (seluruh jurnal) dan Section Editor (naskah yang ditugaskan)
                Route::middleware('role:eic,section_editor')->prefix('copyediting')->name('copyediting.')->group(function () {
                    Route::get('/', [CopyeditingController::class, 'index'])->name('index');
                    Route::post('{submission}/assign', [CopyeditingController::class, 'assign'])->name('assign');
                    Route::post('{submission}/close', [CopyeditingController::class, 'close'])->name('close');
                    Route::get('{submission}/files/{file}', [CopyeditingController::class, 'downloadFile'])->name('files.download');
                });

                // Perpanjangan tenggat: EIC (seluruh jurnal) dan Section Editor (naskah yang ditugaskan)
                Route::middleware('role:eic,section_editor')->post('deadlines/{submission}/extend', [DeadlineExtensionController::class, 'store'])->name('deadlines.extend');

                // Produksi: galley PDF dan metadata artikel (EIC dan Section Editor yang bertugas)
                Route::middleware('role:eic,section_editor')->prefix('production')->name('production.')->group(function () {
                    Route::post('{submission}/galleys', [ProductionController::class, 'storeGalley'])->name('galleys.store');
                    Route::delete('{submission}/galleys/{productionFile}', [ProductionController::class, 'destroyGalley'])->scopeBindings()->name('galleys.destroy');
                    Route::get('{submission}/galleys/{productionFile}', [ProductionController::class, 'downloadGalley'])->scopeBindings()->name('galleys.download');
                    Route::post('{submission}/proof', [ProductionController::class, 'sendProof'])->name('proof.send');
                    Route::put('{submission}/metadata', [ProductionController::class, 'updateMetadata'])->name('metadata.update');
                    Route::post('{submission}/doi', [ProductionController::class, 'generateDoi'])->name('doi.generate');
                    Route::get('{submission}/crossref-xml', [ProductionController::class, 'crossrefXml'])->name('crossref-xml');
                    Route::post('{submission}/doi/register', [ProductionController::class, 'registerDoi'])->name('doi.register');
                });

                // Section Editor
                Route::middleware('role:section_editor')->prefix('assigned')->name('assigned.')->group(function () {
                    Route::get('/', [AssignedSubmissionController::class, 'index'])->name('index');
                    Route::get('{submission}', [AssignedSubmissionController::class, 'show'])->name('show');
                    Route::get('{submission}/files/{file}', [AssignedSubmissionController::class, 'downloadFile'])->name('files.download');
                    Route::post('{submission}/files/{file}/hide', [AssignedSubmissionController::class, 'hideFromReviewers'])->name('files.hide');
                    Route::get('{submission}/reviewers/candidates', [AssignedSubmissionController::class, 'reviewerCandidates'])->name('reviewers.candidates');
                    Route::post('{submission}/reviewers', [AssignedSubmissionController::class, 'invite'])->name('reviewers.invite');
                    Route::get('{submission}/reviews/{review}/files/{file}', [AssignedSubmissionController::class, 'downloadReviewFile'])->name('reviews.files.download');
                    Route::post('{submission}/reviews/{review}/cancel', [AssignedSubmissionController::class, 'cancelReview'])->name('reviews.cancel');
                    Route::post('{submission}/revision-check', [AssignedSubmissionController::class, 'checkRevision'])->name('revision-check');
                    Route::post('{submission}/recommendation', [AssignedSubmissionController::class, 'recommend'])->name('recommendation.store');
                });
            });

        // Reviewer
        Route::prefix('review')
            ->name('review.')
            ->middleware(['journal', 'auth', 'active', 'verified', 'privacy', 'context', 'role:reviewer'])
            ->group(function () {
                Route::get('/', fn (Journal $journal) => 'Area Reviewer: '.e($journal->name))->name('index');
                Route::get('invitations', [InvitationController::class, 'index'])->name('invitations');
                Route::post('invitations/{review}/accept', [InvitationController::class, 'accept'])->withoutScopedBindings()->name('invitations.accept');
                Route::post('invitations/{review}/decline', [InvitationController::class, 'decline'])->withoutScopedBindings()->name('invitations.decline');
                Route::get('active', [InvitationController::class, 'active'])->name('active');
                Route::get('history', [ReviewController::class, 'history'])->name('history');
                Route::put('reviews/{review}', [ReviewController::class, 'update'])->withoutScopedBindings()->name('update');
                Route::post('reviews/{review}/submit', [ReviewController::class, 'submit'])->withoutScopedBindings()->name('submit');
                Route::get('reviews/{review}', [ReviewController::class, 'show'])->withoutScopedBindings()->name('show');
                Route::post('reviews/{review}/attachments', [ReviewAttachmentController::class, 'store'])->withoutScopedBindings()->name('attachments.store');
                Route::delete('reviews/{review}/attachments/{file}', [ReviewAttachmentController::class, 'destroy'])->withoutScopedBindings()->name('attachments.destroy');
                Route::get('reviews/{review}/attachments/{file}', [ReviewAttachmentController::class, 'download'])->withoutScopedBindings()->name('attachments.download');
                Route::get('reviews/{review}/files/{file}', [ReviewController::class, 'downloadFile'])->withoutScopedBindings()->name('files.download');
            });

        // Copy Editor
        Route::prefix('copyediting')
            ->name('copyediting.')
            ->middleware(['journal', 'auth', 'active', 'verified', 'privacy', 'context', 'role:copy_editor'])
            ->group(function () {
                Route::get('/', [CopyEditorTaskController::class, 'index'])->name('index');
                Route::get('{submission}', [CopyEditorTaskController::class, 'show'])->name('show');
                Route::post('{submission}/files', [CopyEditorTaskController::class, 'storeFile'])->name('files.store');
                Route::delete('{submission}/files/{file}', [CopyEditorTaskController::class, 'destroyFile'])->name('files.destroy');
                Route::get('{submission}/files/{file}', [CopyEditorTaskController::class, 'download'])->name('files.download');
                Route::post('{submission}/send', [CopyEditorTaskController::class, 'send'])->name('send');
                Route::post('{submission}/send-revision', [CopyEditorTaskController::class, 'sendRevision'])->name('send-revision');
            });
    });
