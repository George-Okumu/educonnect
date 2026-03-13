
const tutorData = [
  { name:"George Okumu", subject:"Mathematics", level:"Secondary", rating:4.9, sessions:312, price:"KSh 500/hr", color:"#1e3a5f", initials:"JO" },
  { name:"Agnes Wanjiku",   subject:"Biology",     level:"University", rating:4.8, sessions:198, price:"KSh 700/hr", color:"#7c3aed", initials:"FM" },
  { name:"George Wanjiku",   subject:"Physics",     level:"Secondary", rating:4.7, sessions:245, price:"KSh 600/hr", color:"#dc2626", initials:"KN" },
];

function showView(id) {
  document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
  document.getElementById(id).classList.add('active');
  window.scrollTo(0,0);
  if (id === 'student-dash') renderStuTutors(tutorData);
}

function setActive(el, tabId) {
  const dash = el.closest('.view');
  dash.querySelectorAll('.sidebar-item').forEach(i => i.classList.remove('active'));
  el.classList.add('active');
  dash.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
  const tab = document.getElementById(tabId);
  if (tab) tab.classList.add('active');
  const prefix = dash.id.split('-')[0];
  const titleEl = document.getElementById(prefix + '-page-title');
  if (titleEl) titleEl.textContent = el.textContent.trim();
}

function renderMiniTutors(list) {
  const el = document.getElementById('heroList');
  el.innerHTML = '';
  list.slice(0,4).forEach(t => {
    el.innerHTML += `
      <div class="mini-tutor" onclick="showView('student-dash')">
        <div class="avatar" style="background:${t.color};">${t.initials}</div>
        <div class="mini-tutor-info">
          <div class="mini-tutor-name">${t.name}</div>
          <div class="mini-tutor-sub">${t.subject} · ${t.level} <span class="rating-stars">&#9733;</span> ${t.rating}</div>
        </div>
        <div class="mini-tutor-price">${t.price}</div>
      </div>`;
  });
}

function filterHero() {
  const q = document.getElementById('heroSearch').value.toLowerCase();
  const lvl = document.getElementById('heroLevel').value;
  renderMiniTutors(tutorData.filter(t =>
    (t.subject.toLowerCase().includes(q) || t.name.toLowerCase().includes(q)) &&
    (lvl === '' || t.level === lvl)
  ));
}

function renderStuTutors(list) {
  const grid = document.getElementById('stuTutorGrid');
  if (!grid) return;
  grid.innerHTML = '';
  if (!list.length) { grid.innerHTML = '<p style="color:var(--muted);padding:1rem;">No tutors found.</p>'; return; }
  list.forEach(t => {
    grid.innerHTML += `
      <div style="background:white;border:1px solid var(--line);border-radius:12px;padding:1.4rem;transition:transform 0.2s,box-shadow 0.2s;" onmouseenter="this.style.transform='translateY(-3px)';this.style.boxShadow='0 10px 30px rgba(0,0,0,0.08)';" onmouseleave="this.style.transform='';this.style.boxShadow='';">
        <div style="display:flex;align-items:center;gap:0.9rem;margin-bottom:0.9rem;">
          <div class="avatar" style="background:${t.color};width:46px;height:46px;">${t.initials}</div>
          <div>
            <div style="font-weight:700;font-size:0.92rem;">${t.name}</div>
            <div style="font-size:0.78rem;color:var(--teal);font-weight:600;">${t.subject} · ${t.level}</div>
          </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.8rem;color:var(--muted);margin-bottom:0.9rem;">
          <span class="rating-stars">&#9733; <span style="color:var(--slate);font-weight:600;">${t.rating}</span> (${t.sessions} sessions)</span>
          <span style="font-weight:700;font-size:0.95rem;color:var(--dark);">${t.price}</span>
        </div>
        <button onclick="openModal('book-modal');showToast('Booking with ${t.name}')" style="width:100%;padding:0.55rem;border-radius:8px;border:1.5px solid var(--teal);background:transparent;color:var(--teal);font-family:'Outfit',sans-serif;font-weight:700;font-size:0.82rem;cursor:pointer;transition:all 0.2s;" onmouseenter="this.style.background='var(--teal)';this.style.color='white';" onmouseleave="this.style.background='transparent';this.style.color='var(--teal)';">Book Session</button>
      </div>`;
  });
}

