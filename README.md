ojs-multi/
├── app/
│   ├── Enums/
│   │   ├── DeadlineStage.php
│   │   ├── RoleSlug.php
│   │   └── SubmissionStatus.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── AssignmentController.php
│   │   │   │   ├── JournalController.php
│   │   │   │   ├── RoleController.php
│   │   │   │   └── UserController.php
│   │   │   ├── Auth/
│   │   │   │   ├── LoginController.php
│   │   │   │   ├── PasswordResetController.php
│   │   │   │   └── RegisterController.php
│   │   │   ├── ContextController.php
│   │   │   ├── Controller.php
│   │   │   ├── DashboardController.php
│   │   │   ├── HomeController.php
│   │   │   ├── NotificationController.php
│   │   │   ├── PortalController.php
│   │   │   ├── RoleRegistrationController.php
│   │   │   └── SettingsController.php
│   │   ├── Middleware/
│   │   │   ├── EnsureRole.php
│   │   │   ├── SetCurrentJournal.php
│   │   │   └── ShareActiveContext.php
│   │   └── Requests/
│   │       └── JournalRequest.php
│   ├── Models/
│   │   ├── Journal.php
│   │   ├── Role.php
│   │   ├── User.php
│   │   ├── UserJournalRole.php
│   │   └── UserNotification.php
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   ├── Services/
│   │   ├── DashboardData.php
│   │   ├── JournalProvisioner.php
│   │   └── RoleAssignmentService.php
│   └── Support/
│       ├── ActiveContext.php
│       ├── Countries.php
│       └── Navigation.php
├── bootstrap/
│   ├── app.php
│   └── providers.php
├── config/
│   ├── app.php
│   ├── auth.php
│   ├── cache.php
│   ├── database.php
│   ├── filesystems.php
│   ├── logging.php
│   ├── mail.php
│   ├── queue.php
│   ├── services.php
│   └── session.php
├── database/
│   ├── factories/
│   │   └── UserFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   └── 2026_11_04_000001–000009_*.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── DemoDataSeeder.php
│       └── RoleSeeder.php
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   └── php/
│       ├── Dockerfile
│       └── php.ini
├── docs/
│   ├── Progress.md
│   ├── schema.sql
│   └── UI.md
├── lang/
│   ├── id.json
│   └── id/
│       ├── auth.php
│       ├── pagination.php
│       ├── passwords.php
│       └── validation.php
├── public/
│   ├── index.php
│   ├── robots.txt
│   └── .htaccess
├── resources/
│   ├── css/
│   │   └── app.css
│   ├── js/
│   │   └── app.js
│   └── views/
│       ├── admin/
│       │   ├── journals/
│       │   │   ├── _form.blade.php
│       │   │   ├── create.blade.php
│       │   │   ├── edit.blade.php
│       │   │   └── index.blade.php
│       │   ├── partials/
│       │   │   └── assignment-actions.blade.php
│       │   ├── roles/
│       │   │   └── index.blade.php
│       │   └── users/
│       │       ├── create.blade.php
│       │       ├── edit.blade.php
│       │       └── index.blade.php
│       ├── auth/
│       │   ├── forgot-password.blade.php
│       │   ├── login.blade.php
│       │   ├── register.blade.php
│       │   └── reset-password.blade.php
│       |-- components/
            ├── alert.blade.php
            ├── auth-card.blade.php
            ├── badge.blade.php
            ├── button.blade.php
            ├── due-badge.blade.php
            ├── empty-state.blade.php
            ├── favicon.blade.php
            ├── icon.blade.php
            ├── input.blade.php
            ├── journal-cover.blade.php
            ├── journal-status-badge.blade.php
            ├── logo.blade.php
            ├── panel.blade.php
            ├── select.blade.php
            ├── settings-tabs.blade.php
            ├── stat-card.blade.php
            ├── stat-grid.blade.php
            ├── status-badge.blade.php
            ├── textarea.blade.php
            └── layouts/
                ├── app.blade.php
                ├── auth.blade.php
                └── public.blade.php
│       ├── dashboard/
│       │   ├── author.blade.php
│       │   ├── copy-editor.blade.php
│       │   ├── eic.blade.php
│       │   ├── journal-admin.blade.php
│       │   ├── no-role.blade.php
│       │   ├── reviewer.blade.php
│       │   ├── section-editor.blade.php
│       │   └── system-admin.blade.php
│       ├── notifications/
│       │   └── index.blade.php
│       ├── public/
│       │   ├── home.blade.php
│       │   ├── journal-home.blade.php
│       │   └── portal.blade.php
│       ├── settings/
│       │   ├── password.blade.php
│       │   ├── profile.blade.php
│       │   └── roles.blade.php
│       └── welcome.blade.php
├── routes/
│   ├── console.php
│   └── web.php
├── tests/
│   ├── Feature/
│   ├── Unit/
│   └── TestCase.php
├── .editorconfig
├── .gitattributes
├── .gitignore
├── .npmrc
├── AGENTS.md
├── CLAUDE.md
├── README.md
├── artisan
├── composer.json
├── docker-compose.yml
├── package.json
├── phpunit.xml
└── vite.config.js