const posisi=()=>new Promise((ok,no)=>navigator.geolocation.getCurrentPosition(p=>ok(p.coords),no,{enableHighAccuracy:true,timeout:15000,maximumAge:0}));
async function absenCard(){
  const c=await call('hadir.php'),d=document.createElement('div');d.className='card pad';d.style.marginBottom='16px';
  d.innerHTML=c.hari?`<h3>Sudah tercatat: ${c.hari.status} ${c.hari.masuk||''}</h3>`:`<h3>Absen masuk</h3><p>${c.aktif?'Harus berada dalam '+c.radius+' m dari titik sekolah.':'Titik lokasi belum diatur admin.'}</p><video id="av" autoplay muted playsinline hidden style="width:100%;max-width:360px;border-radius:12px"></video><p id="am"></p><button class="btn pri" id="ab" ${c.aktif?'':'disabled'}>Absen sekarang</button>`;
  $('#main').prepend(d);
  posisi().then(p=>send('hadir.php','POST',{lat:p.latitude,lng:p.longitude})).catch(()=>{});
  if(c.hari)return;
  $('#ab').onclick=async()=>{const b=$('#ab'),m=$('#am'),v=$('#av');b.disabled=true;let st;
    try{m.textContent='Membaca lokasi…';const p=await posisi();m.textContent='Menyiapkan kamera…';await loadFace();
      st=await navigator.mediaDevices.getUserMedia({video:{facingMode:'user'}});v.srcObject=st;v.hidden=false;await v.play();m.textContent='Hadap kamera…';
      let f;for(let i=0;i<15&&!f;i++){f=await faceapi.detectSingleFace(v,detOpt()).withFaceLandmarks().withFaceDescriptor();if(!f)await new Promise(r=>setTimeout(r,500))}
      if(!f)m.textContent='Wajah tidak terdeteksi.';else{const e=await send('hadir.php','POST',{aksi:'absen',lat:p.latitude,lng:p.longitude,akurasi:p.accuracy,wajah:[...f.descriptor]});
        if(!e){toast('Absen berhasil');setTimeout(()=>location.reload(),900)}m.textContent=e||'Berhasil'}
    }catch(e){m.textContent='Gagal. Izinkan akses lokasi dan kamera, lalu coba lagi.'}
    if(st)st.getTracks().forEach(t=>t.stop());v.hidden=true;b.disabled=false};
}
