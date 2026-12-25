/* auth.js — login & sesi lewat API PHP + MySQL.
 * Sementara: data akun yang login disalin ke db lokal (tanpa password) agar halaman lama tetap jalan. */
const API_BASE = new URL('../backend/api', document.currentScript.src).pathname;
const AUTH_API = API_BASE + '/auth.php';
async function authReq(action, method = 'GET', data, csrf = '') {
  const r = await fetch(`${AUTH_API}?action=${action}`, {
    method, credentials: 'include',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: data ? JSON.stringify(data) : undefined
  });
  const j = await r.json().catch(() => ({ error: 'Respons server tidak valid' }));
  return { ok: r.ok && !j.error, status: r.status, data: j };
}
const Auth = {
  dir: { superadmin: 'admin', admin: 'admin', guru: 'teacher', siswa: 'student' },
  me() { const id = sessionStorage.getItem('smk_s') || localStorage.getItem('smk_s'); return db.accounts.find(a => a.id === id && a.status === 'Aktif') || null },
  home: (role, pre = '') => `${pre}${Auth.dir[role]}/dashboard.html`,
  clear() { sessionStorage.removeItem('smk_s'); localStorage.removeItem('smk_s') },
  async login(u, p, remember) {
    let res; try { res = await authReq('login', 'POST', { username: u.trim(), password: p, portal: document.body.dataset.portal, ingat: !!remember }) } catch (e) { return 'Server tidak bisa dihubungi. Pastikan Apache dan MySQL menyala.' }
    if (!res.ok) return res.data.error || 'Login gagal.';
    const s = res.data.user, a = { id: s.id, nama: s.nama, username: s.username, role: s.role, status: s.status, password: '', dibuat: today(), refId: s.student_id || s.teacher_id || '' };
    db.accounts = db.accounts.filter(x => x.id !== a.id && x.username !== a.username); db.accounts.push(a); DB.save();
    Auth.clear(); (remember || s.role === 'siswa' ? localStorage : sessionStorage).setItem('smk_s', a.id); return a
  },
  async logout(pre = '') {
    const siswa = (Auth.me() || {}).role === 'siswa';
    try { const me = await authReq('me'); if (me.ok) await authReq('logout', 'POST', {}, me.data.csrf) } catch (e) { }
    Auth.clear(); location.replace(pre + (siswa ? 'student/login.html' : 'login.html'))
  },
  guard(dir) {
    const m = Auth.me();
    if (!m) { location.replace(dir === 'student' ? 'login.html' : '../login.html'); return null }
    if (Auth.dir[m.role] !== dir) { location.replace('../' + Auth.dir[m.role] + '/dashboard.html'); return null }
    authReq('me').then(r => { /* sesi server habis, atau sudah dipakai akun lain di tab lain */
      if (r.status === 401 || (r.ok && r.data.user.id !== m.id)) { Auth.clear(); location.replace('../login.html') }
    }).catch(() => { });
    return m
  }
};
