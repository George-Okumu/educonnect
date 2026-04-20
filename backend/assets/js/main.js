const API = '/includes/api.php';

function showView(id) {
  document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
  const el = document.getElementById(id);
  if (el) el.classList.add('active');
  window.scrollTo(0, 0);
}

function setActive(el, tabId) {
  const dash = el.closest('.view');
  if (!dash) return;
  dash.querySelectorAll('.sidebar-item').forEach(i => i.classList.remove('active'));
  el.classList.add('active');
  dash.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
  const tab = document.getElementById(tabId);
  if (tab) tab.classList.add('active');
  const prefix = dash.id.split('-')[0];
  const titleEl = document.getElementById(prefix + '-page-title');
  if (titleEl) titleEl.textContent = el.textContent.trim();
  loadTabData(tabId);
}

async function apiFetch(action, params = {}, method = 'GET') {
  try {
    let url = `${API}?action=${action}`;
    let opts = { method };
    if (method === 'GET') {
      Object.keys(params).forEach(k => url += `&${k}=${encodeURIComponent(params[k])}`);
    } else {
      const fd = new FormData();
      fd.append('action', action);
      Object.keys(params).forEach(k => fd.append(k, params[k]));
      opts.body = fd;
    }
    const res = await fetch(url, opts);
    return await res.json();
  } catch (e) {
    console.error('API error:', e);
    return { error: 'Network error' };
  }
}

// ── AUTH ──────────────────────────────────
function openLogin() { document.getElementById('auth-modal').classList.add('open'); }
function openRegister() {
  document.getElementById('auth-modal').classList.add('open');
  switchAuthTab('register');
}

function switchAuthTab(tab) {
  document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
  document.querySelector(`.auth-tab[data-tab="${tab}"]`).classList.add('active');
  document.getElementById(`auth-${tab}`).classList.add('active');
}

