# Absensi Digital

Sistem manajemen kehadiran berbasis web untuk institusi pendidikan. Source code ini telah dibuat generik agar dapat digunakan sebagai dasar pengembangan dan demonstrasi.

## NOTED!!!!
Untuk kelas hanya ada "TJKT" "DKV" dan "RPL"
Jika ingin custom kelas sendiri bisa custom melalui VS CODE

## Fitur
- Login dan hak akses administrator, guru, dan siswa
- Pengelolaan data akun, guru, siswa, dan kelas
- Pencatatan kehadiran dan rekap laporan
- QR Code dan fitur pemindaian yang tersedia pada aplikasi
- Pengajuan izin
- Backend PHP dan database MySQL

## Teknologi
HTML, CSS, JavaScript, PHP, dan MySQL.

## Instalasi singkat
1. Siapkan PHP dan MySQL (misalnya melalui XAMPP).
2. Buat database bernama `attendance_app`.
3. Impor `backend/schema.sql` melalui phpMyAdmin.
4. Salin `backend/config.example.php` menjadi `backend/config.php`.
5. Isi kredensial database pada `backend/config.php`.
6. Impor `backend/demo-admin.sql` untuk membuat akun demo.
7. Jalankan proyek melalui server lokal yang mendukung PHP.

## Akun demo instalasi baru
- **Username:** `admin.demo`
- **Password:** `DemoAbsensi2026!`

Akun tersebut dibuat oleh `backend/demo-admin.sql` dan hanya berlaku setelah file SQL itu diimpor ke database baru. Jika sebelumnya sudah mengimpor `schema.sql` versi lama, jalankan `backend/migrate.sql` (sintaks MariaDB, bawaan XAMPP).

Jangan gunakan password demo untuk website produksi. Ganti password setelah login pertama.

## Keamanan
- Jangan unggah `backend/config.php`, file `.env`, token, atau kredensial produksi.
- Jangan gunakan akun demo sebagai akun administrator website resmi.
- Aktifkan HTTPS pada hosting produksi.
- Tinjau konfigurasi cookie sesi dan CORS sebelum deployment.

## Lisensi
Tambahkan file lisensi sesuai ketentuan penggunaan source code Anda.
