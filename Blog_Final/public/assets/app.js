const token = document.querySelector('meta[name=csrf]').content;
const post = (url, body) => fetch(url, { method: 'POST', headers: { 'X-CSRF-Token': token }, body });

// Like (AJAX, JSON)
document.addEventListener('click', async (ev) => {
  const b = ev.target.closest('.like'); if (!b) return;
  const r = await post(`/post/${b.dataset.id}/like`);
  if (r.status === 401) return (location = '/login');
  const d = await r.json();
  b.classList.toggle('on', d.liked); b.querySelector('span').textContent = d.count;
});

// Live search (AJAX, HTML fragment)
const s = document.getElementById('search'), feed = document.getElementById('feed');
let t; s?.addEventListener('input', () => {
  if (!feed) return;
  clearTimeout(t);
  t = setTimeout(async () => {
    feed.innerHTML = await (await fetch('/?ajax=1&q=' + encodeURIComponent(s.value))).text();
  }, 250);
});
s?.addEventListener('keydown', (e) => { if (e.key === 'Enter' && !feed) location = '/?q=' + encodeURIComponent(s.value); });

// Comment without reload (AJAX, JSON)
const cf = document.getElementById('cform');
cf?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const r = await post(`/post/${cf.dataset.id}/comment`, new FormData(cf)), d = await r.json();
  const err = document.getElementById('cerr');
  if (!r.ok) { err.textContent = d.error; return; }
  err.textContent = '';
  const li = document.createElement('li'), b = document.createElement('b');
  b.textContent = d.name; li.append(b, ' ' + d.body);       // textContent = no XSS
  document.getElementById('comments').append(li);
  document.getElementById('ccount').textContent = d.count; cf.reset();
});
