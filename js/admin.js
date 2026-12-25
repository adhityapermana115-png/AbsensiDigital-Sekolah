/* admin.js — dashboard, akun, siswa, guru, kelas, absensi, izin, laporan, pengaturan */
const A=Pages.admin,accOf=id=>db.accounts.find(a=>a.id===id);
const statAkun=r=>{const a=accOf(r.accountId);return a?pill(a.status):pill('Belum ada')};
const RC={superadmin:'bad',admin:'info',guru:'pur',siswa:'ok'};
const JK=()=>[['L','Laki-laki'],['P','Perempuan']];

function resetPw(a){formModal({title:`Ubah password · ${a.username}`,values:{},fields:[['password','Password baru','pw'],['confirm','Konfirmasi password','password']],
  onSubmit:v=>{if(v.password.length<db.settings.pwMin)return`Password minimal ${db.settings.pwMin} karakter.`;if(v.password!==v.confirm)return'Konfirmasi password tidak cocok.';
    a.password=v.password;DB.log(`${ME.nama} mengubah password ${a.username}`);return()=>showCred(a.username,v.password)}})}
function togglePw(a,d){const on=a.status==='Aktif';ask(`${on?'Nonaktifkan':'Aktifkan'} akun <b>${a.username}</b>?`,()=>{a.status=on?'Nonaktif':'Aktif';DB.log(`${ME.nama} ${on?'menonaktifkan':'mengaktifkan'} akun ${a.username}`);d();toast(`Akun ${a.status.toLowerCase()}`)},on?'Ya, nonaktifkan':'Ya, aktifkan')}
function dropAcc(id){db.accounts=db.accounts.filter(a=>a.id!==id);[...db.siswa,...db.guru].forEach(p=>{if(p.accountId===id)p.accountId=''})}

/* ---------- dashboard ---------- */
A.dashboard=()=>{
  const day=absView().filter(a=>a.tanggal===today()),c=cnt(day),aktif=db.siswa.filter(s=>s.status==='Aktif').length,tdk=c.Izin+c.Sakit+c.Alpa;
  $('#main').innerHTML=`<div class="ph"><div><h1>Selamat datang, ${ME.nama}</h1><p>Berikut ringkasan aktivitas kehadiran sekolah hari ini.</p></div></div>
  <div class="stats">${sc('graduation-cap','Total siswa',db.siswa.length,'','info')+sc('user-round','Total guru',db.guru.length,'','pur')+sc('user-check','Hadir hari ini',c.Hadir+c.Terlambat,`${aktif?Math.round((c.Hadir+c.Terlambat)/aktif*100):0}% siswa aktif`,'ok')+sc('user-x','Tidak hadir hari ini',tdk,`Izin ${c.Izin} · Sakit ${c.Sakit} · Alpa ${c.Alpa}`,'bad')}</div>
  <div class="grid"><div class="card pad"><h3>Kehadiran 7 hari terakhir</h3><div class="chart"><canvas id="c1"></canvas></div></div><div class="card pad"><h3>Distribusi hari ini</h3><div class="chart"><canvas id="c2"></canvas></div></div></div>
  <div class="grid"><div class="card"><div class="pad" style="padding-bottom:6px"><h3>Absensi terbaru</h3></div><div class="tw"><table><thead><tr><th>Nama siswa</th><th>NISN</th><th>Kelas</th><th>Jam masuk</th><th>Status</th><th>Aksi</th></tr></thead><tbody>${day.filter(a=>a.masuk!=='-').sort((a,b)=>b.masuk.localeCompare(a.masuk)).slice(0,6).map(a=>`<tr><td>${cn(a)}</td><td>${a.nisn}</td><td>${a.kelas}</td><td>${a.masuk}</td><td>${pill(a.status)}</td><td><button class="ib sm" data-id="${a.id}"><i data-lucide="eye"></i></button></td></tr>`).join('')||'<tr><td colspan="6" class="empty">Belum ada absensi hari ini.</td></tr>'}</tbody></table></div></div>
  <div style="display:grid;gap:16px;align-content:start"><div class="card pad"><h3>Aksi cepat</h3><div class="qa">${[['Tambah Akun','key-round','accounts',1],['Tambah Siswa','user-plus','students',1],['Tambah Guru','user-round-plus','teachers',1],['Kelola Absensi','calendar-check','attendance'],['Lihat Laporan','bar-chart-3','reports'],['Scan Wajah','scan-face','scan']].map(q=>`<a class="btn" href="${q[2]}.html" ${q[3]?`data-open="${q[2]}"`:''}><i data-lucide="${q[1]}"></i>${q[0]}</a>`).join('')}</div></div>
  <div class="card pad"><h3>Aktivitas terbaru</h3><ul class="acts">${db.log.slice(0,5).map(l=>`<li><span class="ico info"><i data-lucide="activity"></i></span><div><p>${l.msg}</p><small>${rel(l.t)}</small></div></li>`).join('')}</ul></div></div></div>`;
  $$('[data-open]').forEach(a=>a.onclick=()=>sessionStorage.setItem('smk_open',a.dataset.open));
  $$('tbody [data-id]').forEach(b=>b.onclick=()=>{const r=absView().find(x=>x.id===b.dataset.id);detailModal('Detail absensi',[['Nama',r.nama],['NISN',r.nisn],['Kelas',r.kelas],['Jam masuk',r.masuk],['Status',r.status],['Metode',r.metode]])});
  lineChart('#c1',d=>db.absensi.filter(a=>a.tanggal===d));donut('#c2',c);
};

