<?php require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../input.php';
$m = $_SERVER['REQUEST_METHOD'];
$me = auth($m === 'GET' ? [] : ['superadmin', 'admin']);
$keys = ['sekolah', 'alamat', 'email', 'telp', 'masuk', 'pulang', 'batas', 'alpa', 'hari', 'tahun', 'semester', 'loginSiswa', 'loginGuru', 'pwMin', 'statusBaru', 'npsn', 'kepsek', 'kota', 'provinsi', 'kodepos', 'website', 'deskripsi', 'namaApp', 'warna', 'pengumuman', 'libur', 'mulaiScan', 'sesi', 'maksCoba', 'kunci', 'lat', 'lng', 'radius', 'waToken'];
if ($m === 'GET')
  out((object) array_filter(q('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR), fn($k) => ($k !== 'waToken' || in_array($me['role'], ['superadmin', 'admin'], true)) && (!str_starts_with($k, 'foto_') || $k === "foto_{$me['id']}"), ARRAY_FILTER_USE_KEY));
if ($m !== 'PUT')
  out(['error' => 'Metode tidak didukung'], 405);
$d = body();
foreach ($keys as $k)
  if (isset($d[$k]))
    q('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, teks($d, $k, 255)]);
if (!empty($d['reset'])) {
  q("DELETE FROM settings WHERE k<>'alpa_sampai'");
  foreach (['sekolah' => 'Institusi Pendidikan', 'masuk' => '07:00', 'batas' => '15', 'alpa' => '30', 'hari' => 'Senin – Jumat', 'pwMin' => '8'] as $k => $v)
    simpanSet($k, $v);
  logAct($me['id'], 'Reset pengaturan');
  out(['ok' => true]);
}
foreach (['logo' => 'logo', 'foto' => "foto_{$me['id']}"] as $in => $k)
  if (isset($d[$in])) {
    $v = $d[$in];
    if (!is_string($v) || strlen($v) > 300000 || ($v !== '' && !preg_match('#^data:image/(png|jpeg);base64,[A-Za-z0-9+/=]+$#D', $v)))
      out(['error' => 'Gambar tidak valid'], 422);
    simpanSet($k, $v);
  }
logAct($me['id'], 'Pengaturan sekolah diperbarui');
out(['ok' => true]);
