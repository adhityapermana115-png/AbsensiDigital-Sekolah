<?php /* validasi bersama */
function teks($d, $k, $max = 120)
{
  $v = str($d, $k, $max);
  if (strpbrk($v, '<>') !== false)
    out(['error' => "Input $k tidak boleh memakai < atau >"], 422);
  return $v;
}
function password($d)
{
  $p = (string) ($d['password'] ?? '');
  $min = max(6, (int) (aturan()['pwMin'] ?? 8));
  if (strlen($p) < $min)
    out(['error' => "Password minimal $min karakter"], 422);
  return password_hash($p, PASSWORD_DEFAULT);
}
function tanggal($d)
{
  $v = str($d, 'tanggal', 10);
  if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $m) || !checkdate($m[2], $m[3], $m[1]))
    out(['error' => 'Tanggal tidak valid'], 422);
  return $v;
}
/* id siswa yang boleh diakses: null = semua (admin) */
function siswaBoleh($me)
{
  if ($me['role'] === 'siswa')
    return [$me['student_id']];
  if ($me['role'] !== 'guru')
    return null;
  $t = json_decode((string) q('SELECT data FROM teachers WHERE id=?', [$me['teacher_id']])->fetchColumn(), true);
  $ids = $t['kelas'] ?? [];
  foreach (q('SELECT id,data FROM classes') as $c)
    if ((json_decode($c['data'], true)['wali'] ?? '') === $me['teacher_id'])
      $ids[] = $c['id'];
  if (!$ids)
    return [];
  return q('SELECT id FROM students WHERE class_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', array_values($ids))->fetchAll(PDO::FETCH_COLUMN);
}
function cekSiswa($me, $sid)
{
  $b = siswaBoleh($me);
  if ($b !== null && !in_array($sid, $b, true))
    out(['error' => 'Siswa ini di luar akses Anda'], 403);
}
function saring($rows, $me)
{
  $b = siswaBoleh($me);
  return $b === null ? $rows : array_values(array_filter($rows, fn($r) => in_array($r['student_id'], $b, true)));
}
