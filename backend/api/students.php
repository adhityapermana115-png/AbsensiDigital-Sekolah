<?php require __DIR__.'/../bootstrap.php'; require __DIR__.'/../input.php';
$m=$_SERVER['REQUEST_METHOD']; $me=auth($m==='GET'?[]:['superadmin','admin']);
if($m==='GET'){
  $sql='SELECT s.id,s.nisn,s.nama,s.class_id,s.data,a.id AS account_id,a.username,a.status AS account_status
        FROM students s LEFT JOIN accounts a ON a.student_id=s.id';
  if($me['role']==='siswa') out(q("$sql WHERE s.id=?",[$me['student_id']])->fetchAll());
  if($me['role']==='guru'){ // guru hanya melihat kelas yang diampu / diwalikan
    $t=json_decode((string)q('SELECT data FROM teachers WHERE id=?',[$me['teacher_id']])->fetchColumn(),true);
    $ids=$t['kelas']??[];
    foreach(q('SELECT id,data FROM classes') as $c) if((json_decode($c['data'],true)['wali']??'')===$me['teacher_id']) $ids[]=$c['id'];
    out($ids?q("$sql WHERE s.class_id IN (".implode(',',array_fill(0,count($ids),'?')).") ORDER BY s.nama",array_values($ids))->fetchAll():[]);
  }
  out(q("$sql ORDER BY s.nama")->fetchAll());
}
$d=body();
try{
  $act=$_GET['action']??'';
  if($m==='DELETE'){ q('DELETE FROM students WHERE id=?',[str($d,'id',40)]); logAct($me['id'],'Siswa dihapus'); out(['ok'=>true]); }
  if($m==='PUT' && $act==='password'){
    q('UPDATE accounts SET password_hash=?,failed=0,locked_until=NULL WHERE student_id=?',[password($d),str($d,'id',40)]);
    logAct($me['id'],'Password siswa diubah'); out(['ok'=>true]);
  }
  if($m==='PUT' && $act==='status'){
    q('UPDATE accounts SET status=? WHERE student_id=?',[($d['status']??'')==='Aktif'?'Aktif':'Nonaktif',str($d,'id',40)]);
    logAct($me['id'],'Status akun siswa diubah'); out(['ok'=>true]);
  }
  if($m!=='POST' && $m!=='PUT') out(['error'=>'Metode tidak didukung'],405);
  $nama=teks($d,'nama'); $nisn=str($d,'nisn',20); $class=str($d,'class_id',40)?:null;
  if($nama===''||!ctype_digit($nisn)) out(['error'=>'Nama wajib dan NISN harus angka'],422);
  $data=json_encode(['jk'=>($d['jk']??'')==='P'?'P':'L','email'=>teks($d,'email'),'telp'=>teks($d,'telp',30),
    'status'=>($d['status']??'')==='Nonaktif'?'Nonaktif':'Aktif']);
  $pdo->beginTransaction();
  if($m==='PUT'){
    $id=str($d,'id',40);
    $old=q('SELECT nisn FROM students WHERE id=?',[$id])->fetchColumn(); // username mengikuti NISN
    q('UPDATE accounts SET username=? WHERE student_id=? AND username=?',[$nisn,$id,$old]);
    q('UPDATE students SET nisn=?,nama=?,class_id=?,data=? WHERE id=?',[$nisn,$nama,$class,$data,$id]);
    q('UPDATE accounts SET nama=? WHERE student_id=?',[$nama,$id]);
  } else {
    $id=bin2hex(random_bytes(12));
    q('INSERT INTO students(id,nisn,nama,class_id,data) VALUES(?,?,?,?,?)',[$id,$nisn,$nama,$class,$data]);
  }
  if(!empty($d['akun'])){
    $u=teks($d,'username',60)?:$nisn;
    q("INSERT INTO accounts(id,nama,username,password_hash,role,student_id) VALUES(?,?,?,?,'siswa',?)",
      [bin2hex(random_bytes(12)),$nama,$u,password($d),$id]);
  }
  logAct($me['id'],"Data siswa $nama disimpan"); $pdo->commit(); out(['id'=>$id]);
}catch(PDOException $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  if($e->getCode()==='23000') out(['error'=>'NISN/username sudah dipakai atau kelas tidak ditemukan'],409);
  error_log($e->getMessage()); out(['error'=>'Kesalahan server'],500);
}
