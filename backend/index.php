<?php
require_once __DIR__ . '/includes/config.php';

// If already logged in, redirect to correct dashboard
$autoView = '';
if (isLoggedIn()) {
  $role = currentRole();
  if ($role === 'student') $autoView = 'student-dash';
  elseif ($role === 'tutor')   $autoView = 'tutor-dash';
  elseif ($role === 'admin')   $autoView = 'admin-dash';
}

$u = currentUser();
$uName    = $u['full_name'] ?? '';
$uEmail   = $u['email']     ?? '';
$uPhone   = $u['phone']     ?? '';
$uColor   = $u['avatar_color'] ?? '#0f766e';
$uInitials = initials($uName);
$uRole    = currentRole();

// Get tutor-specific data if logged in as tutor
$tutorData = [];
if ($uRole === 'tutor') {
  $stmt = db()->prepare('SELECT * FROM tutors WHERE user_id = ?');
  $stmt->execute([$u['id'] ?? 0]);
  $tutorData = $stmt->fetch() ?: [];
}
// Get student-specific data if logged in as student
$studentData = [];
if ($uRole === 'student') {
  $stmt = db()->prepare('SELECT * FROM students WHERE user_id = ?');
  $stmt->execute([$u['id'] ?? 0]);
  $studentData = $stmt->fetch() ?: [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>MT. Kenya University — Online Tutor Management System</title>
  <meta name="description" content="MT. Kenya University Online Tutor Management System" />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/assets/css/style.css" />
</head>

<body>

  <?php if ($autoView): ?>
    <script>
      window.addEventListener('DOMContentLoaded', () => {
        showView('<?= $autoView ?>');
        <?php if ($autoView === 'student-dash'): ?>initStudentDash();
      <?php endif; ?>
      <?php if ($autoView === 'tutor-dash'):   ?>initTutorDash();
      <?php endif; ?>
      <?php if ($autoView === 'admin-dash'):   ?>initAdminDash();
      <?php endif; ?>
      });
    </script>
  <?php endif; ?>

  <!-- ══════════════════ LANDING ══════════════════ -->
  <div id="landing" class="view<?= !$autoView ? ' active' : '' ?>">
    <nav class="landing-nav">
      <div class="logo">MT. <span>Kenya University</span></div>
      <ul>
        <li><a href="#portal">Find Tutors</a></li>
        <li><a href="#">Subjects</a></li>
        <li><a href="#how-it-works">How It Works</a></li>
      </ul>
      <div class="nav-actions">
        <button class="btn btn-ghost" onclick="openLogin()">Sign In</button>
        <button class="btn btn-primary" onclick="openRegister()">Get Started</button>
      </div>
    </nav>

    <div class="hero">
      <div>
        <div class="hero-eyebrow">MT. Kenya University Tutor Management System</div>
        <h1>Connect with Verified <em>MKU</em> Tutors. Learn Smarter.</h1>
        <p class="hero-desc">A centralised platform for students, tutors, and administrators. Book sessions, track progress, and pay securely via M-Pesa.</p>
        <div class="hero-btns">
          <button class="btn btn-primary" style="padding:0.8rem 2rem;font-size:0.95rem;" onclick="openLogin()">Student Portal</button>
          <button class="btn btn-ghost" style="padding:0.8rem 2rem;font-size:0.95rem;" onclick="openLogin()">Tutor Portal</button>
        </div>
      </div>
      <div class="hero-right">
        <h3>Find a Tutor</h3>
        <div class="search-row">
          <input type="text" id="heroSearch" placeholder="Subject or tutor name..." />
          <button onclick="filterHero()">Search</button>
        </div>
        <div class="mini-tutor-list" id="heroList"></div>
      </div>
    </div>


    <div class="features-section">
      <div class="section-header" id="how-it-works">
        <h2>Everything in One Place</h2>
      </div>
      <div class="features-grid">
        <div class="feature-card">
          <h3>Verified Tutors</h3>
          <p>Every tutor goes through strict qualification checks before being approved on the platform.</p>
        </div>
        <div class="feature-card">
          <h3>Smart Scheduling</h3>
          <p>View tutor availability in real-time and book sessions that align with your timetable.</p>
        </div>
        <div class="feature-card">
          <h3>In-App Messaging</h3>
          <p>Communicate directly with tutors, share notes, and get answers before each session.</p>
        </div>
        <div class="feature-card">
          <h3>Progress Tracking</h3>
          <p>Real-time dashboards that display academic performance, attendance, and session history.</p>
        </div>
        <div class="feature-card">
          <h3>M-Pesa Integration</h3>
          <p>Pay for sessions securely and instantly via M-Pesa — no foreign cards needed.</p>
        </div>
        <div class="feature-card">
          <h3>Admin Controls</h3>
          <p>Administrators monitor sessions, manage users, resolve disputes, and generate reports.</p>
        </div>
      </div>
    </div>

    <div class="roles-section">
      <div class="section-header" id="portal">
        <div class="eyebrow">Access Your Portal</div>
        <h2>Choose Your Role</h2>
      </div>
      <div class="roles-grid">
        <div class="role-card student" onclick="openLogin()">
          <div class="role-label">Portal</div>
          <h3>Student</h3>
          <p>Find tutors, book sessions, track your progress, and pay securely from one dashboard.</p>
          <div class="role-link">Enter Student Portal</div>
        </div>
        <div class="role-card tutor" onclick="openLogin()">
          <div class="role-label">Portal</div>
          <h3>Tutor</h3>
          <p>Manage your schedule, track earnings, communicate with students, and grow your reach.</p>
          <div class="role-link">Enter Tutor Portal</div>
        </div>
        <div class="role-card admin" onclick="openLogin()">
          <div class="role-label">Portal</div>
          <h3>Admin</h3>
          <p>Oversee all platform activity, approve tutors, resolve disputes, and generate reports.</p>
          <div class="role-link">Enter Admin Portal</div>
        </div>
      </div>
    </div>

    <footer style="background:var(--dark);color:rgba(255,255,255,0.4);text-align:center;padding:2rem;font-size:0.8rem;">
      <span style="color:white;font-weight:600;">MT. Kenya University</span> · Online Tutor Management System · Mount Kenya University
    </footer>
  </div>

  <!-- ══════════════════ STUDENT DASH ══════════════════ -->
  <div id="student-dash" class="view">
    <div class="dash-wrap">
      <aside class="sidebar">
        <div class="sidebar-logo">MT.<span>Kenya</span></div>
        <div class="sidebar-role">Student Portal</div>
        <div class="sidebar-section">Main</div>
        <div class="sidebar-item active" onclick="setActive(this,'student-overview')">
          <svg viewBox="0 0 24 24">
            <rect x="3" y="3" width="7" height="7" />
            <rect x="14" y="3" width="7" height="7" />
            <rect x="14" y="14" width="7" height="7" />
            <rect x="3" y="14" width="7" height="7" />
          </svg>
          Overview
        </div>
        <div class="sidebar-item" onclick="setActive(this,'student-tutors')">
          <svg viewBox="0 0 24 24">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
          Find Tutors
        </div>
        <div class="sidebar-item" onclick="setActive(this,'student-sessions')">
          <svg viewBox="0 0 24 24">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <line x1="16" y1="2" x2="16" y2="6" />
            <line x1="8" y1="2" x2="8" y2="6" />
            <line x1="3" y1="10" x2="21" y2="10" />
          </svg>
          My Sessions
        </div>
        <div class="sidebar-item" onclick="setActive(this,'student-progress')">
          <svg viewBox="0 0 24 24">
            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
          </svg>
          Progress
        </div>
        <div class="sidebar-item" onclick="setActive(this,'student-messages')">
          <svg viewBox="0 0 24 24">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
          </svg>
          Messages
        </div>
        <div class="sidebar-section">Account</div>
        <div class="sidebar-item" onclick="setActive(this,'student-payments')">
          <svg viewBox="0 0 24 24">
            <rect x="1" y="4" width="22" height="16" rx="2" />
            <line x1="1" y1="10" x2="23" y2="10" />
          </svg>
          Payments
        </div>
        <div class="sidebar-item" onclick="setActive(this,'student-profile')">
          <svg viewBox="0 0 24 24">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
          </svg>
          Profile
        </div>
        <div class="sidebar-bottom">
          <div class="user-pill">
            <div class="avatar" style="background:<?= h($uColor) ?>;font-size:0.75rem;"><?= h($uInitials) ?></div>
            <div class="user-pill-info">
              <div class="name"><?= h($uName ?: 'Student') ?></div>
              <div class="role-tag">Student</div>
            </div>
          </div>
          <button class="signout-btn" onclick="doLogout()">Sign Out</button>
        </div>
      </aside>

      <div class="dash-main">
        <div class="dash-topbar">
          <div class="topbar-title" id="student-page-title">Overview</div>
          <div class="topbar-right">
            <button class="notif-btn"><svg viewBox="0 0 24 24">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
              </svg>
              <div class="notif-dot"></div>
            </button>
            <div class="avatar" style="background:<?= h($uColor) ?>"><?= h($uInitials) ?></div>
          </div>
        </div>
        <div class="dash-content">

          <!-- OVERVIEW -->
          <div class="tab-content active" id="student-overview">
            <div class="kpi-row">
              <div class="kpi-card">
                <div class="kpi-label">Sessions Completed</div>
                <div class="kpi-value" id="stu-stat-completed">—</div>
                <div class="kpi-change up">This term</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:70%"></div>
                </div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Upcoming Sessions</div>
                <div class="kpi-value" id="stu-stat-upcoming">—</div>
                <div class="kpi-change up">Confirmed &amp; Pending</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:40%;background:#3b82f6"></div>
                </div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Total Spent (KSh)</div>
                <div class="kpi-value" id="stu-stat-spent">—</div>
                <div class="kpi-change" style="color:var(--muted)">This term</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:60%;background:#b45309"></div>
                </div>
              </div>
            </div>
            <div class="dash-grid-2">
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Monthly Sessions</div><button class="panel-action">View All</button>
                </div>
                <div class="panel-body">
                  <div class="chart-area" id="stu-chart"></div>
                </div>
              </div>
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Today's Schedule</div><button class="panel-action" onclick="setActive(document.querySelector('#student-dash .sidebar-item:nth-child(7)'),'student-sessions')">Full Calendar</button>
                </div>
                <div class="panel-body">
                  <div class="schedule-list">
                    <div class="schedule-item">
                      <div class="sch-time">08:00 AM</div>
                      <div class="sch-card">
                        <div class="sch-title">Computer Science — Agnes Wanjiku</div>
                        <div class="sch-meta">Intro to DSA II · 1 hour · Online</div>
                      </div>
                    </div>
                    <div class="schedule-item">
                      <div class="sch-time">02:00 PM</div>
                      <div class="sch-card blue">
                        <div class="sch-title">Finance and Economics — Faith Muthoni</div>
                        <div class="sch-meta">Intro to Finance · 1 hour · In-Person</div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="dash-grid-2">
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Subject Progress</div>
                </div>
                <div class="panel-body">
                  <div class="progress-row">
                    <div class="progress-item">
                      <div class="progress-label"><span>Computer Science</span><span>78%</span></div>
                      <div class="progress-track">
                        <div class="progress-fill" style="width:78%"></div>
                      </div>
                    </div>
                    <div class="progress-item">
                      <div class="progress-label"><span>Finance and Economis</span><span>65%</span></div>
                      <div class="progress-track">
                        <div class="progress-fill blue" style="width:65%"></div>
                      </div>
                    </div>
                    <div class="progress-item">
                      <div class="progress-label"><span>BIT</span><span>88%</span></div>
                      <div class="progress-track">
                        <div class="progress-fill amber" style="width:88%"></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Recent Messages</div><button class="panel-action" onclick="setActive(document.querySelector('#student-dash .sidebar-item:nth-child(11)'),'student-messages')">View All</button>
                </div>
                <div class="panel-body" id="messages-list-preview"></div>
              </div>
            </div>
          </div>

          <!-- FIND TUTORS -->
          <div class="tab-content" id="student-tutors">
            <div style="display:flex;gap:0.8rem;margin-bottom:1.4rem;flex-wrap:wrap;">
              <input type="text" id="stuSearch" placeholder="Search subject or tutor..." style="flex:1;min-width:180px;padding:0.65rem 1rem;border:1.5px solid var(--line);border-radius:8px;font-family:'Outfit',sans-serif;font-size:0.875rem;outline:none;" oninput="filterStuTutors()" />
              <select id="stuLevel" style="padding:0.65rem 1rem;border:1.5px solid var(--line);border-radius:8px;font-family:'Outfit',sans-serif;font-size:0.875rem;outline:none;background:white;" onchange="filterStuTutors()">
                <option value="">All Levels</option>
                <option>Primary</option>
                <option>Secondary</option>
                <option>University</option>
              </select>
            </div>
            <div id="stuTutorGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.2rem;"></div>
          </div>

          <!-- SESSIONS -->
          <div class="tab-content" id="student-sessions">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.4rem;">
              <div>
                <div style="font-size:0.75rem;color:var(--muted);font-weight:600;letter-spacing:0.06em;text-transform:uppercase;margin-bottom:0.3rem;">Manage</div>
                <div style="font-family:'Cormorant Garamond',serif;font-size:1.5rem;font-weight:700;">My Sessions</div>
              </div>
              <button class="btn btn-primary" onclick="populateBookTutors();openModal('book-modal')" style="font-size:0.85rem;">Book New Session</button>
            </div>
            <div class="panel">
              <div class="panel-header">
                <div class="panel-title">All Sessions</div>
              </div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Tutor</th>
                    <th>Subject</th>
                    <th>Date &amp; Time</th>
                    <th>Duration</th>
                    <th>Mode</th>
                    <th>Status</th>
                    <th>Amount</th>
                  </tr>
                </thead>
                <tbody id="stu-sessions-tbody">
                  <tr>
                    <td colspan="7" style="text-align:center;color:var(--muted);padding:1.5rem;">Loading...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- PROGRESS -->
          <div class="tab-content" id="student-progress">
            <div class="kpi-row">
              <div class="kpi-card">
                <div class="kpi-label">Overall Score</div>
                <div class="kpi-value">76%</div>
                <div class="kpi-change up">+4% this month</div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Assignments Done</div>
                <div class="kpi-value">22</div>
                <div class="kpi-change up">+5 this week</div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Attendance Rate</div>
                <div class="kpi-value">93%</div>
                <div class="kpi-change up">Excellent</div>
              </div>
            </div>
            <div class="dash-grid-2">
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Subject Performance</div>
                </div>
                <div class="panel-body">
                  <div class="progress-row">
                    <div class="progress-item">
                      <div class="progress-label"><span>Computer Science</span><span>78%</span></div>
                      <div class="progress-track">
                        <div class="progress-fill" style="width:78%"></div>
                      </div>
                    </div>
                    <div class="progress-item">
                      <div class="progress-label"><span>BIT</span><span>65%</span></div>
                      <div class="progress-track">
                        <div class="progress-fill blue" style="width:65%"></div>
                      </div>
                    </div>
                    <div class="progress-item">
                      <div class="progress-label"><span>Economic And Finance</span><span>88%</span></div>
                      <div class="progress-track">
                        <div class="progress-fill amber" style="width:88%"></div>
                      </div>
                    </div>
                    <div class="progress-item">
                      <div class="progress-label"><span>Data science and Applied Mathematics</span><span>52%</span></div>
                      <div class="progress-track">
                        <div class="progress-fill purple" style="width:52%"></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Tutor Feedback</div>
                </div>
                <div class="panel-body">
                  <div style="display:flex;flex-direction:column;gap:1rem;">
                    <div style="border:1px solid var(--line);border-radius:8px;padding:1rem;">
                      <div style="display:flex;justify-content:space-between;margin-bottom:0.4rem;"><span style="font-size:0.85rem;font-weight:700;">Agnes Wanjiku</span><span style="font-size:0.75rem;color:var(--muted);">13 Mar</span></div>
                      <p style="font-size:0.82rem;color:var(--slate);line-height:1.6;">Making excellent progress in Algebra. Recommend focusing more on quadratic equations this week.</p>
                      <div class="rating-stars" style="margin-top:0.4rem;font-size:0.82rem;">★★★★★</div>
                    </div>
                    <div style="border:1px solid var(--line);border-radius:8px;padding:1rem;">
                      <div style="display:flex;justify-content:space-between;margin-bottom:0.4rem;"><span style="font-size:0.85rem;font-weight:700;">Faith Muthoni</span><span style="font-size:0.75rem;color:var(--muted);">10 Mar</span></div>
                      <p style="font-size:0.82rem;color:var(--slate);line-height:1.6;">Needs to review Chapter 4 on Cell Division. Attendance and participation are great!</p>
                      <div class="rating-stars" style="margin-top:0.4rem;font-size:0.82rem;">★★★★☆</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- MESSAGES -->
          <div class="tab-content" id="student-messages">
            <div class="panel" style="max-width:700px;">
              <div class="panel-header">
                <div class="panel-title">Inbox</div><button class="panel-action">New Message</button>
              </div>
              <div class="panel-body" style="padding:0 1.6rem;">
                <div class="msg-list" id="messages-list">
                  <p style="padding:1rem;color:var(--muted)">Loading...</p>
                </div>
              </div>
            </div>
          </div>

          <!-- PAYMENTS -->
          <div class="tab-content" id="student-payments">
            <div class="kpi-row">
              <div class="kpi-card">
                <div class="kpi-label">Total Paid</div>
                <div class="kpi-value" id="stu-stat-spent-2">—</div>
                <div class="kpi-change" style="color:var(--muted)">KSh this term</div>
              </div>
            </div>
            <div class="panel">
              <div class="panel-header">
                <div class="panel-title">Payment History</div>
              </div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Tutor</th>
                    <th>Subject</th>
                    <th>Method</th>
                    <th>Amount</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody id="stu-payments-tbody">
                  <tr>
                    <td colspan="6" style="text-align:center;color:var(--muted);padding:1.5rem;">Loading...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- PROFILE -->
          <div class="tab-content" id="student-profile">
            <div class="panel" style="max-width:600px;">
              <div class="panel-header">
                <div class="panel-title">My Profile</div>
              </div>
              <div class="panel-body">
                <div style="display:flex;align-items:center;gap:1.2rem;margin-bottom:1.6rem;padding-bottom:1.4rem;border-bottom:1px solid var(--line);">
                  <div class="avatar" style="background:<?= h($uColor) ?>;width:60px;height:60px;font-size:1.1rem;"><?= h($uInitials) ?></div>
                  <div>
                    <div style="font-weight:700;font-size:1rem;"><?= h($uName) ?></div>
                    <div style="font-size:0.8rem;color:var(--muted);"><?= h($studentData['reg_number'] ?? '') ?> · Student</div>
                  </div>
                </div>
                <form onsubmit="saveProfile(event)">
                  <div class="form-row">
                    <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?= h($uName) ?>" required /></div>
                    <div class="form-group"><label>Registration No.</label><input type="text" value="<?= h($studentData['reg_number'] ?? '') ?>" readonly style="background:var(--bg)" /></div>
                  </div>
                  <div class="form-row">
                    <div class="form-group"><label>Email</label><input type="email" value="<?= h($uEmail) ?>" readonly style="background:var(--bg)" /></div>
                    <div class="form-group"><label>Phone (M-Pesa)</label><input type="tel" name="phone" value="<?= h($uPhone) ?>" /></div>
                  </div>
                  <div class="form-group"><label>Level of Study</label>
                    <select name="level">
                      <?php foreach (['Primary', 'Secondary', 'Diploma', 'Degree', 'Masters', 'PhD'] as $lvl): ?>
                        <option <?= ($studentData['level_of_study'] ?? '') === $lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- ══════════════════ TUTOR DASH ══════════════════ -->
  <div id="tutor-dash" class="view">
    <div class="dash-wrap">
      <aside class="sidebar">
        <div class="sidebar-logo">MT.<span>Kenya</span></div>
        <div class="sidebar-role">Tutor Portal</div>
        <div class="sidebar-section">Main</div>
        <div class="sidebar-item active" onclick="setActive(this,'tutor-overview')">
          <svg viewBox="0 0 24 24">
            <rect x="3" y="3" width="7" height="7" />
            <rect x="14" y="3" width="7" height="7" />
            <rect x="14" y="14" width="7" height="7" />
            <rect x="3" y="14" width="7" height="7" />
          </svg>
          Overview
        </div>
        <div class="sidebar-item" onclick="setActive(this,'tutor-students')">
          <svg viewBox="0 0 24 24">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
          </svg>
          My Students
        </div>
        <div class="sidebar-item" onclick="setActive(this,'tutor-schedule')">
          <svg viewBox="0 0 24 24">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <line x1="16" y1="2" x2="16" y2="6" />
            <line x1="8" y1="2" x2="8" y2="6" />
            <line x1="3" y1="10" x2="21" y2="10" />
          </svg>
          Schedule
        </div>
        <div class="sidebar-item" onclick="setActive(this,'tutor-messages')">
          <svg viewBox="0 0 24 24">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
          </svg>
          Messages
        </div>
        <div class="sidebar-section">Finance</div>
        <div class="sidebar-item" onclick="setActive(this,'tutor-earnings')">
          <svg viewBox="0 0 24 24">
            <line x1="12" y1="1" x2="12" y2="23" />
            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
          </svg>
          Earnings
        </div>
        <div class="sidebar-section">Account</div>
        <div class="sidebar-item" onclick="setActive(this,'tutor-profile')">
          <svg viewBox="0 0 24 24">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
          </svg>
          Profile
        </div>
        <div class="sidebar-bottom">
          <div class="user-pill">
            <div class="avatar" style="background:<?= h($uColor) ?>;font-size:0.75rem;"><?= h($uInitials) ?></div>
            <div class="user-pill-info">
              <div class="name"><?= h($uName ?: 'Tutor') ?></div>
              <div class="role-tag">Tutor<?= $tutorData ? ' — ' . h($tutorData['subject']) : '' ?></div>
            </div>
          </div>
          <button class="signout-btn" onclick="doLogout()">Sign Out</button>
        </div>
      </aside>

      <div class="dash-main">
        <div class="dash-topbar">
          <div class="topbar-title" id="tutor-page-title">Overview</div>
          <div class="topbar-right">
            <button class="notif-btn"><svg viewBox="0 0 24 24">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
              </svg>
              <div class="notif-dot"></div>
            </button>
            <div class="avatar" style="background:<?= h($uColor) ?>"><?= h($uInitials) ?></div>
          </div>
        </div>
        <div class="dash-content">

          <!-- OVERVIEW -->
          <div class="tab-content active" id="tutor-overview">
            <div class="kpi-row">
              <div class="kpi-card">
                <div class="kpi-label">Active Students</div>
                <div class="kpi-value" id="tutor-stat-students">—</div>
                <div class="kpi-change up">This month</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:75%"></div>
                </div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Sessions This Month</div>
                <div class="kpi-value" id="tutor-stat-sessions">—</div>
                <div class="kpi-change up">Completed</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:80%;background:#3b82f6"></div>
                </div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Monthly Earnings (KSh)</div>
                <div class="kpi-value" id="tutor-stat-earnings">—</div>
                <div class="kpi-change up">Cleared</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:65%;background:#16a34a"></div>
                </div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Avg. Rating</div>
                <div class="kpi-value" id="tutor-stat-rating">—</div>
                <div class="kpi-change up">All reviews</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:98%;background:#b45309"></div>
                </div>
              </div>
            </div>
            <div class="dash-grid-2">
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Earnings Overview</div>
                </div>
                <div class="panel-body">
                  <div class="chart-area" id="tutor-chart"></div>
                </div>
              </div>
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Today's Sessions</div>
                </div>
                <div class="panel-body">
                  <div class="schedule-list">
                    <div class="schedule-item">
                      <div class="sch-time">08:00 AM</div>
                      <div class="sch-card">
                        <div class="sch-title">Loading...</div>
                        <div class="sch-meta">Please wait</div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="panel">
              <div class="panel-header">
                <div class="panel-title">Pending Session Requests</div>
              </div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Student</th>
                    <th>Subject</th>
                    <th>Requested Date</th>
                    <th>Mode</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="tutor-pending-tbody">
                  <tr>
                    <td colspan="5" style="text-align:center;color:var(--muted);padding:1rem;">Loading...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- STUDENTS -->
          <div class="tab-content" id="tutor-students">
            <div class="panel">
              <div class="panel-header">
                <div class="panel-title">My Students</div>
              </div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Name</th>
                    <th>Sessions</th>
                    <th>Last Session</th>
                    <th>Progress</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody id="tutor-students-tbody">
                  <tr>
                    <td colspan="5" style="text-align:center;color:var(--muted);padding:1.5rem;">Loading...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- SCHEDULE -->
          <div class="tab-content" id="tutor-schedule">
            <div class="dash-grid-2">
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Upcoming Sessions</div><button class="panel-action" onclick="openModal('avail-modal')">Set Availability</button>
                </div>
                <div class="panel-body">
                  <div class="schedule-list" id="tutor-schedule-list">
                    <p style="color:var(--muted);font-size:0.85rem;">Loading...</p>
                  </div>
                </div>
              </div>
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Calendar</div>
                </div>
                <div class="panel-body">
                  <div class="mini-cal" id="tutorCal"></div>
                </div>
              </div>
            </div>
          </div>

          <!-- MESSAGES -->
          <div class="tab-content" id="tutor-messages">
            <div class="panel" style="max-width:700px;">
              <div class="panel-header">
                <div class="panel-title">Inbox</div>
              </div>
              <div class="panel-body" style="padding:0 1.6rem;">
                <div class="msg-list" id="messages-list">
                  <p style="padding:1rem;color:var(--muted)">Loading...</p>
                </div>
              </div>
            </div>
          </div>

          <!-- EARNINGS -->
          <div class="tab-content" id="tutor-earnings">
            <div class="kpi-row">
              <div class="kpi-card">
                <div class="kpi-label">This Month (KSh)</div>
                <div class="kpi-value" id="tutor-stat-earnings-2">—</div>
                <div class="kpi-change up">Cleared payments</div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Pending Payout (KSh)</div>
                <div class="kpi-value" id="tutor-stat-pending">—</div>
                <div class="kpi-change" style="color:var(--muted)">Awaiting clearance</div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Total All Time (KSh)</div>
                <div class="kpi-value" id="tutor-stat-total">—</div>
                <div class="kpi-change up">Since joining</div>
              </div>
            </div>
            <div class="panel">
              <div class="panel-header">
                <div class="panel-title">Payment Records</div>
              </div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Student</th>
                    <th>Sessions</th>
                    <th>Amount</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody id="tutor-earnings-tbody">
                  <tr>
                    <td colspan="5" style="text-align:center;color:var(--muted);padding:1.5rem;">Loading...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TUTOR PROFILE -->
          <div class="tab-content" id="tutor-profile">
            <div class="panel" style="max-width:620px;">
              <div class="panel-header">
                <div class="panel-title">Tutor Profile</div>
              </div>
              <div class="panel-body">
                <div style="display:flex;align-items:center;gap:1.2rem;margin-bottom:1.6rem;padding-bottom:1.4rem;border-bottom:1px solid var(--line);">
                  <div class="avatar" style="background:<?= h($uColor) ?>;width:60px;height:60px;font-size:1.1rem;"><?= h($uInitials) ?></div>
                  <div>
                    <div style="font-weight:700;font-size:1rem;"><?= h($uName) ?></div>
                    <div style="font-size:0.8rem;color:var(--muted);"><?= h($tutorData['subject'] ?? '') ?> Tutor · <?= h($tutorData['rating'] ?? '0') ?> Rating</div>
                  </div>
                </div>
                <form onsubmit="saveProfile(event)">
                  <div class="form-row">
                    <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?= h($uName) ?>" required /></div>
                    <div class="form-group"><label>Subject</label><input type="text" value="<?= h($tutorData['subject'] ?? '') ?>" readonly style="background:var(--bg)" /></div>
                  </div>
                  <div class="form-row">
                    <div class="form-group"><label>Email</label><input type="email" value="<?= h($uEmail) ?>" readonly style="background:var(--bg)" /></div>
                    <div class="form-group"><label>Phone (M-Pesa)</label><input type="tel" name="phone" value="<?= h($uPhone) ?>" /></div>
                  </div>
                  <div class="form-row">
                    <div class="form-group"><label>Rate (KSh/hr)</label><input type="number" name="rate" value="<?= h($tutorData['rate_per_hour'] ?? 500) ?>" /></div>
                    <div class="form-group"><label>Level</label><input type="text" value="<?= h($tutorData['level'] ?? '') ?>" readonly style="background:var(--bg)" /></div>
                  </div>
                  <div class="form-group"><label>Bio</label><textarea name="bio" rows="3"><?= h($tutorData['bio'] ?? '') ?></textarea></div>
                  <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- ══════════════════ ADMIN DASH ══════════════════ -->
  <div id="admin-dash" class="view">
    <div class="dash-wrap">
      <aside class="sidebar">
        <div class="sidebar-logo">MT.<span>Kenya</span></div>
        <div class="sidebar-role">Admin Portal</div>
        <div class="sidebar-section">Main</div>
        <div class="sidebar-item active" onclick="setActive(this,'admin-overview')">
          <svg viewBox="0 0 24 24">
            <rect x="3" y="3" width="7" height="7" />
            <rect x="14" y="3" width="7" height="7" />
            <rect x="14" y="14" width="7" height="7" />
            <rect x="3" y="14" width="7" height="7" />
          </svg>
          Overview
        </div>
        <div class="sidebar-item" onclick="setActive(this,'admin-users')">
          <svg viewBox="0 0 24 24">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
          </svg>
          Users
        </div>
        <div class="sidebar-item" onclick="setActive(this,'admin-tutors')">
          <svg viewBox="0 0 24 24">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
            <circle cx="12" cy="7" r="4" />
          </svg>
          Tutors
        </div>
        <div class="sidebar-item" onclick="setActive(this,'admin-sessions')">
          <svg viewBox="0 0 24 24">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <line x1="16" y1="2" x2="16" y2="6" />
            <line x1="8" y1="2" x2="8" y2="6" />
            <line x1="3" y1="10" x2="21" y2="10" />
          </svg>
          Sessions
        </div>
        <div class="sidebar-section">Finance</div>
        <div class="sidebar-item" onclick="setActive(this,'admin-payments')">
          <svg viewBox="0 0 24 24">
            <rect x="1" y="4" width="22" height="16" rx="2" />
            <line x1="1" y1="10" x2="23" y2="10" />
          </svg>
          Payments
        </div>
        <div class="sidebar-item" onclick="setActive(this,'admin-reports')">
          <svg viewBox="0 0 24 24">
            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
          </svg>
          Reports
        </div>
        <div class="sidebar-section">System</div>
        <div class="sidebar-item" onclick="setActive(this,'admin-disputes')">
          <svg viewBox="0 0 24 24">
            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
            <line x1="12" y1="9" x2="12" y2="13" />
            <line x1="12" y1="17" x2="12.01" y2="17" />
          </svg>
          Disputes
        </div>
        <div class="sidebar-bottom">
          <div class="user-pill">
            <div class="avatar" style="background:<?= h($uColor) ?>;font-size:0.75rem;"><?= h($uInitials) ?></div>
            <div class="user-pill-info">
              <div class="name"><?= h($uName ?: 'Admin') ?></div>
              <div class="role-tag">System Administrator</div>
            </div>
          </div>
          <button class="signout-btn" onclick="doLogout()">Sign Out</button>
        </div>
      </aside>

      <div class="dash-main">
        <div class="dash-topbar">
          <div class="topbar-title" id="admin-page-title">Overview</div>
          <div class="topbar-right">
            <button class="notif-btn"><svg viewBox="0 0 24 24">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
              </svg>
              <div class="notif-dot"></div>
            </button>
            <div class="avatar" style="background:<?= h($uColor) ?>"><?= h($uInitials) ?></div>
          </div>
        </div>
        <div class="dash-content">

          <!-- OVERVIEW -->
          <div class="tab-content active" id="admin-overview">
            <div class="kpi-row">
              <div class="kpi-card">
                <div class="kpi-label">Total Students</div>
                <div class="kpi-value" id="admin-stat-students">—</div>
                <div class="kpi-change up">Registered</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:82%"></div>
                </div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Active Tutors</div>
                <div class="kpi-value" id="admin-stat-tutors">—</div>
                <div class="kpi-change up">Verified</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:70%;background:#3b82f6"></div>
                </div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Sessions This Month</div>
                <div class="kpi-value" id="admin-stat-sessions">—</div>
                <div class="kpi-change up">All statuses</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:88%;background:#16a34a"></div>
                </div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Revenue (KSh)</div>
                <div class="kpi-value" id="admin-stat-revenue">—</div>
                <div class="kpi-change up">This month</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:75%;background:#b45309"></div>
                </div>
              </div>
              <div class="kpi-card">
                <div class="kpi-label">Open Disputes</div>
                <div class="kpi-value" id="admin-stat-disputes">—</div>
                <div class="kpi-change down">Unresolved</div>
                <div class="kpi-bar">
                  <div class="kpi-bar-fill" style="width:20%;background:#dc2626"></div>
                </div>
              </div>
            </div>
            <div class="dash-grid-2">
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Platform Activity (Sessions/Month)</div>
                </div>
                <div class="panel-body">
                  <div class="chart-area" id="admin-chart"></div>
                </div>
              </div>
              <div class="panel">
                <div class="panel-header">
                  <div class="panel-title">Pending Tutor Approvals</div><button class="panel-action" onclick="setActive(document.querySelector('#admin-dash .sidebar-item:nth-child(6)'),'admin-tutors')">View All</button>
                </div>
                <div class="panel-body" style="padding:0.8rem 1.2rem;">
                  <div style="display:flex;flex-direction:column;gap:0.7rem;" id="admin-pending-tutors">
                    <p style="color:var(--muted);font-size:0.85rem;">Loading...</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- USERS -->
          <div class="tab-content" id="admin-users">
            <div class="panel">
              <div class="panel-header">
                <div class="panel-title">All Users</div>
                <div style="display:flex;gap:0.5rem;align-items:center;">
                  <input type="text" id="admin-user-search" placeholder="Search..." style="padding:0.4rem 0.8rem;border:1px solid var(--line);border-radius:6px;font-family:'Outfit',sans-serif;font-size:0.82rem;outline:none;" />
                  <button class="btn btn-primary" style="padding:0.4rem 1rem;font-size:0.8rem;" onclick="showToast('Export feature coming soon')">Export</button>
                </div>
              </div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Name</th>
                    <th>Role</th>
                    <th>Email</th>
                    <th>Joined</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="admin-users-tbody">
                  <tr>
                    <td colspan="6" style="text-align:center;color:var(--muted);padding:1.5rem;">Loading...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- TUTORS -->
          <div class="tab-content" id="admin-tutors">
            <div class="panel">
              <div class="panel-header">
                <div class="panel-title">Active Tutor Management</div>
              </div>
              <table class="data-table" style="margin-top:1rem;">
                <thead>
                  <tr>
                    <th>Tutor</th>
                    <th>Course</th>
                    <th>Level</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="admin-users-tbody-tutors">
                  <tr>
                    <td colspan="6" style="text-align:center;color:var(--muted);padding:1.5rem;">Loading...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- SESSIONS ADMIN -->
          <div class="tab-content" id="admin-sessions">
            <div class="panel">
              <div class="panel-header">
                <div class="panel-title">Recent Sessions (Last 50)</div>
              </div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Student</th>
                    <th>Tutor</th>
                    <th>Subject</th>
                    <th>Date</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th>Amount</th>
                  </tr>
                </thead>
                <tbody id="admin-sessions-tbody">
                  <tr>
                    <td colspan="7" style="text-align:center;color:var(--muted);padding:1.5rem;">Loading...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- PAYMENTS ADMIN -->
          <div class="tab-content" id="admin-payments">
            <div class="panel">
              <div class="panel-header">
                <div class="panel-title">Transaction Log</div><button class="panel-action" onclick="showToast('Export feature coming soon')">Export CSV</button>
              </div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Student</th>
                    <th>Tutor</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody id="admin-payments-tbody">
                  <tr>
                    <td colspan="6" style="text-align:center;color:var(--muted);padding:1.5rem;">Loading...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- REPORTS -->
          <div class="tab-content" id="admin-reports">
            <div class="dash-grid-3">
              <div class="panel" style="cursor:pointer;" onclick="showToast('Generating session report...')">
                <div class="panel-body" style="text-align:center;padding:2rem;">
                  <div style="width:48px;height:48px;background:var(--teal-light);border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;"><svg viewBox="0 0 24 24" style="width:22px;height:22px;stroke:var(--teal);fill:none;stroke-width:2;">
                      <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
                    </svg></div>
                  <div style="font-weight:700;font-size:0.95rem;margin-bottom:0.3rem;">Session Report</div>
                  <div style="font-size:0.78rem;color:var(--muted);">All sessions, attendance and outcomes</div>
                </div>
              </div>
              <div class="panel" style="cursor:pointer;" onclick="showToast('Generating payment report...')">
                <div class="panel-body" style="text-align:center;padding:2rem;">
                  <div style="width:48px;height:48px;background:#fef9c3;border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;"><svg viewBox="0 0 24 24" style="width:22px;height:22px;stroke:var(--amber);fill:none;stroke-width:2;">
                      <rect x="1" y="4" width="22" height="16" rx="2" />
                      <line x1="1" y1="10" x2="23" y2="10" />
                    </svg></div>
                  <div style="font-weight:700;font-size:0.95rem;margin-bottom:0.3rem;">Payment Report</div>
                  <div style="font-size:0.78rem;color:var(--muted);">Revenue, payouts and M-Pesa records</div>
                </div>
              </div>
              <div class="panel" style="cursor:pointer;" onclick="showToast('Generating user report...')">
                <div class="panel-body" style="text-align:center;padding:2rem;">
                  <div style="width:48px;height:48px;background:#ede9fe;border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;"><svg viewBox="0 0 24 24" style="width:22px;height:22px;stroke:#7c3aed;fill:none;stroke-width:2;">
                      <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                      <circle cx="9" cy="7" r="4" />
                    </svg></div>
                  <div style="font-weight:700;font-size:0.95rem;margin-bottom:0.3rem;">User Report</div>
                  <div style="font-size:0.78rem;color:var(--muted);">Students, tutors and registration data</div>
                </div>
              </div>
            </div>
          </div>

          <!-- DISPUTES -->
          <div class="tab-content" id="admin-disputes">
            <div class="panel">
              <div class="panel-header">
                <div class="panel-title">Open Disputes</div>
              </div>
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Ref</th>
                    <th>Raised By</th>
                    <th>Against</th>
                    <th>Issue</th>
                    <th>Opened</th>
                    <th>Priority</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="admin-disputes-tbody">
                  <tr>
                    <td colspan="7" style="text-align:center;color:var(--muted);padding:1.5rem;">Loading...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- ══════════════════ AUTH MODAL ══════════════════ -->
  <div class="overlay" id="auth-modal">
    <div class="modal-box" style="max-width:500px;">
      <div style="display:flex;align-items:center;gap:0.8rem;margin-bottom:1.2rem;">
        <div style="font-family:'Cormorant Garamond',serif;font-size:1.1rem;font-weight:700;">MT. <span style="color:var(--teal);">Kenya University</span></div>
      </div>
      <div class="auth-tabs">
        <button class="auth-tab active" data-tab="login" onclick="switchAuthTab('login')">Sign In</button>
        <button class="auth-tab" data-tab="register" onclick="switchAuthTab('register')">Create Account</button>
      </div>

      <!-- LOGIN FORM -->
      <div class="auth-form active" id="auth-login">
        <form onsubmit="doLogin(event)">
          <div class="form-group"><label>Email Address</label><input type="email" id="login-email" placeholder="yourname@mku.ac.ke" required /></div>
          <div class="form-group"><label>Password</label><input type="password" id="login-pass" placeholder="Enter your password" required /></div>
          <button type="submit" class="btn btn-primary" style="width:100%;padding:0.75rem;font-size:0.9rem;">Sign In</button>
        </form>
      </div>/

      <!-- REGISTER FORM -->
      <div class="auth-form" id="auth-register">
        <form onsubmit="doRegister(event)" id="reg-form">
          <input type="hidden" name="role" id="reg-role" value="student" />
          <div style="margin-bottom:1rem;">
            <label style="font-size:0.78rem;font-weight:700;color:var(--slate);letter-spacing:0.04em;display:block;margin-bottom:0.5rem;">I am a:</label>
            <div class="role-selector">
              <button type="button" class="role-btn active" onclick="selectRole(this,'student')">Student</button>
              <button type="button" class="role-btn" onclick="selectRole(this,'tutor')">Tutor</button>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group"><label>Full Name</label><input type="text" name="full_name" placeholder="e.g. Grace Wairimu" required /></div>
            <div class="form-group"><label>Phone (M-Pesa)</label><input type="tel" name="phone" placeholder="0712 345 678" /></div>
          </div>
          <div class="form-group"><label>Email Address</label><input type="email" name="email" placeholder="yourname@mylife.mku.ac.ke" required /></div>
          <div class="extra-fields visible" id="extra-student">
            <div class="form-row">
              <div class="form-group"><label>Registration Number</label><input type="text" name="reg_number" placeholder="e.g. BIT/2024/00001" /></div>
              <div class="form-group"><label>Level of Study</label><select name="level">
                  <option>Diploma</option>
                  <option selected>Degree</option>
                  <option>Masters</option>
                  <option>PhD</option>
                </select></div>
            </div>
          </div>
          <div class="extra-fields" id="extra-tutor">
            <div class="form-row">
              <div class="form-group"><label>Subject</label><input type="text" name="subject" placeholder="e.g. Computer Science" /></div>
              <div class="form-group"><label>Rate (KSh/hr)</label><input type="number" name="rate" placeholder="500" min="200" /></div>
            </div>
            <div class="form-group"><label>Level</label><select name="level">
                <option selected>Degree</option>
                <option>Masters</option>
                <option>PhD</option>
                <option>Diploma</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group"><label>Password</label><input type="password" name="password" placeholder="Min 6 characters" required /></div>
            <div class="form-group"><label>Confirm Password</label><input type="password" name="password_confirm" placeholder="Repeat password" required /></div>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;padding:0.75rem;font-size:0.9rem;">Create Account</button>
        </form>
      </div>

      <div class="modal-footer" style="margin-top:0.8rem;padding-top:0.8rem;border-top:1px solid var(--line);">
        <button class="btn btn-ghost" onclick="closeModal('auth-modal')" style="color:var(--muted);width:100%;justify-content:center;">Cancel</button>
      </div>
    </div>
  </div>

  <!-- ══════════════════ BOOK SESSION MODAL ══════════════════ -->
  <div class="overlay" id="book-modal">
    <div class="modal-box">
      <h3>Book a Session</h3>
      <p>Fill in details to confirm and pay via M-Pesa.</p>
      <form onsubmit="submitBooking(event)">
        <input type="hidden" id="book-tutor-id" name="tutor_id" />
        <div class="form-row">
          <div class="form-group"><label>Select Tutor</label>
            <select id="book-tutor-select" name="tutor_id">
              <option value="">Loading tutors...</option>
            </select>
          </div>
          <div class="form-group"><label>Session Mode</label>
            <select name="mode">
              <option>Online</option>
              <option>In-Person</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Date &amp; Time</label><input type="datetime-local" name="session_date" required /></div>
          <div class="form-group"><label>Duration (minutes)</label>
            <select name="duration">
              <option value="45">45 minutes</option>
              <option value="60" selected>1 hour</option>
              <option value="90">1.5 hours</option>
              <option value="120">2 hours</option>
            </select>
          </div>
        </div>
        <div class="form-group"><label>Notes</label><textarea name="notes" rows="2" placeholder="Topics to cover, any special requests..."></textarea></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" onclick="closeModal('book-modal')" style="color:var(--muted);">Cancel</button>
          <button type="submit" class="btn btn-primary">Confirm &amp; Pay</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ══════════════════ AVAILABILITY MODAL ══════════════════ -->
  <div class="overlay" id="avail-modal">
    <div class="modal-box">
      <h3>Set Availability</h3>
      <p>Define the days and hours when you are available to take sessions.</p>
      <form onsubmit="saveAvailability(event)">
        <div class="form-group"><label>Available Days</label>
          <select name="days">
            <option value="Mon,Tue,Wed,Thu,Fri">Monday – Friday</option>
            <option value="Mon,Wed,Fri">Monday, Wednesday, Friday</option>
            <option value="Sat,Sun">Weekends Only</option>
            <option value="Mon,Tue,Wed,Thu,Fri,Sat,Sun">Every Day</option>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group"><label>From</label><input type="time" name="time_from" value="08:00" /></div>
          <div class="form-group"><label>To</label><input type="time" name="time_to" value="18:00" /></div>
        </div>
        <div class="form-group"><label>Session Mode</label>
          <select name="mode">
            <option>Online</option>
            <option>In-Person</option>
            <option selected>Both</option>
          </select>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-ghost" onclick="closeModal('avail-modal')" style="color:var(--muted);">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Availability</button>
        </div>
      </form>
    </div>
  </div>

  <div class="toast-container" id="toastContainer"></div>

  <script src="/assets/js/main.js"></script>
  <script>
    // Fix demo login passwords (the seed uses a Laravel-style hash that won't verify with PHP)
    // Override doLogin to use demo shortcut check on top of normal flow
    const _origDoLogin = doLogin;
  </script>
</body>

</html>