-- =====================================================================
-- OJS BRIDA (Multi-Jurnal) - Skema Database
-- Versi   : 3.25  (kembalikan naskah untuk diperbaiki)
-- Target  : MySQL 8.4, InnoDB, utf8mb4
-- Catatan : Sumber kebenaran adalah folder database/migrations.
--           File ini dokumentasi/referensi dan harus selalu diperbarui
--           bersamaan dengan setiap perubahan migration.
-- Waktu   : disimpan UTC; ditampilkan sesuai zona pengguna oleh aplikasi.
-- =====================================================================
--
-- RIWAYAT PERUBAHAN
-- v3.25 submissions.status: tambah returned_for_fix. editorial_decisions.decision: tambah return_for_fix (tahap screening).
--       submission_logs.action: tambah returned_for_fix, fix_files_changed, resubmitted. Tanpa migration, tidak ada tabel baru.
-- v3.24 journals: hapus kolom website (tidak dipakai fitur mana pun dan tidak tampil ke publik). Tidak ada tabel baru.
-- v3.23 article_metadata: tambah doi_deposit_mode (server tujuan kiriman terakhir) dan status tested (lolos server uji,
--       belum terdaftar). submission_logs.action: tambah doi_requested, doi_tested. Tidak ada tabel baru.
-- v3.22 article_metadata: tambah doi_batch_file (nama berkas deposit yang diterima Crossref, untuk menanyakan hasil
--       prosesnya; DOI tetap pending sampai hasilnya diketahui). Tidak ada tabel baru.
-- v3.21 Tabel baru site_contacts (kontak portal di footer halaman publik: alamat, email, telepon dan jam layanan
--       opsional; satu baris dibuat oleh migration dengan isi footer sebelumnya, diubah Admin Sistem di Halaman Portal).
-- v3.20 Tabel baru journal_links (logo bertautan sidebar publik jurnal: kelompok indexing "Diindeks oleh" dan tools).
-- v3.19 site_pages: tambah effective_at (tanggal berlaku Kebijakan Privasi) dan baris slug kebijakan-privasi (draf,
--       nonaktif). users: tambah privacy_accepted_at (waktu persetujuan Kebijakan Privasi). Tidak ada tabel baru.
-- v3.18 journals: tambah license_url (lisensi artikel yang ditetapkan jurnal) dan copyright_holder (author|journal,
--       default author). submissions: tambah license_url dan copyright_holder (yang disetujui author di langkah
--       Persyaratan; dipakai saat production dan di halaman artikel). Tidak ada tabel baru.
-- v3.17 users: tambah pending_email (email baru yang menunggu konfirmasi lewat link bertanda tangan; email lama tetap
--       dipakai login sampai link dibuka). Tidak ada tabel baru.
-- v3.16Tabel baru accreditation_reminder_logs (dedup pengingat akreditasi berakhir per akreditasi, pengguna, ambang, dan
--       valid_until). user_notifications.type: tambah accreditation_expiring, accreditation_expired (komentar saja).
-- v3.15 Tabel baru journal_accreditations (rank 1-6, sk_number, valid_from, valid_until, sinta_url; riwayat per jurnal).
--       journals: hapus kolom accreditation (nilai "SINTA n" dipindahkan oleh migration).
-- v3.14 journals: tambah accepting_submissions (default 1; 0 = jurnal tidak menerima naskah baru, naskah berjalan tidak terpengaruh).
-- v3.13 Tabel baru production_proofs (pemeriksaan galley final oleh author, satu per naskah). user_notifications.type: tambah
--       proof_sent, proof_responded; submission_logs.action: tambah production_proof_sent, production_proof_responded
--       (komentar saja untuk jenis dan aksi).
-- v3.12 submissions: tambah draft_warned_at (kapan author diperingatkan draft terbengkalai akan dihapus; NULL = belum).
--       issues: tambah auto_publish_error (alasan terakhir penerbitan otomatis edisi terjadwal gagal; NULL bila tidak ada).
--       user_notifications: tambah journal_id (FK nullable ke journals; notifikasi tanpa naskah, mis. permintaan peran,
--       menautkan ke halaman jurnalnya). user_notifications.type tambah role_requested, editor_reassigned, invitation_expired,
--       deadline_extended; submission_logs.action tambah reviewer_invitation_expired, deadline_extended (komentar saja). Jenis yang juga dikirim lewat email didefinisikan di aplikasi (UserNotification::EMAIL_TYPES).
-- v3.11 Tabel baru site_pages (tiga baris tetap: tentang, legalitas, akreditasi; dibuat oleh migration; isi HTML
--       hasil sanitasi, diatur Admin Sistem). Daftar jurnal di halaman Akreditasi diambil dari journals.accreditation.
-- v3.10 journals: tambah editorial_intro (HTML hasil sanitasi; pengantar halaman Editorial Team). Halaman standar
--       editorial-board tidak lagi dibuat otomatis (data lama disalin ke journals.editorial_intro oleh migration).
-- v3.9  journal_templates: tambah url (tautan template, mis. Google Docs); file_name dan storage_path kini NULL untuk
--       template berupa tautan (isLink = url terisi).
-- v3.8  Tabel baru editorial_roles, editorial_members (tim editorial per jurnal), journal_announcements (pengumuman),
--       publication_flow_steps (langkah alur publikasi). journals: tambah show_publication_flow (default 1).
--       journal_pages.content kini HTML hasil sanitasi (bukan Markdown); data lama dikonversi oleh migration.
--       Halaman standar baru dengan slug `about`.
-- v3.7  Komentar saja, tanpa migration (kolom VARCHAR): copyediting.status tambah `cancelled` (tugas dibatalkan karena
--       naskah dihentikan EIC atau Admin Jurnal). submission_logs.action tambah terminated, production_galley_added,
--       production_galley_removed, production_metadata_saved, issue_article_added, issue_article_removed, scheduled,
--       unscheduled, doi_registered, doi_failed, doi_retry. user_notifications.type tambah submission_terminated.
-- v3.6  journals: tambah crossref_username, crossref_password (terenkripsi di aplikasi, cast encrypted), crossref_mode
--       (test | production), doi_sequence (nomor urut terakhir untuk sufiks DOI). article_metadata: tambah doi_status
--       (none | pending | registered | failed), doi_deposited_at, doi_last_error.
-- v3.5  copyediting: tambah copyeditor_notes, sent_to_author_at, author_response (approved | changes_requested),
--       author_response_notes, author_responded_at, revision_sent_at (satu putaran persetujuan author, lalu satu
--       kiriman perbaikan ke Section Editor). user_notifications.type dan submission_logs.action: jenis copyedit_sent,
--       copyedit_author_responded, copyedit_revision_sent, copyedit_completed, copyedit_reassigned (komentar saja).
-- v3.4  editor_recommendations.recommendation dan editorial_decisions.decision: request_revision diganti
--       minor_revision dan major_revision (komentar saja; kolom VARCHAR, belum ada data request_revision).
--       reviews: tambah forward_to_author (default 0; pilihan EIC, komentar review ini diteruskan ke author).
-- v3.3  Tabel baru review_revisions (riwayat versi review; satu baris per kirim/edit). submission_files: tambah review_id
--       (FK nullable ke reviews, lampiran milik review) dan visible_to_author (default 0, dipakai Fase 7).
--       user_notifications.type dan submission_logs.action: jenis reviewer_invited, review_accepted, review_declined,
--       review_submitted, review_updated (komentar saja; review_invitation diganti reviewer_invited).
-- v3.2  user_notifications.type: tambah jenis submission_received, submission_in_review, desk_rejected (komentar saja,
--       kolom VARCHAR; tanpa migration baru). Tidak ada perubahan struktur tabel.
-- v3.1  submissions: tambah keywords (JSON, array string; 3 sampai 8 butir, wajib saat kirim). Migration asli diubah
--       (sebelum Fase 10 diizinkan); database dev perlu migrate:fresh --seed.
-- v3.0  Migration dirapikan sebelum rilis: tambalan timestamp v2.3 digabung ke migration pembuat tabel.
--       notifications -> user_notifications (tidak bentrok dengan tabel notifikasi bawaan Laravel / trait Notifiable).
--       sections, manuscript_types: tambah UNIQUE (id, journal_id) sebagai target FK komposit.
--       submissions: FK section_id / manuscript_type_id diganti FK komposit (…_id, journal_id) sehingga
--         database menolak seksi/jenis naskah dari jurnal lain. Tambah requirements_snapshot (JSON).
--       submission_logs: tambah meta (JSON) untuk data terstruktur (mis. editor lama/baru).
--       reviews: catatan aturan undangan ulang (komentar saja).
--       Aturan: sampai Fase 10 (data produksi) migration lama boleh diubah; setelah itu hanya migration baru.
-- v2.3  created_at + updated_at (DEFAULT CURRENT_TIMESTAMP; updated_at juga ON UPDATE CURRENT_TIMESTAMP) ditambahkan ke:
--       roles, user_journal_roles, sections, manuscript_types, section_editors, submission_authors, review_rounds,
--       reviews, editorial_decisions, submission_files, copyediting, article_metadata, issue_articles.
--       updated_at ditambahkan ke: editor_recommendations, submission_revisions, production_files, issues, notifications.
--       Tabel log tambah-saja (submission_logs, deadline_extensions, reminder_logs) sengaja tanpa updated_at
--       karena catatannya tidak pernah diubah.
-- v2.2  notifications.type: tambah jenis role_assigned, role_approved, role_rejected (komentar saja)
-- v2.1  journals: tambah is_featured (Jurnal Unggulan di beranda)
-- v2.0  journals: tambah accreditation, ganti is_active -> status
--       submissions: tambah prefix, subtitle, current_stage, requirements_agreed_at
--       submission_authors: tambah contributor_role
--       submission_files: tambah visible_to_reviewer, disk
--       tabel baru: journal_pages, journal_templates, journal_submission_requirements
--       + unique/index (user_journal_roles, section_editors, review_rounds, reviews,
--         journal_stage_deadlines, issues, dll) dan tipe UNSIGNED untuk semua FK
--       + tabel bawaan Laravel (sessions, cache, jobs, dst.)
-- v1.0  Skema awal dari pengguna
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. AUTENTIKASI & PERAN
-- ---------------------------------------------------------------------