/* ---------- manajemen akun ---------- */
A.accounts=()=>listPage({key:'accounts',title:'Manajemen Akun',sub:'Buat dan kelola akun login admin, guru, dan siswa.',add:'Tambah Akun',csvName:'akun',rows:()=>db.accounts,sk:['id','nama','username','role'],
  exp:r=>({ID:r.id,Nama:r.nama,Username:r.username,Role:ROLE[r.role],Dibuat:r.dibuat,Status:r.status}),
  filters:[['role','Semua role',()=>[['admin','Admin'],['guru','Guru'],['siswa','Siswa']],r=>r.role==='superadmin'?'admin':r.role],['status','Semua status',()=>['Aktif','Nonaktif'],r=>r.status]],
  stats:()=>{const n=f=>db.accounts.filter(f).length;return sc('users','Total akun',db.accounts.length,'','info')+sc('shield','Akun admin',n(a=>a.role==='admin'||a.role==='superadmin'),'','bad')+sc('user-round','Akun guru',n(a=>a.role==='guru'),'','pur')+sc('graduation-cap','Akun siswa',n(a=>a.role==='siswa'),'','ok')+sc('user-check','Aktif',n(a=>a.status==='Aktif'),'','ok')+sc('user-x','Nonaktif',n(a=>a.status!=='Aktif'),'','bad')},
  cols:[['ID',r=>`<small>${r.id.slice(0,8)}</small>`],['Nama lengkap',cn],['Username / NISN',r=>r.username],['Role',r=>`<span class="pill ${RC[r.role]}">${ROLE[r.role]}</span>`],['Dibuat',r=>r.dibuat],['Status',r=>pill(r.status)]],
  acts:r=>r.id===ME.id?['edit','key']:['edit','key','pow','del'],
  onAdd:d=>formModal({title:'Tambah akun',values:{role:'guru',status:db.settings.statusBaru},fields:[['role','Pilih role','s',()=>[['admin','Admin'],['guru','Guru'],['siswa','Siswa']]],['nama','Nama lengkap'],['username','Username / NISN'],['password','Password awal','pw'],['confirm','Konfirmasi password','password'],['status','Status akun','s',()=>['Aktif','Nonaktif']]],
    onSubmit:async v=>{if(v.password!==v.confirm)return'Konfirmasi password tidak cocok.';const err=await send('accounts.php','POST',v);if(err)return err;d();return()=>showCred(v.username.trim(),v.password)}}),
  on:{edit:(r,d)=>{const a=accOf(r.id);formModal({title:'Edit akun',values:a,fields:[['nama','Nama lengkap'],['username','Username / NISN'],['role','Role','s',()=>a.role==='superadmin'?[['superadmin','Super Admin']]:[['admin','Admin'],['guru','Guru'],['siswa','Siswa']]],['status','Status','s',()=>['Aktif','Nonaktif']]],
      onSubmit:async v=>{const err=await send('accounts.php','PUT',{...v,id:a.id});if(err)return err;d();toast('Akun diperbarui')}})},
    ...accountOn(r=>r.id),
    del:(r,d)=>ask(`Hapus akun <b>${r.username}</b>? Data siswa/guru terkait tidak ikut terhapus.`,async()=>{const err=await send('accounts.php','DELETE',{id:r.id});if(err)return toast(err,'bad');d();toast('Akun dihapus')},'Ya, hapus')}});