function selectRole(btn, role) {
  btn.closest('.role-selector').querySelectorAll('.role-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  document.querySelectorAll('.extra-fields').forEach(f => f.classList.remove('visible'));
  const el = document.getElementById(`extra-${role}`);
  if (el) el.classList.add('visible');
  document.getElementById('reg-role').value = role;
}

async function doLogin(e) {
  e.preventDefault();
  const email = document.getElementById('login-email').value;
  const password = document.getElementById('login-pass').value;
  const btn = e.target.querySelector('button[type=submit]');
  btn.disabled = true; btn.textContent = 'Signing in...';
  const data = await apiFetch('login', { email, password }, 'POST');
  btn.disabled = false; btn.textContent = 'Sign In';
  if (data.error) { showToast(data.error, 'error'); return; }
  closeModal('auth-modal');
  if (data.role === 'student') { initStudentDash(); showView('student-dash'); }
  else if (data.role === 'tutor') { initTutorDash(); showView('tutor-dash'); }
  else if (data.role === 'admin') { initAdminDash(); showView('admin-dash'); }
}

async function doRegister(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  const btn = e.target.querySelector('button[type=submit]');
  btn.disabled = true; btn.textContent = 'Registering...';
  const params = Object.fromEntries(fd.entries());
  const data = await apiFetch('register', params, 'POST');

  btn.disabled = false; btn.textContent = 'Create Account';
  if (data.error) { showToast(data.error, 'error'); return; }
  showToast(data.message, 'success');
  switchAuthTab('login');
}

async function doLogout() {
  await apiFetch('logout', {}, 'POST');
  showView('landing');
  showToast('Signed out successfully.');
}

// ── STUDENT DASHBOARD ─────────────────────
async function initStudentDash() {
  // Load stats
  const stats = await apiFetch('student_stats');
  if (!stats.error) {
    setEl('stu-stat-completed', stats.completed);
    setEl('stu-stat-upcoming', stats.upcoming);
    setEl('stu-stat-spent', formatKsh(stats.total_spent));
  }
  // Load tutors for hero and find-tutors tab
  loadHeroTutors();
  buildChart('stu-chart', chartData.months);
}

function loadTabData(tabId) {
  switch (tabId) {
    case 'student-tutors': populateBookTutors(); break;
    case 'student-sessions': loadStuSessions(); break;
    case 'student-payments': loadStuPayments(); break;
    case 'student-messages': loadMessages(); break;
    case 'tutor-students': loadTutorStudents(); break;
    case 'tutor-schedule': loadTutorSchedule(); break;
    case 'tutor-earnings': loadTutorEarnings(); break;
    case 'tutor-messages': loadMessages(); break;
    case 'admin-users': loadAdminUsers(); break;
    case 'admin-sessions': loadAdminSessions(); break;
    case 'admin-payments': loadAdminPayments(); break;
    case 'admin-disputes': loadAdminDisputes(); break;
    case 'admin-tutors': loadAdminTutors(); break;
  }
}

async function loadHeroTutors(q = '') {
  const data = await apiFetch('get_tutors', { q });
  renderMiniTutors(data);
  renderStuTutors(data);
}

function renderMiniTutors(list) {
  const el = document.getElementById('heroList');
  if (!el) return;
  el.innerHTML = list.slice(0, 4).map(t => `
    <div class="mini-tutor" onclick="openLogin()">
      <div class="avatar" style="background:${t.avatar_color}">${initials(t.full_name)}</div>
      <div class="mini-tutor-info">
        <div class="mini-tutor-name">${esc(t.full_name)}</div>
        <div class="mini-tutor-sub">${esc(t.subject)} <span class="rating-stars">★</span> ${t.rating}</div>
      </div>
      <div class="mini-tutor-price">KSh ${Number(t.rate_per_hour).toLocaleString()}/hr</div>
    </div>`).join('');
}

function renderStuTutors(list) {
  const grid = document.getElementById('stuTutorGrid');
  if (!grid) return;
  if (!list.length) { grid.innerHTML = '<p style="color:var(--muted);padding:1rem;">No tutors found.</p>'; return; }
  grid.innerHTML = list.map(t => `
    <div style="background:white;border:1px solid var(--line);border-radius:12px;padding:1.4rem;transition:transform 0.2s,box-shadow 0.2s;" onmouseenter="this.style.transform='translateY(-3px)';this.style.boxShadow='0 10px 30px rgba(0,0,0,0.08)'" onmouseleave="this.style.transform='';this.style.boxShadow=''">
      <div style="display:flex;align-items:center;gap:0.9rem;margin-bottom:0.9rem;">
        <div class="avatar" style="background:${t.avatar_color};width:46px;height:46px;">${initials(t.full_name)}</div>
        <div>
          <div style="font-weight:700;font-size:0.92rem;">${esc(t.full_name)}</div>
          <div style="font-size:0.78rem;color:var(--teal);font-weight:600;">${esc(t.subject)} · ${esc(t.level)}</div>
        </div>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.8rem;color:var(--muted);margin-bottom:0.9rem;">
        <span class="rating-stars">★ <span style="color:var(--slate);font-weight:600;">${t.rating}</span> (${t.total_sessions} sessions)</span>
        <span style="font-weight:700;font-size:0.95rem;color:var(--dark);">KSh ${Number(t.rate_per_hour).toLocaleString()}/hr</span>
      </div>
      <button onclick="openBookModal(${t.tutor_id},'${esc(t.full_name)}','${esc(t.subject)}')" style="width:100%;padding:0.55rem;border-radius:8px;border:1.5px solid var(--teal);background:transparent;color:var(--teal);font-family:'Outfit',sans-serif;font-weight:700;font-size:0.82rem;cursor:pointer;transition:all 0.2s;" onmouseenter="this.style.background='var(--teal)';this.style.color='white'" onmouseleave="this.style.background='transparent';this.style.color='var(--teal)'">Book Session</button>
    </div>`).join('');
}

async function loadStuSessions() {
  const data = await apiFetch('get_student_sessions');
  if (data.error) return;
  const tbody = document.getElementById('stu-sessions-tbody');
  if (!tbody) return;
  tbody.innerHTML = data.map(s => `
    <tr>
      <td><div class="td-name"><div class="avatar" style="background:${s.avatar_color};width:30px;height:30px;font-size:0.7rem;">${initials(s.tutor_name)}</div>${esc(s.tutor_name)}</div></td>
      <td>${esc(s.subject)}</td>
      <td>${fmtDate(s.session_date)}</td>
      <td>${s.duration_mins} min</td>
      <td>${esc(s.mode)}</td>
      <td>${pillStatus(s.status)}</td>
      <td>KSh ${Number(s.amount).toLocaleString()}</td>
    </tr>`).join('') || '<tr><td colspan="7" style="text-align:center;color:var(--muted);padding:1.5rem;">No sessions yet.</td></tr>';
}

async function loadStuPayments() {
  const data = await apiFetch('get_student_payments');
  if (data.error) return;
  const tbody = document.getElementById('stu-payments-tbody');
  if (!tbody) return;
  tbody.innerHTML = data.map(p => `
    <tr>
      <td>${fmtDate(p.created_at)}</td>
      <td>${esc(p.tutor_name)}</td>
      <td>${esc(p.subject)}</td>
      <td>${esc(p.method)}</td>
      <td>KSh ${Number(p.amount).toLocaleString()}</td>
      <td>${pillPayment(p.status)}</td>
    </tr>`).join('') || '<tr><td colspan="6" style="text-align:center;color:var(--muted);padding:1.5rem;">No payments yet.</td></tr>';
}

async function loadMessages() {
  const data = await apiFetch('get_messages');
  if (data.error) return;
  const el = document.getElementById('messages-list');
  if (!el) return;
  el.innerHTML = data.map(m => `
    <div class="msg-item ${m.is_read == 0 ? 'unread' : ''}" onclick="markMsgRead(${m.id}, this)">
      <div class="avatar" style="background:${m.sender_color};width:38px;height:38px;font-size:0.75rem;flex-shrink:0;">${initials(m.sender_name)}</div>
      <div style="flex:1;min-width:0;">
        <div class="msg-name">${esc(m.sender_name)}</div>
        <div class="msg-preview">${esc(m.body)}</div>
      </div>
      <div class="msg-time">${timeAgo(m.sent_at)}</div>
      ${m.is_read == 0 ? '<div class="msg-unread-dot"></div>' : ''}
    </div>`).join('') || '<p style="padding:1rem;color:var(--muted)">No messages yet.</p>';
}

async function markMsgRead(id, el) {
  await apiFetch('mark_read', { id }, 'POST');
  el.classList.remove('unread');
  const dot = el.querySelector('.msg-unread-dot');
  if (dot) dot.remove();
}

// ── BOOK MODAL ────────────────────────────
function openBookModal(tutorId = 0, tutorName = '', subject = '') {
  document.getElementById('book-tutor-id').value = tutorId;
  const sel = document.getElementById('book-tutor-select');
  if (sel && tutorId) {
    Array.from(sel.options).forEach(o => {
      if (o.value == tutorId) o.selected = true;
    });
  }
  document.getElementById('book-modal').classList.add('open');
}

async function populateBookTutors() {
  const data = await apiFetch('get_tutors', {});
  const sel = document.getElementById('book-tutor-select');
  if (!sel || data.error) return;
  sel.innerHTML = data.map(t => `<option value="${t.tutor_id}">${esc(t.full_name)} — ${esc(t.subject)} (KSh ${Number(t.rate_per_hour).toLocaleString()}/hr)</option>`).join('');
}

async function submitBooking(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  const params = Object.fromEntries(fd.entries());
  const btn = e.target.querySelector('button[type=submit]');
  btn.disabled = true; btn.textContent = 'Booking...';
  const data = await apiFetch('book_session', params, 'POST');
  btn.disabled = false; btn.textContent = 'Confirm & Pay';
  if (data.error) { showToast(data.error, 'error'); return; }
  closeModal('book-modal');
  showToast(data.message, 'success');
  loadStuSessions();
}

// ── TUTOR DASHBOARD ───────────────────────
async function initTutorDash() {
  const stats = await apiFetch('tutor_stats');
  if (!stats.error) {
    setEl('tutor-stat-students', stats.active_students);
    setEl('tutor-stat-sessions', stats.month_sessions);
    setEl('tutor-stat-earnings', Number(stats.month_earnings).toLocaleString());
    setEl('tutor-stat-rating', stats.rating);
    setEl('tutor-stat-pending', Number(stats.pending_payout).toLocaleString());
    setEl('tutor-stat-total', Number(stats.total_earnings).toLocaleString());
  }
  buildChart('tutor-chart', chartData.earnings);
  loadTutorPendingSessions();
}

async function loadTutorStudents() {
  const data = await apiFetch('get_tutor_students');
  if (data.error) return;
  const tbody = document.getElementById('tutor-students-tbody');
  if (!tbody) return;
  tbody.innerHTML = data.map(s => `
    <tr>
      <td><div class="td-name"><div class="avatar" style="background:${s.avatar_color || '#0f766e'};width:30px;height:30px;font-size:0.7rem;">${initials(s.full_name)}</div>${esc(s.full_name)}</div></td>
      <td>${s.session_count}</td>
      <td>${s.last_session ? fmtDate(s.last_session) : '—'}</td>
      <td>
        <div style="display:flex;align-items:center;gap:0.5rem;">
          <div class="progress-track" style="width:80px;"><div class="progress-fill" style="width:${Math.round((s.progress || 0) * 20)}%"></div></div>
          <span style="font-size:0.75rem;font-weight:600;">${s.progress ? (s.progress * 20).toFixed(0) + '%' : '—'}</span>
        </div>
      </td>
      <td><span class="pill pill-green">Active</span></td>
    </tr>`).join('') || '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:1.5rem;">No students yet.</td></tr>';
}

async function loadTutorSchedule() {
  const data = await apiFetch('get_tutor_schedule');
  if (data.error) return;
  const el = document.getElementById('tutor-schedule-list');
  if (!el) return;
  const colors = ['', 'blue', 'amber', 'purple'];
  el.innerHTML = data.map((s, i) => `
    <div class="schedule-item">
      <div class="sch-time">${fmtTime(s.session_date)}</div>
      <div class="sch-card ${colors[i % colors.length]}">
        <div class="sch-title">${esc(s.student_name)}</div>
        <div class="sch-meta">${esc(s.subject)} · ${s.duration_mins} min · ${esc(s.mode)}</div>
      </div>
    </div>`).join('') || '<p style="color:var(--muted);font-size:0.85rem;">No upcoming sessions.</p>';
  buildCal('tutorCal');
}

async function loadTutorPendingSessions() {
  const data = await apiFetch('get_tutor_schedule');
  if (data.error) return;
  const pending = data.filter(s => s.status === 'Pending');
  const tbody = document.getElementById('tutor-pending-tbody');
  if (!tbody) return;
  tbody.innerHTML = pending.map(s => `
    <tr>
      <td><div class="td-name"><div class="avatar" style="background:#0f766e;width:30px;height:30px;font-size:0.7rem;">${initials(s.student_name)}</div>${esc(s.student_name)}</div></td>
      <td>${esc(s.subject)}</td>
      <td>${fmtDate(s.session_date)}</td>
      <td>${esc(s.mode)}</td>
      <td>
        <button class="btn btn-primary" style="padding:0.3rem 0.9rem;font-size:0.75rem;margin-right:0.4rem;" onclick="updateSessionStatus(${s.id},'Confirmed',this)">Accept</button>
        <button class="btn btn-ghost" style="padding:0.3rem 0.9rem;font-size:0.75rem;color:var(--red);border-color:var(--red);" onclick="updateSessionStatus(${s.id},'Cancelled',this)">Decline</button>
      </td>
    </tr>`).join('') || '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:1rem;">No pending requests.</td></tr>';
}

async function updateSessionStatus(id, status, btn) {
  btn.disabled = true;
  const data = await apiFetch('update_session_status', { id, status }, 'POST');
  if (data.error) { showToast(data.error, 'error'); btn.disabled = false; return; }
  showToast(`Session ${status.toLowerCase()} successfully.`, 'success');
  btn.closest('tr').remove();
}

async function loadTutorEarnings() {
  const data = await apiFetch('get_tutor_earnings');
  if (data.error) return;
  const tbody = document.getElementById('tutor-earnings-tbody');
  if (!tbody) return;
  tbody.innerHTML = data.map(p => `
    <tr>
      <td>${fmtDate(p.created_at)}</td>
      <td>${esc(p.student_name)}</td>
      <td>${p.total_sessions} session(s)</td>
      <td>KSh ${Number(p.amount).toLocaleString()}</td>
      <td>${pillPayment(p.status)}</td>
    </tr>`).join('') || '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:1.5rem;">No earnings yet.</td></tr>';
}

async function saveAvailability(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  const data = await apiFetch('set_availability', Object.fromEntries(fd.entries()), 'POST');
  if (data.error) { showToast(data.error, 'error'); return; }
  closeModal('avail-modal');
  showToast(data.message, 'success');
}

// ── ADMIN DASHBOARD ───────────────────────
async function initAdminDash() {
  const stats = await apiFetch('admin_stats');
  if (!stats.error) {
    setEl('admin-stat-students', Number(stats.total_students).toLocaleString());
    setEl('admin-stat-tutors', stats.active_tutors);
    setEl('admin-stat-sessions', Number(stats.month_sessions).toLocaleString());
    setEl('admin-stat-revenue', formatKshShort(stats.month_revenue));
    setEl('admin-stat-disputes', stats.open_disputes);
  }
  buildChart('admin-chart', chartData.adminSess);
  loadAdminPendingTutors();
}

async function loadAdminPendingTutors() {
  const data = await apiFetch('admin_get_pending_tutors');
  if (data.error) return;
  const el = document.getElementById('admin-pending-tutors');
  if (!el) return;
  if (!data.length) { el.innerHTML = '<p style="color:var(--muted);font-size:0.85rem;padding:0.5rem 0;">No pending approvals.</p>'; return; }
  el.innerHTML = data.map(t => `
    <div style="display:flex;align-items:center;gap:0.8rem;padding:0.7rem;border:1px solid var(--line);border-radius:8px;">
      <div class="avatar" style="background:${t.avatar_color};width:36px;height:36px;font-size:0.75rem;">${initials(t.full_name)}</div>
      <div style="flex:1;"><div style="font-weight:600;font-size:0.85rem;">${esc(t.full_name)}</div><div style="font-size:0.75rem;color:var(--muted);">${esc(t.subject)} · ${esc(t.level)}</div></div>
      <button class="btn btn-primary" style="padding:0.3rem 0.8rem;font-size:0.75rem;" onclick="approveTutor(${t.user_id},this)">Approve</button>
      <button style="padding:0.3rem 0.6rem;font-size:0.75rem;background:transparent;border:1px solid var(--line);border-radius:5px;cursor:pointer;color:var(--red);" onclick="rejectTutor(${t.user_id},this)">Reject</button>
    </div>`).join('');
}

async function approveTutor(userId, btn) {
  btn.disabled = true;
  const data = await apiFetch('admin_approve_tutor', { user_id: userId }, 'POST');
  if (data.error) { showToast(data.error, 'error'); btn.disabled = false; return; }
  showToast(data.message, 'success');
  btn.closest('div[style]').remove();
}

async function rejectTutor(userId, btn) {
  btn.disabled = true;
  const data = await apiFetch('admin_reject_tutor', { user_id: userId }, 'POST');
  if (data.error) { showToast(data.error, 'error'); btn.disabled = false; return; }
  showToast(data.message, 'success');
  btn.closest('div[style]').remove();
}

async function loadAdminUsers() {
  const q = document.getElementById('admin-user-search')?.value || '';
  const data = await apiFetch('admin_get_users', { q });
  if (data.error) return;
  const tbody = document.getElementById('admin-users-tbody');
  if (!tbody) return;
  tbody.innerHTML = data.map(u => `
    <tr>
      <td><div class="td-name"><div class="avatar" style="background:${u.avatar_color};width:30px;height:30px;font-size:0.7rem;">${initials(u.full_name)}</div>${esc(u.full_name)}</div></td>
      <td style="text-transform:capitalize;">${esc(u.role)}</td>
      <td>${esc(u.email)}</td>
      <td>${fmtDate(u.created_at, true)}</td>
      <td>${pillUser(u.status)}</td>
      <td><button class="panel-action">View</button></td>
    </tr>`).join('');
}

async function loadAdminTutors() {
  const data = await apiFetch('admin_get_pending_tutors');
  if (data.error) return;



  const allData = await apiFetch('admin_get_active_tutors');
  const tbody = document.getElementById("admin-users-tbody-tutors");
  
  if (!tbody) return;
  tbody.innerHTML = allData.map(u => `
    <tr>
      <td style="text-transform:capitalize;">${esc(u.full_name)}</td>
      <td>${esc(u.subject)}</td>
      <td>${u.level}</td>
      <td>${esc(u.email)}</td>
      <td>${pillUser(u.status)}</td>
      <td>Action</td>
    </tr>`).join('');

}

async function loadAdminSessions() {
  const data = await apiFetch('admin_get_sessions');
  if (data.error) return;
  const tbody = document.getElementById('admin-sessions-tbody');
  if (!tbody) return;
  tbody.innerHTML = data.map(s => `
    <tr>
      <td>${esc(s.student_name)}</td>
      <td>${esc(s.tutor_name)}</td>
      <td>${esc(s.subject)}</td>
      <td>${fmtDate(s.session_date)}</td>
      <td>${s.duration_mins} min</td>
      <td>${pillStatus(s.status)}</td>
      <td>${s.amount ? 'KSh ' + Number(s.amount).toLocaleString() : '—'}</td>
    </tr>`).join('');
}

async function loadAdminPayments() {
  const data = await apiFetch('admin_get_payments');
  if (data.error) return;
  const tbody = document.getElementById('admin-payments-tbody');
  if (!tbody) return;
  tbody.innerHTML = data.map(p => `
    <tr>
      <td>${fmtDate(p.created_at)}</td>
      <td>${esc(p.student_name)}</td>
      <td>${esc(p.tutor_name)}</td>
      <td>KSh ${Number(p.amount).toLocaleString()}</td>
      <td>${esc(p.method)}</td>
      <td>${pillPayment(p.status)}</td>
    </tr>`).join('');
}

async function loadAdminDisputes() {
  const data = await apiFetch('admin_get_disputes');
  if (data.error) return;
  const tbody = document.getElementById('admin-disputes-tbody');
  if (!tbody) return;
  tbody.innerHTML = data.map(d => `
    <tr>
      <td>${esc(d.ref_code)}</td>
      <td>${esc(d.raised_name)}</td>
      <td>${esc(d.against_name)}</td>
      <td>${esc(d.issue)}</td>
      <td>${fmtDate(d.created_at, true)}</td>
      <td>${pillPriority(d.priority)}</td>
      <td>${d.status === 'Open' ? `<button class="btn btn-primary" style="padding:0.3rem 0.8rem;font-size:0.75rem;" onclick="resolveDispute(${d.id},this)">Resolve</button>` : '<span class="pill pill-gray">Resolved</span>'}</td>
    </tr>`).join('');
}

async function resolveDispute(id, btn) {
  btn.disabled = true;
  const data = await apiFetch('resolve_dispute', { id }, 'POST');
  if (data.error) { showToast(data.error, 'error'); btn.disabled = false; return; }
  showToast(data.message, 'success');
  btn.closest('td').innerHTML = '<span class="pill pill-gray">Resolved</span>';
}

// ── PROFILE SAVE ──────────────────────────
async function saveProfile(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  const btn = e.target.querySelector('button[type=submit]');
  btn.disabled = true; btn.textContent = 'Saving...';
  const data = await apiFetch('update_profile', Object.fromEntries(fd.entries()), 'POST');
  btn.disabled = false; btn.textContent = 'Save Changes';
  showToast(data.error || data.message, data.error ? 'error' : 'success');
}

// ── FILTER ────────────────────────────────
async function filterStuTutors() {
  const q = document.getElementById('stuSearch')?.value || '';
  const lvl = document.getElementById('stuLevel')?.value || '';
  const data = await apiFetch('get_tutors', { q, level: lvl });
  renderStuTutors(data.error ? [] : data);
}

function filterHero() {
  const q = document.getElementById('heroSearch')?.value || '';
  loadHeroTutors(q);
}

// ── MODAL HELPERS ─────────────────────────
function openModal(id) { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

document.addEventListener('click', e => {
  if (e.target.classList.contains('overlay')) e.target.classList.remove('open');
});

function showToast(msg, type = 'info') {
  const c = document.getElementById('toastContainer');
  const t = document.createElement('div');
  t.className = 'toast-msg';
  if (type === 'error') t.style.borderLeftColor = 'var(--red)';
  if (type === 'success') t.style.borderLeftColor = '#16a34a';
  t.textContent = msg;
  c.appendChild(t);
  requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('show')));
  setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 400); }, 3500);
}