CREATE TABLE `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL COMMENT 'system_admin, journal_admin, eic, section_editor, copy_editor, reviewer, author',
  `name` VARCHAR(50) NOT NULL COMMENT 'Nama tampilan',
  `scope` VARCHAR(20) NOT NULL DEFAULT 'journal' COMMENT 'system = global (journal_id NULL); journal = per jurnal',
  `description` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255) NOT NULL COMMENT 'Unik, dipakai login & notifikasi',
  `pending_email` VARCHAR(255) NULL COMMENT 'Email baru yang menunggu konfirmasi lewat link; email tetap berlaku sampai dikonfirmasi',
  `email_verified_at` TIMESTAMP NULL,
  `privacy_accepted_at` TIMESTAMP NULL COMMENT 'Waktu menyetujui Kebijakan Privasi; perlu setuju ulang bila lebih awal dari site_pages.effective_at',
  `password` VARCHAR(255) NOT NULL COMMENT 'Hash (bcrypt/argon2)',
  `affiliation` VARCHAR(255) NULL,
  `country` CHAR(2) NULL COMMENT 'ISO 3166-1 alpha-2',
  `bio` TEXT NULL,
  `orcid` VARCHAR(50) NULL,
  `interests` TEXT NULL COMMENT 'Bidang keahlian (pisah koma); membantu memilih reviewer',
  `photo_path` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` TIMESTAMP NULL,
  `remember_token` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `password_reset_tokens` (
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `sessions` (
  `id` VARCHAR(255) NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `payload` LONGTEXT NOT NULL,
  `last_activity` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel bawaan Laravel (cache & antrean; saat ini memakai Redis)
CREATE TABLE `cache` (
  `key` VARCHAR(255) NOT NULL,
  `value` MEDIUMTEXT NOT NULL,
  `expiration` INT NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `cache_locks` (
  `key` VARCHAR(255) NOT NULL,
  `owner` VARCHAR(255) NOT NULL,
  `expiration` INT NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` VARCHAR(255) NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL,
  `reserved_at` INT UNSIGNED NULL,
  `available_at` INT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `job_batches` (
  `id` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `total_jobs` INT NOT NULL,
  `pending_jobs` INT NOT NULL,
  `failed_jobs` INT NOT NULL,
  `failed_job_ids` LONGTEXT NOT NULL,
  `options` MEDIUMTEXT NULL,
  `cancelled_at` INT NULL,
  `created_at` INT NOT NULL,
  `finished_at` INT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `failed_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` VARCHAR(255) NOT NULL,
  `connection` TEXT NOT NULL,
  `queue` TEXT NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `exception` LONGTEXT NOT NULL,
  `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 2. JURNAL & KONFIGURASI JURNAL
-- ---------------------------------------------------------------------

CREATE TABLE `journals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `abbreviation` VARCHAR(30) NULL,
  `slug` VARCHAR(100) NOT NULL COMMENT 'URL: /j/{slug}',
  `issn` VARCHAR(50) NULL COMMENT 'p-ISSN',
  `eissn` VARCHAR(50) NULL COMMENT 'e-ISSN',
  `publisher` VARCHAR(150) NULL,
  `description` TEXT NULL,
  `focus_scope` TEXT NULL,
  `editorial_intro` LONGTEXT NULL COMMENT 'HTML hasil sanitasi; pengantar halaman Editorial Team',
  `contact_email` VARCHAR(100) NOT NULL,
  `doi_prefix` VARCHAR(30) NULL COMMENT 'Mis. 10.12345',
  `crossref_username` VARCHAR(100) NULL,
  `crossref_password` TEXT NULL COMMENT 'Terenkripsi oleh aplikasi (cast encrypted); tidak pernah ditampilkan ulang',
  `crossref_mode` VARCHAR(20) NOT NULL DEFAULT 'test' COMMENT 'test | production',
  `doi_sequence` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Nomor urut terakhir untuk sufiks DOI per jurnal',
  `cover_image` VARCHAR(255) NULL,
  `access_policy` VARCHAR(50) NOT NULL DEFAULT 'open_access' COMMENT 'open_access | delayed_open_access | subscription',
  `review_type` VARCHAR(20) NOT NULL DEFAULT 'double_blind' COMMENT 'double_blind | single_blind | open',
  `allow_author_self_register` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = pengguna boleh daftar Author sendiri (langsung aktif); 0 = butuh persetujuan Admin Jurnal',
  `accepting_submissions` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = jurnal menerima naskah baru; 0 = ditutup manual oleh Admin Jurnal (naskah berjalan tidak terpengaruh)',
  `license_url` VARCHAR(255) NULL COMMENT 'Lisensi artikel jurnal (URL dari ArticleOptions::licenses); NULL = belum ditetapkan, SE memilih per artikel',
  `copyright_holder` VARCHAR(20) NOT NULL DEFAULT 'author' COMMENT 'Pemegang hak cipta artikel terbit: author | journal',
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending_config' COMMENT 'pending_config | active | archived',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = tampil di Jurnal Unggulan (beranda)',
  `show_publication_flow` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = diagram alur publikasi tampil di beranda jurnal',
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `journals_slug_unique` (`slug`),
  KEY `journals_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `user_journal_roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `journal_id` BIGINT UNSIGNED NULL COMMENT 'NULL hanya untuk peran system (Admin Sistem)',
  `role_id` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active' COMMENT 'pending | active | inactive',
  `assigned_by` BIGINT UNSIGNED NULL COMMENT 'NULL = pengguna mendaftar sendiri',
  `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ujr_user_journal_role_unique` (`user_id`, `journal_id`, `role_id`),
  KEY `ujr_journal_role_status_index` (`journal_id`, `role_id`, `status`),
  CONSTRAINT `ujr_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ujr_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ujr_role_fk` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `ujr_assigned_by_fk` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Catatan: MySQL menganggap NULL berbeda pada UNIQUE, jadi duplikat peran system
-- (journal_id NULL) harus dicegah di lapisan aplikasi.

CREATE TABLE `sections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sections_journal_name_unique` (`journal_id`, `name`),
  UNIQUE KEY `sections_id_journal_id_unique` (`id`, `journal_id`) COMMENT 'Target FK komposit dari submissions',
  CONSTRAINT `sections_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `manuscript_types` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mtypes_journal_name_unique` (`journal_id`, `name`),
  UNIQUE KEY `mtypes_id_journal_id_unique` (`id`, `journal_id`) COMMENT 'Target FK komposit dari submissions',
  CONSTRAINT `mtypes_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `section_editors` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `section_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `section_editors_unique` (`section_id`, `user_id`),
  CONSTRAINT `se_section_fk` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `se_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `journal_stage_deadlines` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `stage` VARCHAR(30) NOT NULL COMMENT 'screening | editor_assignment | reviewer_response | review | editor_evaluation | eic_decision | revision | revision_check | copyediting | production',
  `duration_days` INT UNSIGNED NOT NULL COMMENT 'Batas waktu tahap (hari) sejak tahap dimulai',
  `reminder_days_before` INT UNSIGNED NOT NULL DEFAULT 3 COMMENT '0 = tanpa pengingat sebelum tenggat',
  `overdue_reminder_every_days` INT UNSIGNED NOT NULL DEFAULT 2 COMMENT '0 = tidak diulang',
  `max_extension_days` INT UNSIGNED NULL COMMENT 'NULL = tanpa batas',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jsd_journal_stage_unique` (`journal_id`, `stage`),
  CONSTRAINT `jsd_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `journal_pages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `slug` VARCHAR(100) NOT NULL COMMENT 'author-guidelines, focus-scope, reviewers, open-access-policy, publication-ethics, plagiarism-check, about, ...',
  `title` VARCHAR(150) NOT NULL,
  `content` LONGTEXT NULL COMMENT 'HTML hasil sanitasi (editor teks kaya)',
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jpages_journal_slug_unique` (`journal_id`, `slug`),
  CONSTRAINT `jpages_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `editorial_roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `eroles_journal_name_unique` (`journal_id`, `name`),
  CONSTRAINT `eroles_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `editorial_members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `editorial_role_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `affiliation` VARCHAR(200) NULL,
  `orcid` VARCHAR(19) NULL,
  `email` VARCHAR(150) NULL,
  `show_email` TINYINT(1) NOT NULL DEFAULT 0,
  `photo_path` VARCHAR(255) NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `emembers_order_idx` (`journal_id`, `editorial_role_id`, `sort_order`),
  CONSTRAINT `emembers_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `emembers_role_fk` FOREIGN KEY (`editorial_role_id`) REFERENCES `editorial_roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `journal_announcements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `content` LONGTEXT NULL COMMENT 'HTML hasil sanitasi',
  `cover_image` VARCHAR(255) NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `published_at` TIMESTAMP NULL COMMENT 'Tampil publik bila is_published, published_at <= sekarang, dan belum expires_at',
  `expires_at` TIMESTAMP NULL,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jann_journal_slug_unique` (`journal_id`, `slug`),
  KEY `jann_visible_idx` (`journal_id`, `is_published`, `published_at`),
  CONSTRAINT `jann_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `publication_flow_steps` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(80) NOT NULL,
  `description` VARCHAR(300) NULL,
  `icon` VARCHAR(30) NOT NULL DEFAULT 'file-text',
  `color` VARCHAR(20) NOT NULL DEFAULT 'gold' COMMENT 'gold | navy | info | ok',
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `pflow_order_idx` (`journal_id`, `sort_order`),
  CONSTRAINT `pflow_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `site_pages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(50) NOT NULL COMMENT 'tentang | legalitas | akreditasi | kebijakan-privasi (tetap)',
  `title` VARCHAR(150) NOT NULL,
  `content` LONGTEXT NULL COMMENT 'HTML hasil sanitasi',
  `is_active` TINYINT(1) NOT NULL DEFAULT 0,
  `effective_at` TIMESTAMP NULL COMMENT 'Kebijakan Privasi: berlaku sejak (versi yang wajib disetujui); NULL = belum berlaku',
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `spages_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Kontak portal di footer semua halaman publik. Tepat satu baris (dibuat migration, tanpa rute tambah/hapus).
CREATE TABLE `site_contacts` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `address`       VARCHAR(500)    NOT NULL,
  `email`         VARCHAR(150)    NOT NULL,
  `phone`         VARCHAR(50)     NULL COMMENT 'Opsional; tampil sebagai tautan tel:',
  `service_hours` VARCHAR(150)    NULL COMMENT 'Opsional, teks bebas mis. Senin-Jumat 08.00-16.00 WITA',
  `created_at`    TIMESTAMP       NULL,
  `updated_at`    TIMESTAMP       NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `journal_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `group` VARCHAR(20) NOT NULL COMMENT 'indexing (Diindeks oleh) | tools',
  `name` VARCHAR(100) NOT NULL COMMENT 'Nama layanan; teks alternatif logo dan teks tombol bila tanpa logo',
  `url` VARCHAR(500) NOT NULL COMMENT 'Alamat https, dibuka di tab baru',
  `image_path` VARCHAR(255) NULL COMMENT 'Logo di S3 journals/{id}/links/; NULL = tombol teks',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Urutan di dalam kelompok',
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `journal_links_journal_id_group_sort_order_index` (`journal_id`, `group`, `sort_order`),
  CONSTRAINT `journal_links_journal_id_foreign` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `journal_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `manuscript_type_id` BIGINT UNSIGNED NULL,
  `label` VARCHAR(150) NOT NULL,
  `language` VARCHAR(10) NULL,
  `url` VARCHAR(500) NULL COMMENT 'Tautan template; bila terisi, tidak ada berkas',
  `file_name` VARCHAR(255) NULL,
  `disk` VARCHAR(20) NOT NULL DEFAULT 's3',
  `storage_path` VARCHAR(255) NULL,
  `mime_type` VARCHAR(100) NULL,
  `file_size` BIGINT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `jtpl_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `jtpl_mtype_fk` FOREIGN KEY (`manuscript_type_id`) REFERENCES `manuscript_types` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `journal_submission_requirements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `content` TEXT NOT NULL COMMENT 'Butir checklist Persyaratan Pengiriman',
  `is_required` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `jsr_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 3. NASKAH (SUBMISSION)
-- ---------------------------------------------------------------------

CREATE TABLE `submissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Ditampilkan sebagai BR-{id}',
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `section_id` BIGINT UNSIGNED NOT NULL,
  `manuscript_type_id` BIGINT UNSIGNED NOT NULL,
  `author_id` BIGINT UNSIGNED NOT NULL COMMENT 'Pengguna yang mengirim naskah',
  `section_editor_id` BIGINT UNSIGNED NULL COMMENT 'Ditugaskan EIC; NULL sebelum ditugaskan',
  `prefix` VARCHAR(50) NULL,
  `title` VARCHAR(255) NOT NULL,
  `subtitle` VARCHAR(255) NULL,
  `abstract` TEXT NULL COMMENT 'Boleh kosong saat draft, wajib saat submit',
  `comments_for_editor` TEXT NULL,
  `keywords` JSON NULL COMMENT 'Array string, 3 sampai 8 butir; wajib saat kirim, boleh kosong saat draft',
  `status` VARCHAR(50) NOT NULL DEFAULT 'draft' COMMENT 'draft | submitted | returned_for_fix | desk_rejected | in_review | awaiting_decision | rejected | revision_required | revision_submitted | in_copyediting | in_production | scheduled | published | withdrawn',
  `current_stage` VARCHAR(30) NULL COMMENT 'Tahap kecil (nilai sama dengan journal_stage_deadlines.stage); NULL untuk draft/status akhir',
  `stage_entered_at` TIMESTAMP NULL,
  `draft_warned_at` TIMESTAMP NULL COMMENT 'Peringatan draft terbengkalai akan dihapus; NULL = belum pernah',
  `due_at` TIMESTAMP NULL COMMENT 'Tenggat tahap berjalan; NULL untuk draft/status akhir. Terlambat: due_at < NOW()',
  `requirements_agreed_at` TIMESTAMP NULL COMMENT 'Waktu author menyetujui Persyaratan Pengiriman',
  `requirements_snapshot` JSON NULL COMMENT 'Salinan butir yang disetujui: [{content, is_required}, ...]; diisi bersama requirements_agreed_at',
  `license_url` VARCHAR(255) NULL COMMENT 'Lisensi jurnal yang disetujui author; diisi bersama requirements_agreed_at; dipakai paksa di article_metadata',
  `copyright_holder` VARCHAR(20) NULL COMMENT 'Pemegang hak cipta yang disetujui author: author | journal; NULL = naskah lama (pakai pengaturan jurnal)',
  `section_editor_assigned_at` TIMESTAMP NULL,
  `submitted_at` TIMESTAMP NULL,
  `published_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `subm_journal_status_due_index` (`journal_id`, `status`, `due_at`),
  KEY `subm_editor_status_index` (`section_editor_id`, `status`),
  KEY `subm_author_status_index` (`author_id`, `status`),
  CONSTRAINT `subm_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `subm_section_fk` FOREIGN KEY (`section_id`, `journal_id`) REFERENCES `sections` (`id`, `journal_id`) ON DELETE RESTRICT,
  CONSTRAINT `subm_mtype_fk` FOREIGN KEY (`manuscript_type_id`, `journal_id`) REFERENCES `manuscript_types` (`id`, `journal_id`) ON DELETE RESTRICT,
  CONSTRAINT `subm_author_fk` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `subm_editor_fk` FOREIGN KEY (`section_editor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- FK komposit menjamin sections.journal_id dan manuscript_types.journal_id sama dengan submissions.journal_id.
-- Validasi aplikasi tetap dijalankan lebih dulu agar pesan error ramah.

CREATE TABLE `submission_authors` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL COMMENT 'NULL jika kontributor tidak punya akun',
  `author_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `affiliation` VARCHAR(255) NULL,
  `country` CHAR(2) NULL,
  `orcid` VARCHAR(50) NULL,
  `contributor_role` VARCHAR(30) NOT NULL DEFAULT 'author' COMMENT 'author | translator | contributor',
  `author_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `is_corresponding` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `sauth_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sauth_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 4. ALUR REVIEW & KEPUTUSAN
-- ---------------------------------------------------------------------

CREATE TABLE `review_rounds` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `round_number` INT UNSIGNED NOT NULL DEFAULT 1,
  `status` VARCHAR(20) NOT NULL DEFAULT 'open' COMMENT 'open | closed',
  `started_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `closed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rr_submission_round_unique` (`submission_id`, `round_number`),
  CONSTRAINT `rr_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `reviews` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `review_round_id` BIGINT UNSIGNED NOT NULL,
  `reviewer_id` BIGINT UNSIGNED NOT NULL,
  `invited_by` BIGINT UNSIGNED NOT NULL COMMENT 'Section Editor pengundang',
  `status` VARCHAR(20) NOT NULL DEFAULT 'invited' COMMENT 'invited | accepted | declined | completed | cancelled',
  `invited_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `response_due_at` TIMESTAMP NULL,
  `responded_at` TIMESTAMP NULL,
  `decline_reason` TEXT NULL,
  `deadline` TIMESTAMP NULL COMMENT 'Batas kirim review = responded_at + durasi tahap review; bisa diperpanjang',
  `recommendation` VARCHAR(50) NULL COMMENT 'accept | minor_revision | major_revision | reject',
  `comments_to_author` TEXT NULL COMMENT 'Anonim bila double-blind',
  `comments_to_editor` TEXT NULL COMMENT 'RAHASIA: tidak boleh terlihat author',
  `forward_to_author` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Pilihan EIC: komentar review ini diteruskan ke author',
  `submitted_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reviews_round_reviewer_unique` (`review_round_id`, `reviewer_id`) COMMENT 'Undangan ulang di ronde sama: aktifkan kembali baris lama (status -> invited), catat di submission_logs',
  KEY `reviews_reviewer_status_index` (`reviewer_id`, `status`),
  CONSTRAINT `reviews_round_fk` FOREIGN KEY (`review_round_id`) REFERENCES `review_rounds` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_reviewer_fk` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `reviews_invited_by_fk` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `review_revisions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `review_id` BIGINT UNSIGNED NOT NULL,
  `version_number` INT UNSIGNED NOT NULL COMMENT 'Kirim pertama = 1; tiap edit yang mengubah isi menambah 1',
  `recommendation` VARCHAR(50) NOT NULL COMMENT 'accept | minor_revision | major_revision | reject',
  `comments_to_author` TEXT NOT NULL,
  `comments_to_editor` TEXT NULL COMMENT 'RAHASIA: tidak boleh terlihat author',
  `files` JSON NULL COMMENT 'Snapshot lampiran: [{id, file_name, file_size}]',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rrev_review_version_unique` (`review_id`, `version_number`),
  CONSTRAINT `rrev_review_fk` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `editor_recommendations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `review_round_id` BIGINT UNSIGNED NOT NULL,
  `section_editor_id` BIGINT UNSIGNED NOT NULL,
  `recommendation` VARCHAR(30) NOT NULL COMMENT 'accept | minor_revision | major_revision | reject',
  `comments_to_eic` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `erec_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `erec_round_fk` FOREIGN KEY (`review_round_id`) REFERENCES `review_rounds` (`id`) ON DELETE CASCADE,
  CONSTRAINT `erec_editor_fk` FOREIGN KEY (`section_editor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `editorial_decisions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `review_round_id` BIGINT UNSIGNED NULL COMMENT 'NULL untuk keputusan screening',
  `editor_id` BIGINT UNSIGNED NOT NULL COMMENT 'EIC pengambil keputusan',
  `decision_stage` VARCHAR(20) NOT NULL COMMENT 'screening | review',
  `decision` VARCHAR(50) NOT NULL COMMENT 'send_to_review | return_for_fix | desk_reject | minor_revision | major_revision | accept | reject',
  `comments_to_author` TEXT NULL,
  `internal_notes` TEXT NULL COMMENT 'Tidak terlihat author',
  `decided_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `edec_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `edec_round_fk` FOREIGN KEY (`review_round_id`) REFERENCES `review_rounds` (`id`) ON DELETE SET NULL,
  CONSTRAINT `edec_editor_fk` FOREIGN KEY (`editor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `submission_revisions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `editorial_decision_id` BIGINT UNSIGNED NOT NULL COMMENT 'Keputusan minor_revision atau major_revision pemicu revisi',
  `revision_number` INT UNSIGNED NOT NULL DEFAULT 1,
  `status` VARCHAR(20) NOT NULL DEFAULT 'awaiting_author' COMMENT 'awaiting_author | submitted | checked',
  `due_date` TIMESTAMP NULL,
  `author_response` TEXT NULL,
  `submitted_at` TIMESTAMP NULL,
  `checked_by` BIGINT UNSIGNED NULL COMMENT 'Section Editor pemeriksa',
  `checked_at` TIMESTAMP NULL,
  `needs_re_review` TINYINT(1) NULL COMMENT '1 = review ulang (buat review_rounds baru); 0 = kirim rekomendasi ke EIC; NULL = belum diperiksa',
  `check_notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `srev_decision_unique` (`editorial_decision_id`),
  UNIQUE KEY `srev_submission_number_unique` (`submission_id`, `revision_number`),
  CONSTRAINT `srev_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `srev_decision_fk` FOREIGN KEY (`editorial_decision_id`) REFERENCES `editorial_decisions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `srev_checked_by_fk` FOREIGN KEY (`checked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 5. BERKAS & LOG
-- ---------------------------------------------------------------------

CREATE TABLE `submission_files` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `uploaded_by` BIGINT UNSIGNED NOT NULL,
  `review_round_id` BIGINT UNSIGNED NULL,
  `review_id` BIGINT UNSIGNED NULL COMMENT 'Lampiran milik review ini (file_stage = review)',
  `revision_id` BIGINT UNSIGNED NULL,
  `file_stage` VARCHAR(30) NOT NULL DEFAULT 'submission' COMMENT 'submission | review | revision | copyedit',
  `file_type` VARCHAR(50) NOT NULL COMMENT 'manuscript | supplementary | tracked_changes | figure | dataset | response_letter | review_attachment | copyedited',
  `version_number` INT UNSIGNED NOT NULL DEFAULT 1,
  `visible_to_reviewer` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Penting untuk double-blind',
  `visible_to_author` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Lampiran review yang boleh dilihat author (dipakai Fase 7)',
  `file_name` VARCHAR(255) NOT NULL,
  `disk` VARCHAR(20) NOT NULL DEFAULT 's3',
  `storage_path` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NULL,
  `file_size` BIGINT UNSIGNED NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `sfiles_submission_stage_index` (`submission_id`, `file_stage`),
  CONSTRAINT `sfiles_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sfiles_uploader_fk` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sfiles_round_fk` FOREIGN KEY (`review_round_id`) REFERENCES `review_rounds` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sfiles_review_fk` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sfiles_revision_fk` FOREIGN KEY (`revision_id`) REFERENCES `submission_revisions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `submission_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL COMMENT 'NULL = aksi otomatis sistem',
  `action` VARCHAR(50) NOT NULL COMMENT 'submitted, screening_passed, desk_rejected, editor_assigned, reviewer_invited, reviewer_accepted, reviewer_declined, reviewer_cancelled, reviewer_invitation_expired, deadline_extended, review_submitted, review_updated, recommendation_sent, decision_made, revision_uploaded, deadline_extended, copyedit_assigned, copyedit_reassigned, copyedit_sent, copyedit_author_responded, copyedit_revision_sent, copyedit_completed, production_galley_added, production_galley_removed, production_metadata_saved, issue_article_added, issue_article_removed, scheduled, unscheduled, published, doi_requested, doi_registered, doi_tested, doi_failed, doi_retry, withdrawn, terminated',
  `from_status` VARCHAR(50) NULL,
  `to_status` VARCHAR(50) NULL,
  `description` TEXT NULL,
  `meta` JSON NULL COMMENT 'Data terstruktur, mis. {"from_editor_id": 3, "to_editor_id": 7}',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `slogs_submission_created_index` (`submission_id`, `created_at`),
  CONSTRAINT `slogs_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `slogs_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 6. COPYEDITING, TENGGAT, PENGINGAT, NOTIFIKASI
-- ---------------------------------------------------------------------

CREATE TABLE `copyediting` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL COMMENT 'Satu copyediting per naskah',
  `copyeditor_id` BIGINT UNSIGNED NOT NULL,
  `assigned_by` BIGINT UNSIGNED NOT NULL COMMENT 'EIC / Section Editor / Admin Jurnal',
  `status` VARCHAR(20) NOT NULL DEFAULT 'assigned' COMMENT 'assigned | in_progress | completed | cancelled',
  `due_date` TIMESTAMP NULL,
  `notes` TEXT NULL,
  `copyeditor_notes` TEXT NULL COMMENT 'Catatan Copy Editor untuk author',
  `sent_to_author_at` TIMESTAMP NULL,
  `author_response` VARCHAR(20) NULL COMMENT 'approved | changes_requested',
  `author_response_notes` TEXT NULL,
  `author_responded_at` TIMESTAMP NULL,
  `revision_sent_at` TIMESTAMP NULL COMMENT 'Perbaikan dikirim ke Section Editor (sekali)',
  `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `copyediting_submission_unique` (`submission_id`),
  CONSTRAINT `cpy_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cpy_copyeditor_fk` FOREIGN KEY (`copyeditor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `cpy_assigned_by_fk` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `deadline_extensions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `stage` VARCHAR(30) NOT NULL,
  `review_id` BIGINT UNSIGNED NULL,
  `revision_id` BIGINT UNSIGNED NULL,
  `copyediting_id` BIGINT UNSIGNED NULL,
  `old_due_at` TIMESTAMP NOT NULL,
  `new_due_at` TIMESTAMP NOT NULL,
  `reason` TEXT NULL,
  `extended_by` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `dext_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dext_review_fk` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dext_revision_fk` FOREIGN KEY (`revision_id`) REFERENCES `submission_revisions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dext_copyediting_fk` FOREIGN KEY (`copyediting_id`) REFERENCES `copyediting` (`id`) ON DELETE SET NULL,
  CONSTRAINT `dext_extended_by_fk` FOREIGN KEY (`extended_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `reminder_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `stage` VARCHAR(30) NOT NULL,
  `reminder_type` VARCHAR(20) NOT NULL COMMENT 'before_due | overdue | manual',
  `channel` VARCHAR(20) NOT NULL DEFAULT 'email' COMMENT 'email | in_app',
  `due_at` TIMESTAMP NOT NULL COMMENT 'Snapshot tenggat agar pengingat tidak dobel',
  `sent_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `rlogs_dedupe_index` (`submission_id`, `user_id`, `stage`, `due_at`),
  CONSTRAINT `rlogs_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rlogs_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `journal_accreditations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `rank` TINYINT UNSIGNED NOT NULL COMMENT 'Peringkat SINTA 1-6 (1 = tertinggi)',
  `sk_number` VARCHAR(100) NULL COMMENT 'Nomor SK akreditasi (ARJUNA); NULL pada data lama hasil migrasi',
  `valid_from` DATE NULL,
  `valid_until` DATE NULL COMMENT 'NULL = tanpa batas (data lama). Setelah tanggal ini akreditasi disembunyikan dari publik',
  `sinta_url` VARCHAR(255) NULL COMMENT 'Profil jurnal di SINTA (https, domain SINTA) untuk verifikasi pengunjung',
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `jacc_journal_index` (`journal_id`, `id`),
  CONSTRAINT `jacc_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `accreditation_reminder_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_accreditation_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `threshold` VARCHAR(10) NOT NULL COMMENT 'Sisa hari (mis. 30) atau expired',
  `valid_until` DATE NOT NULL COMMENT 'Masa berlaku saat dikirim; berubah = ambang dihitung ulang',
  `sent_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `accreditation_reminder_unique` (`journal_accreditation_id`, `user_id`, `threshold`, `valid_until`),
  CONSTRAINT `arlogs_accreditation_fk` FOREIGN KEY (`journal_accreditation_id`) REFERENCES `journal_accreditations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `arlogs_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notifikasi in-app milik aplikasi (bukan tabel `notifications` bawaan Laravel)
CREATE TABLE `user_notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `submission_id` BIGINT UNSIGNED NULL,
  `journal_id` BIGINT UNSIGNED NULL,
  `type` VARCHAR(50) NOT NULL COMMENT 'reviewer_invited, review_accepted, review_declined, review_submitted, review_updated, editor_assigned, editor_reassigned, role_requested, invitation_expired, deadline_extended, issue_publish_failed, draft_expiring, submission_received, submission_in_review, desk_rejected, recommendation_sent, decision_made, revision_requested, revision_submitted, copyedit_assigned, copyedit_sent, copyedit_author_responded, copyedit_revision_sent, copyedit_completed, deadline_reminder, article_scheduled, published, submission_terminated, role_assigned, role_approved, role_rejected, accreditation_expiring, accreditation_expired',
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `read_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `notif_user_read_index` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `notif_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notif_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notif_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 7. PRODUKSI & PENERBITAN
-- ---------------------------------------------------------------------

CREATE TABLE `production_files` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `uploaded_by` BIGINT UNSIGNED NOT NULL,
  `file_type` VARCHAR(50) NOT NULL COMMENT 'pdf | html | xml | epub',
  `label` VARCHAR(50) NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `disk` VARCHAR(20) NOT NULL DEFAULT 's3',
  `storage_path` VARCHAR(255) NOT NULL,
  `file_size` BIGINT UNSIGNED NULL,
  `is_public` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `pfiles_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pfiles_uploader_fk` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `production_proofs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL COMMENT 'Satu pemeriksaan galley per naskah',
  `sent_by` BIGINT UNSIGNED NOT NULL,
  `sent_notes` TEXT NULL COMMENT 'Catatan editor untuk author',
  `sent_at` TIMESTAMP NOT NULL,
  `response` VARCHAR(20) NULL COMMENT 'approved | changes_requested',
  `response_notes` TEXT NULL,
  `responded_at` TIMESTAMP NULL,
  `revised_at` TIMESTAMP NULL COMMENT 'Galley diperbarui setelah author meminta perbaikan',
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `production_proofs_submission_unique` (`submission_id`),
  CONSTRAINT `pproofs_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pproofs_sender_fk` FOREIGN KEY (`sent_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `article_metadata` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL COMMENT 'Satu metadata per naskah',
  `keywords` TEXT NULL COMMENT 'Pisah koma',
  `references_text` LONGTEXT NULL,
  `doi` VARCHAR(100) NULL,
  `doi_status` VARCHAR(20) NOT NULL DEFAULT 'none' COMMENT 'none | pending | tested | registered | failed',
  `doi_batch_file` VARCHAR(100) NULL COMMENT 'Nama berkas deposit yang diterima Crossref; pending + terisi = menunggu hasil proses',
  `doi_deposit_mode` VARCHAR(20) NULL COMMENT 'test | production: server tujuan kiriman terakhir',
  `doi_deposited_at` TIMESTAMP NULL,
  `doi_last_error` TEXT NULL,
  `language` VARCHAR(50) NULL COMMENT 'ISO, mis. id, en',
  `license_url` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ameta_submission_unique` (`submission_id`),
  UNIQUE KEY `ameta_doi_unique` (`doi`),
  CONSTRAINT `ameta_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `issues` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `journal_id` BIGINT UNSIGNED NOT NULL,
  `volume` VARCHAR(50) NOT NULL,
  `number` VARCHAR(50) NOT NULL,
  `year` SMALLINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NULL,
  `description` TEXT NULL,
  `cover_image` VARCHAR(255) NULL COMMENT 'Sampul edisi; NULL = memakai sampul jurnal',
  `status` VARCHAR(50) NOT NULL DEFAULT 'draft' COMMENT 'draft | scheduled | published | archived',
  `published_at` TIMESTAMP NULL,
  `auto_publish_error` VARCHAR(500) NULL COMMENT 'Alasan terakhir penerbitan otomatis gagal; NULL bila tidak ada',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `issues_journal_vol_num_year_unique` (`journal_id`, `volume`, `number`, `year`),
  CONSTRAINT `issues_journal_fk` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `issue_articles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `issue_id` BIGINT UNSIGNED NOT NULL,
  `submission_id` BIGINT UNSIGNED NOT NULL COMMENT 'Unik: satu artikel satu edisi',
  `sequence` INT UNSIGNED NOT NULL DEFAULT 1,
  `page_start` VARCHAR(20) NULL,
  `page_end` VARCHAR(20) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ia_submission_unique` (`submission_id`),
  KEY `ia_issue_sequence_index` (`issue_id`, `sequence`),
  CONSTRAINT `ia_issue_fk` FOREIGN KEY (`issue_id`) REFERENCES `issues` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ia_submission_fk` FOREIGN KEY (`submission_id`) REFERENCES `submissions` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;