function filterStuTutors() {
  const q = document.getElementById('stuSearch').value.toLowerCase();
  const lvl = document.getElementById('stuLevel').value;
  renderStuTutors(tutorData.filter(t =>
    (t.subject.toLowerCase().includes(q) || t.name.toLowerCase().includes(q)) &&
    (lvl === '' || t.level === lvl)
  ));
}

function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

document.querySelectorAll('.overlay').forEach(o => {
  o.addEventListener('click', e => { if (e.target === o) o.classList.remove('open'); });
});

function showToast(msg) {
  const c = document.getElementById('toastContainer');
  const t = document.createElement('div');
  t.className = 'toast-msg';
  t.textContent = msg;
  c.appendChild(t);
  requestAnimationFrame(() => { requestAnimationFrame(() => { t.classList.add('show'); }); });
  setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 400); }, 3000);
}

function buildChart(containerId, data, color) {
  const el = document.getElementById(containerId);
  if (!el) return;
  const max = Math.max(...data.map(d => d.v));
  el.innerHTML = data.map((d,i) => `
    <div class="chart-bar-wrap">
      <div class="chart-bar ${d.highlight ? 'highlight' : ''}" style="height:${Math.round((d.v/max)*140)}px;" title="${d.label}: ${d.v}"></div>
      <div class="chart-bar-label">${d.label}</div>
    </div>`).join('');
}

const months = [
  {label:'Aug',v:28},{label:'Sep',v:35},{label:'Oct',v:42},{label:'Nov',v:38},
  {label:'Dec',v:20},{label:'Jan',v:45},{label:'Feb',v:50},{label:'Mar',v:47,highlight:true}
];

const earnings = [
  {label:'Aug',v:14000},{label:'Sep',v:17500},{label:'Oct',v:21000},{label:'Nov',v:19000},
  {label:'Dec',v:10000},{label:'Jan',v:22500},{label:'Feb',v:20500},{label:'Mar',v:23500,highlight:true}
];

const adminSess = [
  {label:'Aug',v:1400},{label:'Sep',v:1750},{label:'Oct',v:1900},{label:'Nov',v:2100},
  {label:'Dec',v:1200},{label:'Jan',v:2200},{label:'Feb',v:2100},{label:'Mar',v:2314,highlight:true}
];

function buildCal(containerId) {
  const el = document.getElementById(containerId);
  if (!el) return;
  const days = ['Su','Mo','Tu','We','Th','Fr','Sa'];
  const sessions = [3,7,10,12,14,17,19,21,24,28];
  let html = `<div class="cal-header"><div class="cal-title">March 2026</div><div style="display:flex;gap:4px;"><button class="cal-nav">&lt;</button><button class="cal-nav">&gt;</button></div></div>`;
  html += `<div class="cal-grid">`;
  days.forEach(d => html += `<div class="cal-day-name">${d}</div>`);
  for (let i=0;i<6;i++) html += `<div class="cal-day other-month"></div>`;
  for (let d=1;d<=31;d++) {
    const cls = d===13 ? 'today' : sessions.includes(d) ? 'has-session' : '';
    html += `<div class="cal-day ${cls}">${d}</div>`;
  }
  for (let i=0;i<4;i++) html += `<div class="cal-day other-month"></div>`;
  html += '</div>';
  el.innerHTML = html;
}

document.getElementById('heroSearch').addEventListener('keyup', e => { if(e.key==='Enter') filterHero(); });

window.addEventListener('DOMContentLoaded', () => {
  renderMiniTutors(tutorData);
  buildChart('stu-chart', months);
  buildChart('tutor-chart', earnings);
  buildChart('admin-chart', adminSess);
  buildCal('tutorCal');
});
