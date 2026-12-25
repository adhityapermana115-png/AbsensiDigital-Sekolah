<?php require __DIR__.'/../bootstrap.php';
$act=$_GET['action']??'me'; $post=$_SERVER['REQUEST_METHOD']==='POST';
if($act==='login' && $post){
  if(stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0) out(['error'=>'Format ditolak'],415);
  $d=body(); $u=str($d,'username',60); $p=(string)($d['password']??'');
  $a=q('SELECT *, locked_until>NOW() AS locked FROM accounts WHERE username=?',[$u])->fetch();
  if($a && $a['locked']) out(['error'=>'Terlalu banyak percobaan. Coba lagi nanti.'],429);
  if(!$a || !password_verify($p,$a['password_hash'])){
    if($a){ $s=aturan(); $n=max(3,(int)($s['maksCoba']??5))-1; $mnt=max(1,(int)($s['kunci']??15));
    q("UPDATE accounts SET locked_until=IF(failed>=$n,NOW()+INTERVAL $mnt MINUTE,NULL), failed=IF(failed>=$n,0,failed+1) WHERE id=?",[$a['id']]); }
    out(['error'=>'Username/NISN atau password salah.'],401);
  }
  if($a['status']!=='Aktif') out(['error'=>'Akun Anda nonaktif. Silakan hubungi admin sekolah.'],403);
  if((($d['portal']??'')==='siswa')!==($a['role']==='siswa')) out(['error'=>$a['role']==='siswa'?'Siswa masuk lewat halaman login siswa.':'Halaman ini khusus siswa.'],403);
  if($a['role']==='siswa'){
    $k=is_string($_COOKIE['smk_hp']??null)?$_COOKIE['smk_hp']:bin2hex(random_bytes(32)); $h=hash('sha256',$k);
    q('UPDATE accounts SET device_hash=?, bound_at=NOW() WHERE id=? AND device_hash IS NULL',[$h,$a['id']]); // klaim pertama, atomik
    if(q('SELECT device_hash FROM accounts WHERE id=?',[$a['id']])->fetchColumn()!==$h) out(['error'=>'Akun ini sudah terikat di perangkat lain. Hubungi admin.'],403);
    q('UPDATE accounts SET device_name=? WHERE id=?',[namaHp(),$a['id']]);
    setcookie('smk_hp',$k,['expires'=>time()+31536000,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'httponly'=>true,'samesite'=>'Lax']);
  }
  q('UPDATE accounts SET failed=0, locked_until=NULL WHERE id=?',[$a['id']]);
  session_regenerate_id(true);
  $_SESSION=['uid'=>$a['id'],'seen'=>time(),'csrf'=>bin2hex(random_bytes(32))];
  logAct($a['id'],"Login {$a['username']}");
  if($a['role']==='siswa'||!empty($d['ingat'])) ingat($a);
  // langsung balas di sini: auth() akan meminta token CSRF yang belum dimiliki browser
  $user=array_intersect_key($a,array_flip(['id','nama','username','role','status','student_id','teacher_id']));
  out(['user'=>$user,'csrf'=>$_SESSION['csrf']]);
}
if($act==='logout' && $post){ auth(); lupakan(); $_SESSION=[]; session_destroy(); out(['ok'=>true]); }
$me=auth(); out(['user'=>$me,'csrf'=>$_SESSION['csrf']]);
