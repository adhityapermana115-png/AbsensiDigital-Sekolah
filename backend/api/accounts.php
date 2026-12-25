<?php require __DIR__.'/../bootstrap.php'; require __DIR__.'/../input.php';
$m=$_SERVER['REQUEST_METHOD']; $act=$_GET['action']??'';
$me=auth($act==='contact'?['guru','siswa']:['superadmin','admin']);
if($m==='GET') out(q('SELECT id,nama,username,role,status,student_id,teacher_id,DATE(created_at) AS dibuat,device_hash IS NOT NULL AS terikat,device_name,lat,lng,lok_at FROM accounts ORDER BY nama')->fetchAll());
$d=body(); $super=$me['role']==='superadmin';
try{
  if($act==='contact'){ // guru/siswa hanya mengubah email & telepon miliknya
    [$tb,$id]=$me['role']==='guru'?['teachers',$me['teacher_id']]:['students',$me['student_id']];
    $x=json_decode((string)q("SELECT data FROM $tb WHERE id=?",[$id])->fetchColumn(),true)?:[];
    $x['email']=teks($d,'email'); $x['telp']=teks($d,'telp',30);
    q("UPDATE $tb SET data=? WHERE id=?",[json_encode($x),$id]); out(['ok'=>true]);
  }
  if($act==='self'){
    $nama=teks($d,'nama'); $u=teks($d,'username',60);
    if($nama===''||$u==='') out(['error'=>'Nama dan username wajib diisi'],422);
    $hash=($d['password']??'')!==''?password($d):null;
    q('UPDATE accounts SET nama=?,username=?,password_hash=COALESCE(?,password_hash) WHERE id=?',[$nama,$u,$hash,$me['id']]);
    out(['ok'=>true]);
  }
  if($m==='POST'){
    $role=str($d,'role',12); $nama=teks($d,'nama'); $u=teks($d,'username',60);
    if($nama===''||$u==='') out(['error'=>'Nama dan username wajib diisi'],422);
    if(!in_array($role,$super?['admin','guru','siswa']:['guru','siswa'],true)) out(['error'=>'Hanya super admin yang dapat membuat akun admin'],403);
    q('INSERT INTO accounts(id,nama,username,password_hash,role,status) VALUES(?,?,?,?,?,?)',
      [bin2hex(random_bytes(12)),$nama,$u,password($d),$role,($d['status']??'')==='Nonaktif'?'Nonaktif':'Aktif']);
    logAct($me['id'],"Akun $u dibuat"); out(['ok'=>true]);
  }
  $id=str($d,'id',40); $t=q('SELECT * FROM accounts WHERE id=?',[$id])->fetch();
  if(!$t) out(['error'=>'Akun tidak ditemukan'],404);
  if(!$super && in_array($t['role'],['admin','superadmin'],true) && $id!==$me['id']) out(['error'=>'Hanya super admin yang dapat mengubah akun admin'],403);
  $self=$id===$me['id'];
  if($m==='DELETE'){
    if($self||$t['role']==='superadmin') out(['error'=>'Akun ini tidak boleh dihapus'],403);
    q('DELETE FROM accounts WHERE id=?',[$id]);
  } elseif($m==='PUT' && $act==='password'){
    q('UPDATE accounts SET password_hash=?,failed=0,locked_until=NULL WHERE id=?',[password($d),$id]);
  } elseif($m==='PUT' && $act==='unbind'){
    q('UPDATE accounts SET device_hash=NULL,bound_at=NULL WHERE id=?',[$id]);
  } elseif($m==='PUT' && $act==='status'){
    if($self||$t['role']==='superadmin') out(['error'=>'Akun ini tidak boleh dinonaktifkan'],403);
    q('UPDATE accounts SET status=? WHERE id=?',[($d['status']??'')==='Aktif'?'Aktif':'Nonaktif',$id]);
  } elseif($m==='PUT'){
    $nama=teks($d,'nama'); $u=teks($d,'username',60); $role=str($d,'role',12); $st=($d['status']??'')==='Nonaktif'?'Nonaktif':'Aktif';
    if($nama===''||$u==='') out(['error'=>'Nama dan username wajib diisi'],422);
    if($role!==$t['role']){
      if($self||$t['student_id']||$t['teacher_id']||!in_array($role,$super?['admin','guru','siswa']:['guru','siswa'],true)) out(['error'=>'Role akun ini tidak bisa diubah'],403);
    }
    if(($self||$t['role']==='superadmin') && $st!=='Aktif') out(['error'=>'Akun ini tidak boleh dinonaktifkan'],403);
    q('UPDATE accounts SET nama=?,username=?,role=?,status=? WHERE id=?',[$nama,$u,$role,$st,$id]);
  } else out(['error'=>'Metode tidak didukung'],405);
  logAct($me['id'],"Akun {$t['username']} diperbarui"); out(['ok'=>true]);
}catch(PDOException $e){
  if($e->getCode()==='23000') out(['error'=>'Username sudah dipakai'],409);
  error_log($e->getMessage()); out(['error'=>'Kesalahan server'],500);
}
