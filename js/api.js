let CSRF='';
async function api(path,method='GET',data){
  const r=await fetch(`${API_BASE_URL}/${path}`,{method,credentials:'include',
    headers:{'Content-Type':'application/json','X-CSRF-Token':CSRF},body:data?JSON.stringify(data):undefined});
  const j=await r.json().catch(()=>({error:'Respons server tidak valid'}));
  if(!r.ok)throw new Error(j.error||'Permintaan gagal');
  if(j.csrf)CSRF=j.csrf;
  return j;
}