const chartData = {
  months: [{ l: 'Aug', v: 28 }, { l: 'Sep', v: 35 }, { l: 'Oct', v: 42 }, { l: 'Nov', v: 38 }, { l: 'Dec', v: 20 }, { l: 'Jan', v: 45 }, { l: 'Feb', v: 50 }, { l: 'Mar', v: 47, h: true }],
  earnings: [{ l: 'Aug', v: 14000 }, { l: 'Sep', v: 17500 }, { l: 'Oct', v: 21000 }, { l: 'Nov', v: 19000 }, { l: 'Dec', v: 10000 }, { l: 'Jan', v: 22500 }, { l: 'Feb', v: 20500 }, { l: 'Mar', v: 23500, h: true }],
  adminSess: [{ l: 'Aug', v: 1400 }, { l: 'Sep', v: 1750 }, { l: 'Oct', v: 1900 }, { l: 'Nov', v: 2100 }, { l: 'Dec', v: 1200 }, { l: 'Jan', v: 2200 }, { l: 'Feb', v: 2100 }, { l: 'Mar', v: 2314, h: true }]
};

function buildChart(id, data) {
  const el = document.getElementById(id);
  if (!el) return;
  const max = Math.max(...data.map(d => d.v));
  el.innerHTML = data.map(d => `
    <div class="chart-bar-wrap">
      <div class="chart-bar ${d.h ? 'highlight' : ''}" style="height:${Math.round((d.v / max) * 140)}px" title="${d.l}: ${d.v}"></div>
      <div class="chart-bar-label">${d.l}</div>
    </div>`).join('');
}

