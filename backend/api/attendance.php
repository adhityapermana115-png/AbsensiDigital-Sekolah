<?php require __DIR__.'/../bootstrap.php'; require __DIR__.'/../input.php';
$m=$_SERVER['REQUEST_METHOD']; $me=auth($m==='GET'?[]:['superadmin','admin','guru']);
if($m==='GET') out(saring(q('SELECT id,student_id,tanggal,masuk,pulang,status,metode FROM attendance ORDER BY tanggal DESC,masuk DESC')->fetchAll(),$me));
$d=body(); $act=$_GET['action']??'';
function jam($d,$k){ $v=str($d,$k,5); if($v===''||$v==='-') return '-'; if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$v)) out(['error'=>'Jam tidak valid'],422); return $v; }
try{
  if($m==='DELETE'){
    if($me['role']==='guru') out(['error'=>'Guru tidak boleh menghapus absensi'],403);
    q('DELETE FROM attendance WHERE id=?',[str($d,'id',40)]); logAct($me['id'],'Absensi dihapus'); out(['ok'=>true]);
  }
  if($m==='POST' && $act==='alpa'){
    foreach((array)($d['ids']??[]) as $sid){ if(!is_string($sid)) continue; cekSiswa($me,$sid);
      q("INSERT IGNORE INTO attendance(id,student_id,tanggal,status,metode) VALUES(?,?,?,'Alpa','Manual')",[bin2hex(random_bytes(12)),$sid,tanggal($d)]); }
    logAct($me['id'],'Absensi ditutup (Alpa)'); out(['ok'=>true]);
  }
  if($m!=='POST' && $m!=='PUT') out(['error'=>'Metode tidak didukung'],405);
  $sid=str($d,'siswaId',40); cekSiswa($me,$sid);
  if($act==='scan'){ $st=catat($sid,'Scan Wajah'); logAct($me['id'],'Scan wajah'); out(['ok'=>true,'status'=>$st]); }
  $status=str($d,'status',20); if(!in_array($status,['Hadir','Terlambat','Izin','Sakit','Alpa'],true)) out(['error'=>'Status tidak valid'],422);
  $v=[$sid,tanggal($d),jam($d,'masuk'),jam($d,'pulang'),$status,($d['metode']??'')==='Scan Wajah'?'Scan Wajah':'Manual'];
  if($m==='PUT'){
    $id=str($d,'id',40); $lama=q('SELECT student_id FROM attendance WHERE id=?',[$id])->fetchColumn();
    if(!$lama) out(['error'=>'Data tidak ditemukan'],404); cekSiswa($me,$lama);
    q('UPDATE attendance SET student_id=?,tanggal=?,masuk=?,pulang=?,status=?,metode=? WHERE id=?',[...$v,$id]);
  } else {
    $sql='INSERT INTO attendance(id,student_id,tanggal,masuk,pulang,status,metode) VALUES(?,?,?,?,?,?,?)';
    if($act==='scan') $sql.=' ON DUPLICATE KEY UPDATE masuk=VALUES(masuk),pulang=VALUES(pulang),status=VALUES(status),metode=VALUES(metode)';
    q($sql,[bin2hex(random_bytes(12)),...$v]);
  }
  logAct($me['id'],'Absensi disimpan'); out(['ok'=>true]);
}catch(PDOException $e){
  if($e->getCode()==='23000') out(['error'=>'Siswa ini sudah punya absensi pada tanggal tersebut'],409);
  error_log($e->getMessage()); out(['error'=>'Kesalahan server'],500);
}