/* ---------- form siswa & guru (dengan pembuatan akun) ---------- */
function personForm(kind,r,draw){
  const isS=kind==='siswa',has=r&&r.accountId;
  if(isS&&!db.kelas.length)return toast('Belum ada kelas. Tambahkan data kelas terlebih dahulu.','warn');
  const F=isS?[['nama','Nama lengkap'],['nisn','NISN'],['kelas','Kelas','s',()=>db.kelas.map(k=>k.nama)],['jk','Jenis kelamin','s',JK],['email','Email (opsional)','email',null,1],['telp','Nomor telepon (opsional)','tel',null,1],['status','Status siswa','s',()=>['Aktif','Nonaktif']]]
    :[['nama','Nama lengkap'],['nip','ID Guru / NIP'],['jk','Jenis kelamin','s',JK],['email','Email','email'],['telp','Nomor telepon','tel'],['mapel','Mata pelajaran'],['jabatan','Jabatan','s',()=>['Guru Mapel','Wali Kelas','Kepala Jurusan','Wakil Kepala Sekolah','Guru BK']],['kelas','Kelas yang diajar (boleh lebih dari satu)','m',()=>db.kelas.map(k=>k.nama),1],['status','Status guru','s',()=>['Aktif','Nonaktif']]];
  const AF=has?[]:[['buatAkun',`Buat akun login untuk ${isS?'siswa':'guru'} ini`,'c'],...(isS?[['metode','Metode username','s',()=>['NISN otomatis','Username khusus'],1,'a']]:[]),['username','Username',,null,1,'a'],['password','Password awal','pw',null,1,'a'],['password2','Konfirmasi password','password',null,1,'a']];
  formModal({title:`${r?'Edit':'Tambah'} ${isS?'siswa':'guru'}`,values:r||{status:'Aktif',jk:'L',kelas:isS?(db.kelas[0]||{}).nama||'':[]},fields:[...F,...AF],
    onSubmit:d=>{
      return isS?saveStudent(r,d,draw):saveTeacher(r,d,draw);}});
}
const personActs=r=>['detail','edit',...(r.accountId?['key','pow']:[]),'del'];
const personOn=(kind,pairs)=>({detail:r=>detailModal(`Detail ${kind}`,pairs(r)),edit:(r,d)=>personForm(kind,r,d),key:r=>resetPw(accOf(r.accountId)),pow:(r,d)=>togglePw(accOf(r.accountId),d),
  del:(r,d)=>ask(`Hapus ${kind} <b>${r.nama}</b>${r.accountId?' beserta akun loginnya':''}?`,()=>{if(r.accountId)dropAcc(r.accountId);db[kind]=db[kind].filter(x=>x.id!==r.id);DB.log(`${ME.nama} menghapus ${kind} ${r.nama}`);d();toast(`Data ${kind} dihapus`)},'Ya, hapus'),...accountOn(r=>r.accountId),del:(r,d)=>delPerson(kind,r,d)});