function buildCal(id) {
  const el = document.getElementById(id);
  if (!el) return;
  const days = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
  const sessions = [3, 7, 10, 12, 14, 17, 19, 21, 24, 28];
  const now = new Date();
  let html = `<div class="cal-header"><div class="cal-title">${now.toLocaleString('default', { month: 'long' })} ${now.getFullYear()}</div><div style="display:flex;gap:4px;"><button class="cal-nav">&lt;</button><button class="cal-nav">&gt;</button></div></div>`;
  html += '<div class="cal-grid">';
  days.forEach(d => html += `<div class="cal-day-name">${d}</div>`);
  for (let i = 0; i < 6; i++) html += '<div class="cal-day other-month"></div>';
  for (let d = 1; d <= 31; d++) {
    const cls = d === now.getDate() ? 'today' : sessions.includes(d) ? 'has-session' : '';
    html += `<div class="cal-day ${cls}">${d}</div>`;
  }
  for (let i = 0; i < 4; i++) html += '<div class="cal-day other-month"></div>';
  html += '</div>';
  el.innerHTML = html;
}

function esc(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
function initials(name) { return String(name || '').split(' ').slice(0, 2).map(p => p[0] || '').join('').toUpperCase() || 'U'; }
function setEl(id, val) { const el = document.getElementById(id); if (el) el.textContent = val; }
function formatKsh(n) { return 'KSh ' + Number(n).toLocaleString(); }
function formatKshShort(n) { n = Number(n); return n >= 1000000 ? (n / 1000000).toFixed(1) + 'M' : n >= 1000 ? (n / 1000).toFixed(0) + 'K' : n.toLocaleString(); }
function fmtDate(d, short = false) {
  if (!d) return '—';
  const dt = new Date(d);
  if (short) return dt.toLocaleDateString('en-KE', { month: 'short', year: 'numeric' });
  return dt.toLocaleString('en-KE', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
function fmtTime(d) { return new Date(d).toLocaleTimeString('en-KE', { hour: '2-digit', minute: '2-digit' }); }
function timeAgo(d) {
  const diff = (Date.now() - new Date(d)) / 1000;
  if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
  if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
  return Math.floor(diff / 86400) + 'd ago';
}
function pillStatus(s) {
  const map = { Completed: 'pill-gray', Confirmed: 'pill-green', Pending: 'pill-yellow', Ongoing: 'pill-blue', Cancelled: 'pill-red' };
  return `<span class="pill ${map[s] || 'pill-gray'}">${s}</span>`;
}
function pillPayment(s) {
  const map = { Cleared: 'pill-green', Pending: 'pill-yellow', Failed: 'pill-red', Refunded: 'pill-blue' };
  return `<span class="pill ${map[s] || 'pill-gray'}">${s}</span>`;
}
function pillUser(s) {
  const map = { active: 'pill-green', pending: 'pill-yellow', suspended: 'pill-red' };
  return `<span class="pill ${map[s] || 'pill-gray'}">${s}</span>`;
}
function pillPriority(p) {
  const map = { High: 'pill-red', Medium: 'pill-yellow', Low: 'pill-gray' };
  return `<span class="pill ${map[p] || 'pill-gray'}">${p}</span>`;
}

document.addEventListener('DOMContentLoaded', () => {
  loadHeroTutors();
  buildChart('stu-chart', chartData.months);
  buildChart('tutor-chart', chartData.earnings);
  buildChart('admin-chart', chartData.adminSess);
  buildCal('tutorCal');

  document.getElementById('heroSearch')?.addEventListener('keyup', e => {
    if (e.key === 'Enter') filterHero();
  });

  document.getElementById('admin-user-search')?.addEventListener('input', loadAdminUsers);
});
