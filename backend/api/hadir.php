<?php require __DIR__.'/../bootstrap.php';
$me=auth(); $m=$_SERVER['REQUEST_METHOD']; $d=body(); $s=aturan();
if(in_array($me['role'],['superadmin','admin'],true)){
  if($m==='GET') out((object)q('SELECT student_id,hp FROM ortu')->fetchAll(PDO::FETCH_KEY_PAIR));
  $sid=str($d,'siswaId',40); $hp=preg_replace('/\D/','',str($d,'hp',20));
  if($hp==='') q('DELETE FROM ortu WHERE student_id=?',[$sid]);
  elseif(strlen($hp)<9) out(['error'=>'Nomor tidak valid'],422);
  else q('REPLACE INTO ortu VALUES(?,?)',[$sid,$hp]);
  out(['ok'=>true]);
}
if($me['role']!=='siswa') out(['error'=>'Akses ditolak'],403);
$sid=$me['student_id']; $aktif=is_numeric($s['lat']??'')&&is_numeric($s['lng']??''); $radius=max(10,(int)($s['radius']??100));
$hari=fn()=>q('SELECT status,masuk FROM attendance WHERE student_id=? AND tanggal=?',[$sid,date('Y-m-d')])->fetch()?:null;
if($m==='GET') out(['aktif'=>$aktif,'radius'=>$radius,'hari'=>$hari()]);
$dv=q('SELECT device_hash FROM accounts WHERE id=?',[$me['id']])->fetchColumn();
if($dv!==hash('sha256',(string)($_COOKIE['smk_hp']??''))) out(['error'=>'Perangkat ini tidak terikat dengan akun'],403);
$la=$d['lat']??null; $ln=$d['lng']??null;
if(!is_numeric($la)||!is_numeric($ln)||abs($la)>90||abs($ln)>180) out(['error'=>'Lokasi tidak terbaca'],422);
q('UPDATE accounts SET lat=?,lng=?,lok_at=NOW() WHERE id=?',[$la,$ln,$me['id']]);
if(($d['aksi']??'')!=='absen') out(['ok'=>true]);
if(!$aktif) out(['error'=>'Titik lokasi sekolah belum diatur admin'],409);
if((float)($d['akurasi']??9999)>100) out(['error'=>'GPS kurang akurat. Coba di tempat terbuka.'],409);
$jarak=round(meter((float)$la,(float)$ln,(float)$s['lat'],(float)$s['lng']));
if($jarak>$radius) out(['error'=>"Di luar area absen: $jarak m dari titik sekolah (maks $radius m)"],409);
$w=$d['wajah']??null; if(!is_array($w)||count($w)!==128) out(['error'=>'Data wajah tidak valid'],422);
$cocok=false;
foreach(q('SELECT descriptor FROM face_samples WHERE student_id=?',[$sid])->fetchAll() as $r){
  $v=json_decode($r['descriptor'],true); $j=0; for($i=0;$i<128;$i++) $j+=((float)$w[$i]-(float)($v[$i]??0))**2;
  if(sqrt($j)<0.5){$cocok=true;break;} }
if(!$cocok) out(['error'=>'Wajah tidak cocok atau belum didaftarkan'],403);
$st=catat($sid,'Lokasi + Wajah'); out(['ok'=>true,'status'=>$st,'jarak'=>$jarak]);