/* ---------- siswa ---------- */
function importCsv(d){
  modal(`<h3>Import siswa dari CSV</h3><p>Format kolom: <b>nama,nisn,kelas,jk</b> (jk: L/P). Baris pertama boleh berupa header.</p><input type="file" id="cf" accept=".csv,text/csv"><div class="mf"><button class="btn" data-x>Tutup</button></div>`);
  $('#cf').onchange=e=>{const f=e.target.files[0];if(!f)return;const rd=new FileReader();rd.onload=async()=>{let add=0,skip=0;const rows=[];
    rd.result.split(/\r?\n/).forEach(l=>{const [nama,nisn,kelas,jk]=l.split(',').map(x=>x.trim().replace(/^"|"$/g,''));
      if(!nama||!nisn||nisn.toLowerCase()==='nisn')return;
      if(db.siswa.some(s=>s.nisn===nisn)||!db.kelas.some(k=>k.nama===kelas)){skip++;return}
      rows.push({nama,nisn,kelas,jk})});
    for(const x of rows){try{await call('students.php','POST',{nama:x.nama,nisn:x.nisn,class_id:classId(x.kelas),jk:x.jk,email:'',telp:'',status:'Aktif'});add++}catch(e){skip++}}
    await loadData();
    DB.log(`${ME.nama} mengimpor ${add} siswa dari CSV`);closeModal();d();toast(`${add} siswa diimpor, ${skip} dilewati`,add?'ok':'warn')};rd.readAsText(f)};
}
A.students=()=>listPage({key:'students',gs:1,title:'Data Siswa',sub:'Kelola data siswa dan akun loginnya.',add:'Tambah Siswa',csvName:'siswa',rows:()=>db.siswa,
  exp:r=>({Nama:r.nama,NISN:r.nisn,Kelas:r.kelas,Jurusan:r.jurusan,JK:r.jk,Status:r.status,Akun:r.accountId?'Ada':'Belum'}),
  btns:'<button class="btn" id="imp"><i data-lucide="upload"></i>Import CSV</button>',bind:d=>$('#imp').onclick=()=>importCsv(d),
  filters:[['kelas','Semua kelas',()=>db.kelas.map(k=>k.nama),r=>r.kelas],['jurusan','Semua jurusan',()=>['DKV','TJKT'],r=>r.jurusan],['status','Semua status',()=>['Aktif','Nonaktif'],r=>r.status]],
  stats:()=>sc('graduation-cap','Total siswa',db.siswa.length,'','info')+sc('user-check','Siswa aktif',db.siswa.filter(s=>s.status==='Aktif').length,'','ok')+sc('user-x','Siswa nonaktif',db.siswa.filter(s=>s.status!=='Aktif').length,'','bad')+sc('key-round','Memiliki akun',db.siswa.filter(s=>s.accountId).length,'','pur'),
  cols:[['Status akun',r=>{const a=accOf(r.accountId);return !a?pill('Belum ada'):a.terikat?`<span class="pill ok">Terikat</span> <button class="btn" onclick="atur('unbind','${a.id}')">Lepas</button>`:'<span class="pill warn">Belum Terikat</span>'}],['Perangkat & lokasi',r=>{const a=accOf(r.accountId),s=db.settings;if(!a||!a.terikat)return'-';const nm=String(a.device_name||'-').replace(/[<>&"]/g,'');
  if(a.lat==null)return nm+'<br><small>Lokasi belum ada</small>';const R=Math.PI/180,x=Math.sin((a.lat-s.lat)*R/2)**2+Math.cos(a.lat*R)*Math.cos(s.lat*R)*Math.sin((a.lng-s.lng)*R/2)**2,j=s.lat?Math.round(12742000*Math.asin(Math.sqrt(x))):null;
  return`${nm}<br><small>${j==null?'Titik sekolah belum diatur':j+' m dari sekolah'}, ${a.lok_at}</small><br><a target="_blank" href="https://maps.google.com/?q=${+a.lat},${+a.lng}">Lihat peta</a>`}],['No. ortu',r=>`<button class="btn" onclick="ortu('${r.id}')">Atur WA</button>`],['Data wajah',r=>r.face.length?`<span class="pill ok">Terdaftar</span> <button class="btn" onclick="atur('face','${r.id}')">Reset</button>`:'Belum'],['Foto',r=>av(r.nama)],['Nama siswa',r=>`<b>${r.nama}</b>`],['NISN',r=>r.nisn],['Kelas',r=>r.kelas],['Jurusan',r=>r.jurusan],['JK',r=>r.jk],['Status',r=>pill(r.status)],['Status akun',statAkun]],
  acts:personActs,onAdd:d=>personForm('siswa',null,d),
  on:personOn('siswa',r=>[['Nama',r.nama],['NISN',r.nisn],['Kelas',r.kelas],['Jurusan',r.jurusan],['Jenis kelamin',r.jk==='L'?'Laki-laki':'Perempuan'],['Email',r.email],['Telepon',r.telp],['Status',r.status],['Username',(accOf(r.accountId)||{}).username||'Belum ada akun']])});

/* ---------- guru ---------- */
A.teachers=()=>listPage({key:'teachers',title:'Data Guru',sub:'Kelola data guru dan akun loginnya.',add:'Tambah Guru',csvName:'guru',rows:()=>db.guru,
  exp:r=>({Nama:r.nama,NIP:r.nip,Mapel:r.mapel,Jabatan:r.jabatan,Kelas:(r.kelas||[]).join(' | '),Status:r.status}),
  filters:[['jabatan','Semua jabatan',()=>['Guru Mapel','Wali Kelas','Kepala Jurusan','Wakil Kepala Sekolah','Guru BK'],r=>r.jabatan],['status','Semua status',()=>['Aktif','Nonaktif'],r=>r.status]],
  stats:()=>sc('briefcase','Total guru',db.guru.length,'','info')+sc('user-check','Guru aktif',db.guru.filter(g=>g.status==='Aktif').length,'','ok')+sc('user-x','Guru nonaktif',db.guru.filter(g=>g.status!=='Aktif').length,'','bad')+sc('key-round','Memiliki akun',db.guru.filter(g=>g.accountId).length,'','pur'),
  cols:[['Foto',r=>av(r.nama)],['Nama guru',r=>`<b>${r.nama}</b>`],['ID Guru / NIP',r=>r.nip],['Mata pelajaran',r=>r.mapel],['Jabatan',r=>r.jabatan],['Username',r=>(accOf(r.accountId)||{}).username||'-'],['Status akun',statAkun]],
  acts:personActs,onAdd:d=>personForm('guru',null,d),
  on:personOn('guru',r=>[['Nama',r.nama],['NIP',r.nip],['Jenis kelamin',r.jk==='L'?'Laki-laki':'Perempuan'],['Email',r.email],['Telepon',r.telp],['Mapel',r.mapel],['Jabatan',r.jabatan],['Kelas diajar',(r.kelas||[]).join(', ')],['Status',r.status],['Username',(accOf(r.accountId)||{}).username||'Belum ada akun']])});

/* ---------- kelas ---------- */
A.classes=()=>{
  const wali=id=>(db.guru.find(g=>g.id===id)||{}).nama||'-',jml=k=>db.siswa.filter(s=>s.kelas===k.nama).length;
  const form=(r,d)=>formModal({title:`${r?'Edit':'Tambah'} kelas`,values:r||{tingkat:'10',jurusan:'DKV',wali:''},fields:[['tingkat','Tingkat','s',()=>['10','11','12']],['jurusan','Jurusan','s',()=>['DKV','TJKT','RPL']],['wali','Wali kelas','s',()=>[['','Belum ditentukan'],...db.guru.map(g=>[g.id,g.nama])]]],
    onSubmit:v=>{const nama=`${v.tingkat} ${v.jurusan}`;if(db.kelas.some(k=>k.nama===nama&&(!r||k.id!==r.id)))return`Kelas ${nama} sudah ada.`;
      return send('classes.php',r?'PUT':'POST',{...v,id:r?r.id:''}).then(err=>{if(err)return err;      DB.log(`${ME.nama} ${r?'mengubah':'menambahkan'} kelas ${nama}`);d();toast('Data kelas disimpan')})}});
  listPage({key:'classes',title:'Data Kelas',sub:'Atur kelas, jurusan, dan wali kelas.',add:'Tambah Kelas',csvName:'kelas',rows:()=>db.kelas,exp:r=>({Kelas:r.nama,Jurusan:r.jurusan,Wali:wali(r.wali),Siswa:jml(r)}),
    filters:[['jurusan','Semua jurusan',()=>['DKV','TJKT','RPL'],r=>r.jurusan],['tingkat','Semua tingkat',()=>['10','11','12'],r=>r.tingkat]],
    stats:rows=>sc('school','Total kelas',rows.length,'','info')+sc('users','Total siswa',rows.reduce((a,k)=>a+jml(k),0),'','ok')+sc('layers','Jurusan',new Set(rows.map(r=>r.jurusan)).size,'','pur'),
    cols:[['Kelas',r=>`<b>${r.nama}</b>`],['Tingkat',r=>r.tingkat],['Jurusan',r=>r.jurusan],['Wali kelas',r=>wali(r.wali)],['Jumlah siswa',jml]],
    acts:()=>['detail','edit','del'],onAdd:d=>form(null,d),
    on:{detail:r=>{const m=db.siswa.filter(s=>s.kelas===r.nama);detailModal(`Kelas ${r.nama}`,[['Wali kelas',wali(r.wali)],['Jurusan',r.jurusan],['Jumlah siswa',m.length]],`<p style="margin-top:14px"><b>Anggota kelas</b></p><ul class="mem">${m.map(s=>`<li>${s.nama} · ${s.nisn}</li>`).join('')||'<li>Belum ada anggota</li>'}</ul>`)},edit:form,
      del:(r,d)=>jml(r)?toast(`Kelas ${r.nama} masih memiliki ${jml(r)} siswa. Pindahkan dulu siswanya.`,'warn'):ask(`Hapus kelas <b>${r.nama}</b>?`,async()=>{const err=await send('classes.php','DELETE',{id:r.id});if(err)return toast(err,'bad');d();toast('Kelas dihapus')},'Ya, hapus')}});
};

/* ---------- absensi & izin (komponen bersama) ---------- */
A.attendance=()=>attPage(()=>db.siswa,'Pantau, koreksi, dan tambahkan data kehadiran siswa.');
A.permissions=()=>izinPage(()=>db.siswa);

/* ---------- laporan ---------- */
A.reports=()=>{
  const N={Harian:1,Mingguan:7,Bulanan:30,Semester:180};
  listPage({key:'reports',title:'Laporan Absensi',sub:'Rekap kehadiran per siswa berdasarkan periode, kelas, dan jurusan.',csvName:'laporan-absensi',
    btns:'<button class="btn" id="pr"><i data-lucide="printer"></i>Print Report</button><button class="btn" id="pd"><i data-lucide="file-down"></i>Download PDF</button>',
    top:'<div class="card pad" style="margin-bottom:16px"><h3>Persentase kehadiran per kelas</h3><div class="chart"><canvas id="rc"></canvas></div></div>',
    rows:s=>{const ds=Array.from({length:N[s.f.per]||7},(_,i)=>ago(i));return db.siswa.map(x=>{const c=cnt(db.absensi.filter(a=>a.siswaId===x.id&&ds.includes(a.tanggal)));return{id:x.id,nama:x.nama,nisn:x.nisn,kelas:x.kelas,jurusan:x.jurusan,Hadir:c.Hadir,Terlambat:c.Terlambat,Izin:c.Izin,Sakit:c.Sakit,Alpa:c.Alpa,total:c.total,pct:c.total?+((c.Hadir+c.Terlambat)/c.total*100).toFixed(1):0}})},
    filters:[['per','Periode: Mingguan',()=>['Harian','Mingguan','Bulanan','Semester'],null],['tahun','Tahun ajaran',()=>['2025/2026','2026/2027'],null],['kelas','Semua kelas',()=>db.kelas.map(k=>k.nama),r=>r.kelas],['jurusan','Semua jurusan',()=>['DKV','TJKT'],r=>r.jurusan]],
    stats:rows=>{const T=cnt([]);rows.forEach(r=>ST.forEach(k=>T[k]+=r[k]));const tot=ST.reduce((a,k)=>a+T[k],0);return sc('percent','Persentase kehadiran',(tot?((T.Hadir+T.Terlambat)/tot*100).toFixed(1):0)+'%','','ok')+sc('check-circle-2','Total kehadiran',T.Hadir+T.Terlambat,'','info')+sc('file-text','Total izin',T.Izin,'','info')+sc('thermometer','Total sakit',T.Sakit,'','pur')+sc('user-x','Total alpa',T.Alpa,'','bad')},
    cols:[['Nama siswa',cn],['NISN',r=>r.nisn],['Kelas',r=>r.kelas],['Hadir',r=>r.Hadir],['Terlambat',r=>r.Terlambat],['Izin',r=>r.Izin],['Sakit',r=>r.Sakit],['Alpa',r=>r.Alpa],['Kehadiran',r=>`<span class="bar"><i style="width:${r.pct}%"></i></span>${r.pct}%`]],
    exp:r=>({Nama:r.nama,NISN:r.nisn,Kelas:r.kelas,Hadir:r.Hadir,Terlambat:r.Terlambat,Izin:r.Izin,Sakit:r.Sakit,Alpa:r.Alpa,'Kehadiran (%)':r.pct}),
    after:rows=>{CH.splice(0).forEach(c=>c.destroy());const ks=[...new Set(rows.map(r=>r.kelas))];
      CH.push(new Chart($('#rc'),{type:'bar',data:{labels:ks,datasets:[{data:ks.map(k=>{const x=rows.filter(r=>r.kelas===k),t=x.reduce((a,r)=>a+r.total,0);return t?+(x.reduce((a,r)=>a+r.Hadir+r.Terlambat,0)/t*100).toFixed(1):0}),backgroundColor:'#2563EB',borderRadius:8,maxBarThickness:44}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{min:0,max:100,grid:{color:'#E8EDF4'},border:{display:false}},x:{grid:{display:false}}}}}))},
    bind:()=>{$('#pr').onclick=()=>print();$('#pd').onclick=()=>toast('Download PDF belum tersedia di prototype. Gunakan Print Report lalu Save as PDF.','warn')}});
};

/* ---------- pengaturan ---------- */
A.settings=()=>{
  const v={sesi:120,maksCoba:5,kunci:15,warna:'#2563eb',...db.settings,adminNama:ME.nama,adminUser:ME.username,adminPw:''};
  const o=(k,l,t='text')=>[k,l,t,null,1],hari=()=>['Senin – Jumat','Senin – Sabtu'];
  const SEC=[['Identitas sekolah','building-2',[['sekolah','Nama sekolah'],o('npsn','NPSN'),o('kepsek','Kepala sekolah'),o('alamat','Alamat'),o('kota','Kota/Kabupaten'),o('provinsi','Provinsi'),o('kodepos','Kode pos'),o('telp','Telepon','tel'),o('email','Email','email'),o('website','Website'),o('deskripsi','Deskripsi sekolah')]],
    ['Tampilan aplikasi','palette',[o('namaApp','Nama aplikasi di sidebar'),o('warna','Warna utama','color'),o('pengumuman','Pengumuman untuk siswa')]],
    ['Jam dan hari absensi','clock',[['masuk','Jam masuk','time'],o('mulaiScan','Scan dibuka mulai','time'),['batas','Batas keterlambatan (menit)','number'],['alpa','Otomatis Alpa setelah (menit)','number'],['hari','Hari aktif','s',hari],o('libur','Tanggal libur (2026-12-25, 2027-01-01)'),['tahun','Tahun ajaran','s',()=>['2025/2026','2026/2027','2027/2028']],['semester','Semester','s',()=>['Ganjil','Genap']]]],
    ['Lokasi absen','map-pin',[o('lat','Latitude titik sekolah'),o('lng','Longitude titik sekolah'),o('radius','Radius absen (meter)','number')]],
    ['Notifikasi WhatsApp orang tua','message-circle',[o('waToken','Token Fonnte','password')]],
    ['Keamanan dan akun','shield-check',[['sesi','Sesi berakhir setelah diam (menit)','number'],['maksCoba','Maksimal salah password','number'],['pwMin','Minimal panjang password (paling kecil 6)','number'],['kunci','Lama akun dikunci (menit)','number'],['statusBaru','Status akun baru','s',()=>['Aktif','Nonaktif']]]],
    ['Profil admin','user-cog',[['adminNama','Nama admin'],['adminUser','Username'],o('adminPw','Password baru (kosongkan jika tetap)','password')]]];
  const file=(n,l)=>`<label class="fld"><span>${l}</span><input type="file" data-img="${n}" accept="image/png,image/jpeg"></label>`;
  $('#main').innerHTML=`<div class="ph"><div><h1>Pengaturan</h1><p>Identitas sekolah, tampilan, absensi, keamanan, dan profil admin.</p></div></div><form id="sf" class="two">${SEC.map(([t,i,f])=>`<div class="card pad"><h3><i data-lucide="${i}"></i>${t}</h3>${f.map(x=>inp(x,v)).join('')}${t==='Tampilan aplikasi'?file('logo','Logo di sidebar'):t==='Profil admin'?file('foto','Foto profil'):''}</div>`).join('')}<div class="sbar"><button class="btn pri"><i data-lucide="save"></i>Simpan perubahan</button></div></form>`;
  const img={};
  $('#sf .sbar').insertAdjacentHTML('afterbegin','<button type="button" class="btn" id="titik">Pakai lokasi saya sekarang</button> <button type="button" class="btn" id="reset">Reset pengaturan</button> ');
  $('#titik').onclick=()=>navigator.geolocation.getCurrentPosition(p=>{$('[name=lat]').value=p.coords.latitude.toFixed(6);$('[name=lng]').value=p.coords.longitude.toFixed(6);toast('Lokasi terisi, tekan Simpan')},()=>toast('Izin lokasi ditolak','bad'),{enableHighAccuracy:true});
  $('#reset').onclick=()=>ask('Kembalikan semua pengaturan ke awal? Titik lokasi, logo, dan token WA ikut terhapus.',async()=>{const e=await send('settings.php','PUT',{reset:1});if(e)return toast(e,'bad');'logo,warna,namaApp,pengumuman,libur,mulaiScan,sesi,maksCoba,kunci,lat,lng,radius,waToken,npsn,kepsek,alamat,kota,provinsi,kodepos,telp,email,website,deskripsi,foto_'.split(',').forEach(k=>delete db.settings[k]);delete db.settings['foto_'+ME.id];DB.save();location.reload()},'Reset');
  $$('[data-img]').forEach(el=>el.onchange=async()=>{const f=el.files[0];if(!f)return;const b=await createImageBitmap(f),k=Math.min(1,256/Math.max(b.width,b.height)),c=document.createElement('canvas');
    c.width=b.width*k;c.height=b.height*k;c.getContext('2d').drawImage(b,0,0,c.width,c.height);img[el.dataset.img]=c.toDataURL('image/png');toast('Gambar siap, tekan Simpan')});
  $('#sf').onsubmit=async e=>{e.preventDefault();const d=Object.fromEntries(new FormData(e.target)),{adminNama,adminUser,adminPw,...set}=d;
    set.pwMin=String(Math.max(6,+set.pwMin||8));
    if(adminPw&&adminPw.length<+set.pwMin)return toast(`Password minimal ${set.pwMin} karakter`,'bad');
    let err=await send('settings.php','PUT',{...set,...img});if(err)return toast(err,'bad');
    err=await send('accounts.php?action=self','PUT',{nama:adminNama,username:adminUser.trim(),password:adminPw});if(err)return toast(err,'bad');
    toast('Pengaturan berhasil disimpan');setTimeout(()=>location.reload(),700)};
};

A.scan=()=>faceScan(()=>db.siswa);
async function ortu(id){const all=await call('hadir.php'),hp=prompt('Nomor WhatsApp orang tua (08…). Kosongkan untuk menghapus.',all[id]||'');if(hp===null)return;const e=await send('hadir.php','POST',{siswaId:id,hp});toast(e||'Nomor tersimpan',e?'bad':undefined)}
function atur(k,id){ask(k==='face'?'Hapus data wajah siswa ini?':'Lepas ikatan perangkat akun ini?',async()=>{const e=await(k==='face'?send('faces.php','DELETE',{siswaId:id}):send('accounts.php?action=unbind','PUT',{id}));if(e)return toast(e,'bad');location.reload()},'Ya')}

/* ---------- siswa: simpan ke MySQL ---------- */
const classId=nama=>(db.kelas.find(k=>k.nama===nama)||{}).id||'';
async function saveStudent(r,d,draw){
  const {buatAkun,metode,username,password,password2,kelas,...v}=d;
  if(buatAkun&&password!==password2)return'Konfirmasi password tidak cocok.';
  if(buatAkun&&metode==='Username khusus'&&!username.trim())return'Username wajib diisi.';
  const un=metode==='Username khusus'?username.trim():v.nisn;
  const err=await send('students.php',r?'PUT':'POST',{...v,id:r?r.id:'',class_id:classId(kelas),akun:!!buatAkun,username:buatAkun?un:'',password:buatAkun?password:''});
  if(err)return err;
  draw();toast('Data siswa berhasil disimpan');
  if(buatAkun)return()=>showCred(un,password)}
async function saveTeacher(r,d,draw){
  const {buatAkun,metode,username,password,password2,kelas,...v}=d;
  if(buatAkun&&password!==password2)return'Konfirmasi password tidak cocok.';
  const err=await send('teachers.php',r?'PUT':'POST',{...v,id:r?r.id:'',kelas:[].concat(kelas||[]).map(classId),akun:!!buatAkun,username:buatAkun?username.trim():'',password:buatAkun?password:''});
  if(err)return err;
  draw();toast('Data guru berhasil disimpan');
  if(buatAkun)return()=>showCred(username.trim(),password)}
const delPerson=(kind,r,d)=>ask(`Hapus ${kind} <b>${r.nama}</b>${r.accountId?' beserta akun loginnya':''}?`,async()=>{
  const err=await send(kind==='siswa'?'students.php':'teachers.php','DELETE',{id:r.id});if(err)return toast(err,'bad');d();toast(`Data ${kind} dihapus`)},'Ya, hapus');
const accountOn=idOf=>({
  key:r=>{const a=accOf(idOf(r));formModal({title:`Ubah password · ${a.username}`,values:{},fields:[['password','Password baru','pw'],['confirm','Konfirmasi password','password']],
    onSubmit:async v=>{if(v.password!==v.confirm)return'Konfirmasi password tidak cocok.';const err=await send('accounts.php?action=password','PUT',{id:a.id,password:v.password});if(err)return err;return()=>showCred(a.username,v.password)}})},
  pow:(r,d)=>{const a=accOf(idOf(r)),on=a.status==='Aktif';ask(`${on?'Nonaktifkan':'Aktifkan'} akun <b>${a.username}</b>?`,async()=>{const err=await send('accounts.php?action=status','PUT',{id:a.id,status:on?'Nonaktif':'Aktif'});if(err)return toast(err,'bad');d();toast('Status akun diperbarui')},on?'Ya, nonaktifkan':'Ya, aktifkan')}});
boot();
