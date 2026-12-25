<?php
// Error server tetap dibalas JSON agar penyebabnya terbaca; detail lengkap ada di log PHP
set_exception_handler(function($e){ error_log($e->getMessage()); http_response_code(500);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['error'=>'Kesalahan server. Periksa config.php, database, dan log PHP.']); });
if(!is_file(__DIR__.'/config.php')){ http_response_code(500); header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['error'=>'backend/config.php belum ada. Salin dari config.example.php.']); exit; }
$cfg = require __DIR__.'/config.php';
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
$o = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($o) {
  $p = parse_url($o); $asal = ($p['host'] ?? '').(isset($p['port']) ? ':'.$p['port'] : '');
  // Origin yang sama dengan server selalu boleh; lainnya harus terdaftar di config.php
  if ($asal !== ($_SERVER['HTTP_HOST'] ?? '') && !in_array($o, $cfg['origins'], true)) out(['error'=>'Origin ditolak'], 403);
  header("Access-Control-Allow-Origin: $o"); header('Access-Control-Allow-Credentials: true');
  header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token'); header('Vary: Origin');
}
if ($_SERVER['REQUEST_METHOD']==='OPTIONS') exit;
ini_set('session.use_strict_mode','1');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(['httponly'=>true,'secure'=>$isHttps,'samesite'=>'Lax','path'=>'/']);
session_start();
$pdo = new PDO($cfg['dsn'],$cfg['user'],$cfg['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);

function out($d,$c=200){ http_response_code($c); echo json_encode($d); exit; }
function q($sql,$p=[]){ global $pdo; $s=$pdo->prepare($sql); $s->execute($p); return $s; }
function body(){ $d=json_decode(file_get_contents('php://input'),true); return is_array($d)?$d:[]; }
function str($d,$k,$max=120){ $v=$d[$k]??''; if(!is_string($v)||strlen($v)>$max) out(['error'=>"Input $k tidak valid"],422); return trim($v); }
function csrf(){ if(!hash_equals($_SESSION['csrf']??'', $_SERVER['HTTP_X_CSRF_TOKEN']??'') || empty($_SESSION['csrf'])) out(['error'=>'Token CSRF tidak valid'],403); }
function auth(array $roles=[]){
  if(empty($_SESSION['uid'])||time()-($_SESSION['seen']??0)>60*max(5,(int)(aturan()['sesi']??120))) pulihkan();
  if(time()-($_SESSION['seen']??0)>60*max(5,(int)(aturan()['sesi']??120))) out(['error'=>'Sesi berakhir'],401);
  $a=q("SELECT id,nama,username,role,status,student_id,teacher_id FROM accounts WHERE id=? AND status='Aktif'",[$_SESSION['uid']??''])->fetch();
  if(!$a) out(['error'=>'Belum login'],401);
  if($roles && !in_array($a['role'],$roles,true)) out(['error'=>'Akses ditolak'],403);
  if($_SERVER['REQUEST_METHOD']!=='GET') csrf();
  $_SESSION['seen']=time(); tandaiAlpa(); return $a;
}
function logAct($uid,$m){ q('INSERT INTO activity_logs(account_id,msg) VALUES(?,?)',[$uid,substr($m,0,255)]); }
function aturan(){ $s=q('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR); $m=$s['masuk']??'07:00';
  return $s+['masuk'=>$m,'batas'=>15,'alpa'=>30,'hari'=>'Senin – Jumat']; }
function hariAktif($d,$s){ return !in_array($d,preg_split('/[\s,]+/',$s['libur']??''),true) && date('N',strtotime($d)) <= (str_contains($s['hari'],'Sabtu')?6:5); }
function waktuAlpa($d,$s){ return strtotime("$d {$s['masuk']}")+60*(int)$s['alpa']; }
function simpanSet($k,$v){ q('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)',[$k,$v]); }
function tandaiAlpa(){ $s=aturan(); $hari=date('Y-m-d');
  for($d=$s['alpa_sampai']??$hari; $d<=$hari && time()>=waktuAlpa($d,$s); $d=date('Y-m-d',strtotime("$d +1 day"))){
    if(hariAktif($d,$s)) foreach(q('SELECT id,data FROM students')->fetchAll() as $x)
      if((json_decode((string)$x['data'],true)['status']??'Aktif')==='Aktif')
        q("INSERT IGNORE INTO attendance(id,student_id,tanggal,status,metode) VALUES(?,?,?,'Alpa','Otomatis')",[bin2hex(random_bytes(12)),$x['id'],$d]);
    simpanSet('alpa_sampai',$d);
  }
}
// "Ingat saya": token acak di cookie, hanya hash-nya di database
function pulihkan(){ $t=$_COOKIE['smk_ingat']??''; if(!is_string($t)||$t==='') return;
  $r=q("SELECT a.*,r.sidik FROM remember r JOIN accounts a ON a.id=r.account_id WHERE r.hash=? AND r.expires>NOW() AND a.status='Aktif'",[hash('sha256',$t)])->fetch();
  if(!$r || !hash_equals($r['sidik'],hash('sha256',$r['password_hash']))) return;
  if($r['role']==='siswa' && $r['device_hash']!==hash('sha256',(string)($_COOKIE['smk_hp']??''))) return;
  $_SESSION['uid']=$r['id']; $_SESSION['seen']=time(); $_SESSION['csrf']??=bin2hex(random_bytes(32)); }
function ingat($a){ $t=bin2hex(random_bytes(32));
  q('INSERT INTO remember VALUES(?,?,?,NOW()+INTERVAL 365 DAY)',[hash('sha256',$t),$a['id'],hash('sha256',$a['password_hash'])]);
  setcookie('smk_ingat',$t,['expires'=>time()+31536000,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'httponly'=>true,'samesite'=>'Lax']); }
function lupakan(){ q('DELETE FROM remember WHERE hash=?',[hash('sha256',(string)($_COOKIE['smk_ingat']??''))]);
  setcookie('smk_ingat','',['expires'=>1,'path'=>'/','secure'=>true]); }
function namaHp(){ $u=(string)($_SERVER['HTTP_USER_AGENT']??'');
  if(preg_match('#SMKDevice/([\w .\-]+)#',$u,$m)||preg_match('#Android [\d.]+; ([^;)]+)#',$u,$m)) $n=trim($m[1]);
  else $n=preg_match('#iPhone|iPad|Windows|Macintosh#',$u,$m)?$m[0]:'Tidak dikenal';
  return substr($n==='K'?'HP Android':$n,0,120); }
function meter($a,$b,$c,$d){ $x=sin(deg2rad($c-$a)/2)**2+cos(deg2rad($a))*cos(deg2rad($c))*sin(deg2rad($d-$b)/2)**2; return 12742000*asin(sqrt($x)); }
function catat($sid,$metode){
  $s=aturan(); $t=date('Y-m-d'); $now=date('H:i');
  if(!hariAktif($t,$s)) out(['error'=>'Bukan hari aktif sekolah'],409);
  if($now<($s['mulaiScan']??'00:00')) out(['error'=>'Absensi belum dibuka'],409);
  $r=q('SELECT status FROM attendance WHERE student_id=? AND tanggal=?',[$sid,$t])->fetch();
  if($r) out(['error'=>'Sudah tercatat: '.$r['status']],409);
  if(time()>=waktuAlpa($t,$s)) out(['error'=>'Batas absensi sudah lewat (Alpa)'],409);
  $st=time()>=strtotime("$t {$s['masuk']}")+60*(int)$s['batas']?'Terlambat':'Hadir';
  q('INSERT INTO attendance(id,student_id,tanggal,masuk,status,metode) VALUES(?,?,?,?,?,?)',[bin2hex(random_bytes(12)),$sid,$t,$now,$st,$metode]);
  kirimWa($sid,$st,$now,$s); return $st; }
function kirimWa($sid,$st,$jam,$s){
  $hp=q('SELECT hp FROM ortu WHERE student_id=?',[$sid])->fetchColumn(); if(!$hp||empty($s['waToken'])||!function_exists('curl_init')) return;
  $nama=q('SELECT nama FROM students WHERE id=?',[$sid])->fetchColumn();
  $c=curl_init('https://api.fonnte.com/send');
  curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8,CURLOPT_HTTPHEADER=>['Authorization: '.$s['waToken']],
    CURLOPT_POSTFIELDS=>['target'=>$hp,'message'=>"Informasi ".($s['sekolah']??'sekolah').": ananda $nama sudah absen masuk pukul $jam WIB ($st)."]]);
  $j=json_decode((string)curl_exec($c),true);
  if(empty($j['status'])) q('INSERT INTO activity_logs(account_id,msg) VALUES(NULL,?)',[substr("WA gagal untuk $nama",0,255)]); }
