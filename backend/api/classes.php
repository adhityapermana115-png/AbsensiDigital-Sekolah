<?php require __DIR__.'/../bootstrap.php';
$m=$_SERVER['REQUEST_METHOD']; $me=auth($m==='GET'?[]:['superadmin','admin']);
if($m==='GET') out(q('SELECT id,nama,data FROM classes ORDER BY nama')->fetchAll());
$d=body();
try{
  if($m==='DELETE'){
    $id=str($d,'id',40);
    if(q('SELECT COUNT(*) FROM students WHERE class_id=?',[$id])->fetchColumn()>0) out(['error'=>'Kelas masih memiliki siswa'],409);
    q('DELETE FROM classes WHERE id=?',[$id]); logAct($me['id'],'Kelas dihapus'); out(['ok'=>true]);
  }
  if($m!=='POST' && $m!=='PUT') out(['error'=>'Metode tidak didukung'],405);
  $t=str($d,'tingkat',2); $j=str($d,'jurusan',10); $w=str($d,'wali',40);
  if(!in_array($t,['10','11','12'],true) || !in_array($j,['DKV','TJKT','RPL'],true)) out(['error'=>'Tingkat/jurusan tidak valid'],422);
  $nama="$t $j"; $data=json_encode(['tingkat'=>$t,'jurusan'=>$j,'wali'=>$w]);
  if($m==='PUT') q('UPDATE classes SET nama=?,data=? WHERE id=?',[$nama,$data,str($d,'id',40)]);
  else q('INSERT INTO classes(id,nama,data) VALUES(?,?,?)',[bin2hex(random_bytes(12)),$nama,$data]);
  logAct($me['id'],"Kelas $nama disimpan"); out(['ok'=>true]);
}catch(PDOException $e){
  if($e->getCode()==='23000') out(['error'=>'Kelas sudah ada'],409);
  error_log($e->getMessage()); out(['error'=>'Kesalahan server'],500);
}
