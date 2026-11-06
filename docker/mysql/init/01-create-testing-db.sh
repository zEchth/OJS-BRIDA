#!/bin/bash
# Dijalankan otomatis oleh image mysql HANYA saat volume data masih kosong (inisialisasi pertama).
# Membuat database tes terpisah agar `php artisan test` tidak menyentuh data pengembangan.
set -e
mysql -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE DATABASE IF NOT EXISTS \`ojs_testing\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON \`ojs_testing\`.* TO '${MYSQL_USER}'@'%';
FLUSH PRIVILEGES;
SQL
