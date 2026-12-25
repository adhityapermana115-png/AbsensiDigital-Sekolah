<?php
// Salin file ini menjadi config.php lalu sesuaikan dengan database hosting/lokal.
return [
  'dsn' => 'mysql:host=localhost;dbname=attendance_app;charset=utf8mb4',
  'user' => 'root',
  'pass' => '',
  'origins' => ['http://localhost', 'http://127.0.0.1'],
  'setup_key' => 'GANTI_DENGAN_RANDOM_SECRET_PANJANG',
];
