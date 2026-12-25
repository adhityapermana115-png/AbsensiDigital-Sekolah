<?php require __DIR__.'/../bootstrap.php'; require __DIR__.'/../input.php';
$m=$_SERVER['REQUEST_METHOD']; $me=auth();
if($m==='GET') out(saring(q('SELECT id,student_id,tanggal,jenis,alasan,lampiran,status,data FROM permissions ORDER BY tanggal DESC,id')->fetchAll(),$me));
$d=body();
try{
  if($m==='POST'){ // siswa mengajukan untuk dirinya sendiri
    if($me['role']!=='siswa') out(['error'=>'Hanya siswa yang dapat mengajukan'],403);
    $jenis=($d['jenis']??'')==='Sakit'?'Sakit':'Izin'; $alasan=teks($d,'alasan',500); if($alasan==='') out(['error'=>'Alasan wajib diisi'],422);
    q("INSERT INTO permissions(id,student_id,tanggal,jenis,alasan,lampiran,status) VALUES(?,?,?,?,?,?,'Menunggu')",
      [bin2hex(random_bytes(12)),$me['student_id'],tanggal($d),$jenis,$alasan,teks($d,'lampiran',200)?:'-']);
    logAct($me['id'],"{$me['nama']} mengajukan ".strtolower($jenis)); out(['ok'=>true]);
  }
  $z=q('SELECT * FROM permissions WHERE id=?',[str($d,'id',40)])->fetch();
  if(!$z) out(['error'=>'Pengajuan tidak ditemukan'],404);
  cekSiswa($me,$z['student_id']);
  if($z['status']!=='Menunggu') out(['error'=>'Pengajuan sudah diproses'],409);
  if($m==='DELETE'){
    if($me['role']!=='siswa') out(['error'=>'Hanya pengaju yang dapat membatalkan'],403);
    q('DELETE FROM permissions WHERE id=?',[$z['id']]); out(['ok'=>true]);
  }
  if($m!=='PUT') out(['error'=>'Metode tidak didukung'],405);
  if($me['role']==='siswa') out(['error'=>'Akses ditolak'],403);
  $ok=($d['status']??'')==='Disetujui';
  $pdo->beginTransaction();
  q('UPDATE permissions SET status=?,data=? WHERE id=?',[$ok?'Disetujui':'Ditolak',json_encode(['diproses'=>$me['nama']]),$z['id']]);
  if($ok) q("INSERT INTO attendance(id,student_id,tanggal,status,metode) VALUES(?,?,?,?,'Manual')
    ON DUPLICATE KEY UPDATE status=VALUES(status),masuk='-',pulang='-'",[bin2hex(random_bytes(12)),$z['student_id'],$z['tanggal'],$z['jenis']]);
  logAct($me['id'],"Pengajuan izin ".($ok?'disetujui':'ditolak')); $pdo->commit(); out(['ok'=>true]);
}catch(PDOException $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  error_log($e->getMessage()); out(['error'=>'Kesalahan server'],500);
}
