-- Jalankan SETELAH schema.sql berhasil diimpor.
-- Akun ini hanya untuk instalasi/demo baru. Ganti password setelah login pertama.
INSERT INTO accounts (id, nama, username, password_hash, role, status)
VALUES (
  'demo-admin-001',
  'Administrator Demo',
  'admin.demo',
  '$2y$12$TwHcVWFXmnR6dYPM6jgwyO/BYLJE1zKJLjamIos6Tva1PNDd1OLsO',
  'superadmin',
  'Aktif'
);
