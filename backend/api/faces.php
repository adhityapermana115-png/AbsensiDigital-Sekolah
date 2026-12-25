<?php require __DIR__.'/../bootstrap.php'; require __DIR__.'/../input.php';
$m=$_SERVER['REQUEST_METHOD']; $me=auth();
if($m==='GET' && $me['role']==='siswa') out(q('SELECT student_id FROM face_samples WHERE student_id=?',[$me['student_id']])->fetchAll()); // tanpa data biometrik
if($m==='GET') out(saring(q('SELECT student_id,descriptor FROM face_samples ORDER BY id')->fetchAll(),$me));
$d=body(); $sid=str($d,'siswaId',40); cekSiswa($me,$sid);
if($m==='POST' && $me['role']!=='siswa') out(['error'=>'Wajah hanya didaftarkan oleh siswa sendiri'],403);
if($m==='DELETE' && !in_array($me['role'],['superadmin','admin'],true)) out(['error'=>'Khusus admin'],403);
if($m==='POST' && q('SELECT COUNT(*) FROM face_samples WHERE student_id=?',[$sid])->fetchColumn()) out(['error'=>'Wajah sudah terdaftar. Minta admin untuk reset.'],409);
if($m!=='POST' && $m!=='DELETE') out(['error'=>'Metode tidak didukung'],405);
$s=$m==='POST'?($d['samples']??null):[];
if($m==='POST'){
  if(!is_array($s)||count($s)<1||count($s)>10) out(['error'=>'Sampel wajah tidak valid'],422);
  foreach($s as $v) if(!is_array($v)||count($v)!==128||count(array_filter($v,fn($n)=>is_int($n)||is_float($n)))!==128) out(['error'=>'Sampel wajah tidak valid'],422);
}
try{
  $pdo->beginTransaction();
  q('DELETE FROM face_samples WHERE student_id=?',[$sid]);
  foreach($s as $v) q('INSERT INTO face_samples(student_id,descriptor) VALUES(?,?)',[$sid,json_encode(array_values($v))]);
  logAct($me['id'],$m==='POST'?'Wajah siswa didaftarkan':'Data wajah dihapus'); $pdo->commit(); out(['ok'=>true]);
}catch(PDOException $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  error_log($e->getMessage()); out(['error'=>'Kesalahan server (tabel face_samples sudah ada?)'],500);
}
