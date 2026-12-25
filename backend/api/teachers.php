<?php require __DIR__.'/../bootstrap.php'; require __DIR__.'/../input.php';
$m=$_SERVER['REQUEST_METHOD']; $me=auth($m==='GET'?['superadmin','admin','guru']:['superadmin','admin']);
if($m==='GET'){
  $rows=q('SELECT t.id,t.nama,t.data,a.id AS account_id FROM teachers t LEFT JOIN accounts a ON a.teacher_id=t.id ORDER BY t.nama')->fetchAll();
  if($me['role']==='guru') foreach($rows as &$r) if($r['id']!==$me['teacher_id']){ // kontak guru lain disembunyikan
    $x=json_decode($r['data'],true); unset($x['email'],$x['telp'],$x['nip']); $r['data']=json_encode($x); }
  out($rows);
}
$d=body();
try{
  if($m==='DELETE'){ q('DELETE FROM teachers WHERE id=?',[str($d,'id',40)]); logAct($me['id'],'Guru dihapus'); out(['ok'=>true]); }
  if($m!=='POST' && $m!=='PUT') out(['error'=>'Metode tidak didukung'],405);
  $nama=teks($d,'nama'); $nip=teks($d,'nip',40); $id=$m==='PUT'?str($d,'id',40):bin2hex(random_bytes(12));
  if($nama===''||$nip==='') out(['error'=>'Nama dan NIP wajib diisi'],422);
  $oldNip=null;
  foreach(q('SELECT id,data FROM teachers') as $t){ $n=json_decode($t['data'],true)['nip']??'';
    if($t['id']===$id) $oldNip=$n; elseif($n===$nip) out(['error'=>'NIP sudah terdaftar'],409); }
  $data=json_encode(['nip'=>$nip,'jk'=>($d['jk']??'')==='P'?'P':'L','email'=>teks($d,'email'),'telp'=>teks($d,'telp',30),
    'mapel'=>teks($d,'mapel'),'jabatan'=>teks($d,'jabatan',60),'kelas'=>array_values(array_filter((array)($d['kelas']??[]),'is_string')),
    'status'=>($d['status']??'')==='Nonaktif'?'Nonaktif':'Aktif']);
  $pdo->beginTransaction();
  if($m==='PUT'){
    q('UPDATE teachers SET nama=?,data=? WHERE id=?',[$nama,$data,$id]);
    q('UPDATE accounts SET nama=? WHERE teacher_id=?',[$nama,$id]);
    if($oldNip!==null) q('UPDATE accounts SET username=? WHERE teacher_id=? AND username=?',[$nip,$id,$oldNip]);
  } else q('INSERT INTO teachers(id,nama,data) VALUES(?,?,?)',[$id,$nama,$data]);
  if(!empty($d['akun'])){
    $u=teks($d,'username',60); if($u==='') out(['error'=>'Username wajib diisi'],422);
    q("INSERT INTO accounts(id,nama,username,password_hash,role,teacher_id) VALUES(?,?,?,?,'guru',?)",[bin2hex(random_bytes(12)),$nama,$u,password($d),$id]);
  }
  logAct($me['id'],"Data guru $nama disimpan"); $pdo->commit(); out(['id'=>$id]);
}catch(PDOException $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  if($e->getCode()==='23000') out(['error'=>'Username sudah dipakai'],409);
  error_log($e->getMessage()); out(['error'=>'Kesalahan server'],500);
}
