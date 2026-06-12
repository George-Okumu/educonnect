<?php
/**
 * Start output buffering immediately so any PHP notice/warning
 * printed before headers does not corrupt the JSON response.
 * We discard the buffer and send clean JSON ourselves.
 */
ob_start();

require_once __DIR__ . '/../includes/config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // ── AUTH ──────────────────────────────────────────────────
    case 'login':
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (!$email || !$password) {
            jsonResponse(['error' => 'Email and password required'], 400);
        }
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password'])) {
            jsonResponse(['error' => 'Invalid email or password'], 401);
        }
        if ($user['status'] === 'suspended') {
            jsonResponse(['error' => 'Your account has been suspended. Contact admin.'], 403);
        }
        if ($user['role'] === 'tutor') {
            $t = db()->prepare('SELECT verified FROM tutors WHERE user_id = ?');
            $t->execute([$user['id']]);
            $tutor = $t->fetch();
            if ($tutor && !$tutor['verified']) {
                jsonResponse(['error' => 'Your tutor account is awaiting admin approval.'], 403);
            }
        }
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['user']    = $user;
        jsonResponse(['success' => true, 'role' => $user['role']]);

    case 'logout':
        session_destroy();
        jsonResponse(['success' => true]);

    case 'register':
        $name     = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? 'student';
        $regNo    = trim($_POST['reg_number'] ?? '');
        $subject  = trim($_POST['subject'] ?? '');
        $level    = $_POST['level'] ?? 'Degree';

        if (!$name || !$email || !$password) {
            jsonResponse(['error' => 'Name, email and password required'], 400);
        }
        if (strlen($password) < 6) {
            jsonResponse(['error' => 'Password must be at least 6 characters'], 400);
        }

        $colors = ['#0f766e','#1e3a5f','#7c3aed','#b45309','#059669','#dc2626','#0284c7'];
        $color  = $colors[array_rand($colors)];

        try {
            db()->beginTransaction();
            $stmt   = db()->prepare('INSERT INTO users (full_name, email, phone, password, role, avatar_color, status) VALUES (?,?,?,?,?,?,?)');
            $status = ($role === 'tutor') ? 'pending' : 'active';
            $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role, $color, $status]);
            $userId = (int)db()->lastInsertId();

            if ($role === 'student') {
                $faculty = trim($_POST['faculty'] ?? '');
                $stmt2   = db()->prepare('INSERT INTO students (user_id, reg_number, level_of_study, faculty) VALUES (?,?,?,?)');
                $stmt2->execute([$userId, $regNo, $level, $faculty]);
            } elseif ($role === 'tutor') {
                $rate  = (float)($_POST['rate'] ?? 500);
                $bio   = trim($_POST['bio'] ?? '');
                $stmt2 = db()->prepare('INSERT INTO tutors (user_id, subject, level, rate_per_hour, bio, verified) VALUES (?,?,?,?,?,0)');
                $stmt2->execute([$userId, $subject, $level, $rate, $bio]);

                // Save extended application data
                $idNumber      = trim($_POST['id_number']     ?? '');
                $qualification = trim($_POST['qualification'] ?? '');
                $institution   = trim($_POST['institution']   ?? '');
                $yearsExp      = (int)($_POST['years_exp']    ?? 0);
                $motivation    = trim($_POST['motivation']    ?? '');
                $stmt3 = db()->prepare('INSERT INTO tutor_applications (user_id, id_number, qualification, institution, years_exp, motivation) VALUES (?,?,?,?,?,?)');
                $stmt3->execute([$userId, $idNumber, $qualification, $institution, $yearsExp, $motivation]);
            }

            db()->commit();
            $msg = ($role === 'tutor')
                ? 'Application submitted! Your account is pending admin review.'
                : 'Registration successful! You can now log in.';
            jsonResponse(['success' => true, 'message' => $msg]);
        } catch (PDOException $e) {
            db()->rollBack();
            if ($e->getCode() === '23000') {
                jsonResponse(['error' => 'Email or registration number already exists.'], 409);
            }
            jsonResponse(['error' => 'Registration failed. Please try again.'], 500);
        }

    // ── TUTORS ───────────────────────────────────────────────
    case 'get_tutors':
        $q      = '%' . trim($_GET['q'] ?? '') . '%';
        $level  = $_GET['level'] ?? '';
        $sql    = 'SELECT u.id, u.full_name, u.avatar_color, u.status, t.id AS tutor_id,
                          t.subject, t.level, t.rate_per_hour, t.rating, t.total_sessions, t.verified
                   FROM tutors t JOIN users u ON t.user_id = u.id
                   WHERE t.verified = 1 AND u.status = "active"
                     AND (u.full_name LIKE ? OR t.subject LIKE ?)';
        $params = [$q, $q];
        if ($level) {
            $sql    .= ' AND t.level = ?';
            $params[] = $level;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        jsonResponse($stmt->fetchAll());

    // ── SESSIONS ─────────────────────────────────────────────
    case 'get_student_sessions':
        requireLogin();
        $stmt = db()->prepare('
            SELECT s.*, u.full_name AS tutor_name, u.avatar_color, t.subject AS tutor_subject
            FROM sessions s
            JOIN tutors t ON s.tutor_id = t.id
            JOIN users u ON t.user_id = u.id
            WHERE s.student_id = (SELECT id FROM students WHERE user_id = ?)
            ORDER BY s.session_date DESC
        ');
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse($stmt->fetchAll());

    case 'book_session':
        requireLogin();
        if (currentRole() !== 'student') jsonResponse(['error' => 'Forbidden'], 403);
        $tutorId  = (int)($_POST['tutor_id']      ?? 0);
        $date     = $_POST['session_date']         ?? '';
        $mode     = $_POST['mode']                 ?? 'Online';
        $notes    = trim($_POST['notes']           ?? '');
        $duration = (int)($_POST['duration']       ?? 60);

        if (!$tutorId || !$date) jsonResponse(['error' => 'Tutor and date required'], 400);

        $st = db()->prepare('SELECT id FROM students WHERE user_id = ?');
        $st->execute([$_SESSION['user_id']]);
        $student = $st->fetch();

        $tu = db()->prepare('SELECT rate_per_hour, subject FROM tutors WHERE id = ?');
        $tu->execute([$tutorId]);
        $tutor = $tu->fetch();

        if (!$student || !$tutor) jsonResponse(['error' => 'Invalid data'], 400);

        $amount = ($tutor['rate_per_hour'] / 60) * $duration;

        db()->beginTransaction();
        $stmt = db()->prepare('INSERT INTO sessions (student_id, tutor_id, subject, session_date, duration_mins, mode, status, notes, amount) VALUES (?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$student['id'], $tutorId, $tutor['subject'], $date, $duration, $mode, 'Pending', $notes, $amount]);
        $sessId = (int)db()->lastInsertId();

        $pay = db()->prepare('INSERT INTO payments (session_id, student_id, tutor_id, amount, method, status) VALUES (?,?,?,?,?,?)');
        $pay->execute([$sessId, $student['id'], $tutorId, $amount, 'M-Pesa', 'Pending']);
        db()->commit();

        jsonResponse(['success' => true, 'message' => 'Session booked! Pay via M-Pesa to confirm.', 'session_id' => $sessId]);

    case 'update_session_status':
        requireLogin();
        $id      = (int)($_POST['id']     ?? 0);
        $status  = $_POST['status']       ?? '';
        $allowed = ['Confirmed','Cancelled','Completed','Ongoing'];
        if (!in_array($status, $allowed)) jsonResponse(['error' => 'Invalid status'], 400);

        if (currentRole() === 'tutor') {
            $stmt = db()->prepare('UPDATE sessions s JOIN tutors t ON s.tutor_id = t.id SET s.status = ? WHERE s.id = ? AND t.user_id = ?');
            $stmt->execute([$status, $id, $_SESSION['user_id']]);
        } elseif (currentRole() === 'admin') {
            $stmt = db()->prepare('UPDATE sessions SET status = ? WHERE id = ?');
            $stmt->execute([$status, $id]);
        } else {
            jsonResponse(['error' => 'Forbidden'], 403);
        }
        jsonResponse(['success' => true]);

    // ── PAYMENTS ─────────────────────────────────────────────
    case 'get_student_payments':
        requireLogin();
        $stmt = db()->prepare('
            SELECT p.*, u.full_name AS tutor_name, s.subject, s.session_date
            FROM payments p
            JOIN sessions s ON p.session_id = s.id
            JOIN tutors t ON p.tutor_id = t.id
            JOIN users u ON t.user_id = u.id
            WHERE p.student_id = (SELECT id FROM students WHERE user_id = ?)
            ORDER BY p.created_at DESC
        ');
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse($stmt->fetchAll());

    case 'get_tutor_earnings':
        requireLogin();
        if (currentRole() !== 'tutor') jsonResponse(['error' => 'Forbidden'], 403);
        $stmt = db()->prepare('
            SELECT p.*, u.full_name AS student_name, s.subject, s.session_date,
                   (SELECT COUNT(*) FROM sessions s2 WHERE s2.tutor_id = p.tutor_id AND s2.student_id = p.student_id) AS total_sessions
            FROM payments p
            JOIN sessions s ON p.session_id = s.id
            JOIN students st ON p.student_id = st.id
            JOIN users u ON st.user_id = u.id
            WHERE p.tutor_id = (SELECT id FROM tutors WHERE user_id = ?)
            ORDER BY p.created_at DESC
        ');
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse($stmt->fetchAll());

    // ── MESSAGES ─────────────────────────────────────────────
    case 'get_messages':
        requireLogin();
        $stmt = db()->prepare('
            SELECT m.*, u.full_name AS sender_name, u.avatar_color AS sender_color
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.receiver_id = ?
            ORDER BY m.sent_at DESC
        ');
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse($stmt->fetchAll());

    case 'send_message':
        requireLogin();
        $to   = (int)($_POST['receiver_id'] ?? 0);
        $body = trim($_POST['body']         ?? '');
        if (!$to || !$body) jsonResponse(['error' => 'Receiver and message required'], 400);
        $stmt = db()->prepare('INSERT INTO messages (sender_id, receiver_id, body) VALUES (?,?,?)');
        $stmt->execute([$_SESSION['user_id'], $to, $body]);
        jsonResponse(['success' => true]);

    case 'mark_read':
        requireLogin();
        $stmt = db()->prepare('UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND id = ?');
        $stmt->execute([$_SESSION['user_id'], (int)($_POST['id'] ?? 0)]);
        jsonResponse(['success' => true]);

    // ── ADMIN ────────────────────────────────────────────────
    case 'admin_approve_tutor':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $userId = (int)($_POST['user_id'] ?? 0);
        db()->prepare('UPDATE tutors SET verified = 1 WHERE user_id = ?')->execute([$userId]);
        db()->prepare('UPDATE users SET status = "active" WHERE id = ?')->execute([$userId]);
        jsonResponse(['success' => true, 'message' => 'Tutor approved successfully.']);

    case 'admin_reject_tutor':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $userId = (int)($_POST['user_id'] ?? 0);
        db()->prepare('UPDATE users SET status = "suspended" WHERE id = ?')->execute([$userId]);
        jsonResponse(['success' => true, 'message' => 'Tutor rejected.']);

    case 'admin_suspend_user':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $id = (int)($_POST['user_id'] ?? 0);
        db()->prepare('UPDATE users SET status = "suspended" WHERE id = ?')->execute([$id]);
        jsonResponse(['success' => true]);

    case 'resolve_dispute':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $id = (int)($_POST['id'] ?? 0);
        db()->prepare('UPDATE disputes SET status = "Resolved" WHERE id = ?')->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Dispute resolved.']);

    case 'admin_stats':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $stats = [];
        $stats['total_students'] = db()->query('SELECT COUNT(*) FROM students')->fetchColumn();
        $stats['active_tutors']  = db()->query('SELECT COUNT(*) FROM tutors WHERE verified=1')->fetchColumn();
        $stats['total_sessions'] = db()->query('SELECT COUNT(*) FROM sessions')->fetchColumn();
        $stats['month_sessions'] = db()->query("SELECT COUNT(*) FROM sessions WHERE MONTH(session_date)=MONTH(NOW()) AND YEAR(session_date)=YEAR(NOW())")->fetchColumn();
        $stats['total_revenue']  = db()->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Cleared'")->fetchColumn();
        $stats['month_revenue']  = db()->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Cleared' AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
        $stats['open_disputes']  = db()->query("SELECT COUNT(*) FROM disputes WHERE status='Open'")->fetchColumn();
        $stats['pending_tutors'] = db()->query("SELECT COUNT(*) FROM tutors WHERE verified=0")->fetchColumn();
        jsonResponse($stats);

    case 'admin_get_users':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $q    = '%' . trim($_GET['q'] ?? '') . '%';
        $stmt = db()->prepare('SELECT id, full_name, email, role, status, created_at, avatar_color FROM users WHERE full_name LIKE ? OR email LIKE ? ORDER BY created_at DESC');
        $stmt->execute([$q, $q]);
        jsonResponse($stmt->fetchAll());

    case 'admin_get_sessions':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $stmt = db()->query('
            SELECT s.id, s.subject, s.session_date, s.duration_mins, s.mode, s.status, s.amount,
                   su.full_name AS student_name, tu.full_name AS tutor_name
            FROM sessions s
            JOIN students st ON s.student_id = st.id
            JOIN users su ON st.user_id = su.id
            JOIN tutors t ON s.tutor_id = t.id
            JOIN users tu ON t.user_id = tu.id
            ORDER BY s.session_date DESC LIMIT 50
        ');
        jsonResponse($stmt->fetchAll());

    case 'admin_get_active_tutors':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $stmt = db()->query('
            SELECT s.full_name, st.subject, st.level, s.email, s.status
            FROM users s
            JOIN tutors st ON st.user_id = s.id
            ORDER BY s.created_at DESC LIMIT 50
        ');
        jsonResponse($stmt->fetchAll());

    case 'admin_get_payments':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $stmt = db()->query('
            SELECT p.*, su.full_name AS student_name, tu.full_name AS tutor_name, s.subject
            FROM payments p
            JOIN sessions s ON p.session_id = s.id
            JOIN students st ON p.student_id = st.id
            JOIN users su ON st.user_id = su.id
            JOIN tutors t ON p.tutor_id = t.id
            JOIN users tu ON t.user_id = tu.id
            ORDER BY p.created_at DESC LIMIT 50
        ');
        jsonResponse($stmt->fetchAll());

    case 'admin_get_disputes':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $stmt = db()->query('
            SELECT d.*, ru.full_name AS raised_name, au.full_name AS against_name
            FROM disputes d
            JOIN users ru ON d.raised_by = ru.id
            JOIN users au ON d.against = au.id
            ORDER BY d.created_at DESC
        ');
        jsonResponse($stmt->fetchAll());

    case 'admin_get_pending_tutors':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $stmt = db()->query('
            SELECT u.id AS user_id, u.full_name, u.email, u.avatar_color, u.status,
                   t.subject, t.level, t.rate_per_hour
            FROM tutors t JOIN users u ON t.user_id = u.id
            WHERE t.verified = 0
        ');
        jsonResponse($stmt->fetchAll());

    // ── TUTOR DASHBOARD ──────────────────────────────────────
    case 'get_tutor_students':
        requireLogin();
        if (currentRole() !== 'tutor') jsonResponse(['error' => 'Forbidden'], 403);
        $stmt = db()->prepare('
            SELECT u.full_name, u.avatar_color, st.reg_number,
                   COUNT(s.id) AS session_count,
                   MAX(s.session_date) AS last_session,
                   AVG(CASE WHEN f.rating IS NOT NULL THEN f.rating END) AS progress
            FROM sessions s
            JOIN students st ON s.student_id = st.id
            JOIN users u ON st.user_id = u.id
            LEFT JOIN feedback f ON f.session_id = s.id AND f.from_user = u.id
            WHERE s.tutor_id = (SELECT id FROM tutors WHERE user_id = ?)
            GROUP BY st.id
        ');
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse($stmt->fetchAll());

    case 'get_tutor_schedule':
        requireLogin();
        if (currentRole() !== 'tutor') jsonResponse(['error' => 'Forbidden'], 403);
        $stmt = db()->prepare('
            SELECT s.*,
                   u.full_name    AS student_name,
                   u.phone        AS student_phone,
                   u.avatar_color AS student_color,
                   st.reg_number,
                   p.status       AS payment_status,
                   p.mpesa_ref,
                   p.amount       AS payment_amount,
                   p.paid_at
            FROM sessions s
            JOIN students st ON s.student_id = st.id
            JOIN users u     ON st.user_id = u.id
            LEFT JOIN payments p ON p.session_id = s.id
            WHERE s.tutor_id = (SELECT id FROM tutors WHERE user_id = ?)
              AND s.status IN ("Pending","Confirmed","Ongoing")
            ORDER BY s.session_date ASC LIMIT 30
        ');
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse($stmt->fetchAll());

    case 'update_profile':
        requireLogin();
        $name  = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone']     ?? '');
        if (!$name) jsonResponse(['error' => 'Name required'], 400);
        db()->prepare('UPDATE users SET full_name=?, phone=? WHERE id=?')
            ->execute([$name, $phone, $_SESSION['user_id']]);
        if (currentRole() === 'tutor') {
            $bio  = trim($_POST['bio']  ?? '');
            $rate = (float)($_POST['rate'] ?? 500);
            db()->prepare('UPDATE tutors SET bio=?, rate_per_hour=? WHERE user_id=?')
                ->execute([$bio, $rate, $_SESSION['user_id']]);
        }
        $_SESSION['user']['full_name'] = $name;
        jsonResponse(['success' => true, 'message' => 'Profile updated successfully.']);

    case 'change_password':
        requireLogin();
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        if (strlen($new) < 6) jsonResponse(['error' => 'New password must be at least 6 characters'], 400);
        $stmt = db()->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!password_verify($current, $user['password'])) {
            jsonResponse(['error' => 'Current password is incorrect'], 401);
        }
        db()->prepare('UPDATE users SET password=? WHERE id=?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        jsonResponse(['success' => true, 'message' => 'Password changed successfully.']);

    case 'set_availability':
        requireLogin();
        if (currentRole() !== 'tutor') jsonResponse(['error' => 'Forbidden'], 403);
        $days = $_POST['days']      ?? 'Mon,Tue,Wed,Thu,Fri';
        $from = $_POST['time_from'] ?? '08:00';
        $to   = $_POST['time_to']   ?? '18:00';
        $mode = $_POST['mode']      ?? 'Both';
        $tid  = db()->prepare('SELECT id FROM tutors WHERE user_id = ?');
        $tid->execute([$_SESSION['user_id']]);
        $tutorId = $tid->fetchColumn();
        db()->prepare('DELETE FROM availability WHERE tutor_id = ?')->execute([$tutorId]);
        db()->prepare('INSERT INTO availability (tutor_id, day_of_week, time_from, time_to, mode) VALUES (?,?,?,?,?)')
            ->execute([$tutorId, $days, $from . ':00', $to . ':00', $mode]);
        jsonResponse(['success' => true, 'message' => 'Availability updated.']);

    case 'student_stats':
        requireLogin();
        if (currentRole() !== 'student') jsonResponse(['error' => 'Forbidden'], 403);
        $sid = db()->prepare('SELECT id FROM students WHERE user_id = ?');
        $sid->execute([$_SESSION['user_id']]);
        $studentId = (int)$sid->fetchColumn();
        $stats = [];
        $stats['completed']   = db()->query("SELECT COUNT(*) FROM sessions WHERE student_id=$studentId AND status='Completed'")->fetchColumn();
        $stats['upcoming']    = db()->query("SELECT COUNT(*) FROM sessions WHERE student_id=$studentId AND status IN ('Confirmed','Pending') AND session_date > NOW()")->fetchColumn();
        $stats['total_spent'] = db()->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE student_id=$studentId AND status='Cleared'")->fetchColumn();
        jsonResponse($stats);

    case 'tutor_stats':
        requireLogin();
        if (currentRole() !== 'tutor') jsonResponse(['error' => 'Forbidden'], 403);
        $tid = db()->prepare('SELECT id FROM tutors WHERE user_id = ?');
        $tid->execute([$_SESSION['user_id']]);
        $tutorId = (int)$tid->fetchColumn();
        $stats   = [];
        $stats['active_students'] = db()->query("SELECT COUNT(DISTINCT student_id) FROM sessions WHERE tutor_id=$tutorId AND status IN ('Confirmed','Ongoing')")->fetchColumn();
        $stats['month_sessions']  = db()->query("SELECT COUNT(*) FROM sessions WHERE tutor_id=$tutorId AND MONTH(session_date)=MONTH(NOW()) AND YEAR(session_date)=YEAR(NOW())")->fetchColumn();
        $stats['month_earnings']  = db()->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE tutor_id=$tutorId AND status='Cleared' AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
        $stats['pending_payout']  = db()->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE tutor_id=$tutorId AND status='Pending'")->fetchColumn();
        $stats['total_earnings']  = db()->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE tutor_id=$tutorId AND status='Cleared'")->fetchColumn();
        $row = db()->query("SELECT rating, total_sessions FROM tutors WHERE id=$tutorId")->fetch();
        $stats['rating']          = $row['rating'];
        $stats['total_sessions']  = $row['total_sessions'];
        jsonResponse($stats);

    // ── DARAJA STK PUSH ──────────────────────────────────────
    case 'mpesa_stk_push':
        requireLogin();
        if (currentRole() !== 'student') jsonResponse(['error' => 'Forbidden'], 403);
        require_once __DIR__ . '/mpesa.php';
        $sessionId = (int)($_POST['session_id'] ?? 0);
        $phone     = trim($_POST['phone']        ?? '');
        if (!$sessionId || !$phone) jsonResponse(['error' => 'session_id and phone are required'], 400);

        $stmt = db()->prepare("
            SELECT p.id, p.amount, p.status, s.student_id
            FROM payments p
            JOIN sessions s ON p.session_id = s.id
            WHERE p.session_id = ? AND p.status = 'Pending'
            LIMIT 1
        ");
        $stmt->execute([$sessionId]);
        $payment = $stmt->fetch();
        if (!$payment) jsonResponse(['error' => 'No pending payment found'], 404);

        $sid = db()->prepare('SELECT id FROM students WHERE user_id = ?');
        $sid->execute([$_SESSION['user_id']]);
        $studentId = (int)$sid->fetchColumn();
        if ((int)$payment['student_id'] !== $studentId) jsonResponse(['error' => 'Forbidden'], 403);

        $mpesa     = new MpesaService();
        $normPhone = MpesaService::normalisePhone($phone);

        // Validate normalised phone: must be 12 digits starting with 2547 or 2541
        if (!preg_match('/^2547\d{8}$|^2541\d{8}$/', $normPhone)) {
            jsonResponse(['error' => 'Invalid phone number. Use format 07XXXXXXXX or 2547XXXXXXXX.'], 400);
        }

        $stkResponse = $mpesa->stkPush($normPhone, (float)$payment['amount'], $sessionId);

        // stkPush now always returns ['error'] on any failure (cURL, non-JSON, Daraja error)
        if (!empty($stkResponse['error'])) {
            error_log('[STK Push Error] session=' . $sessionId . ' phone=' . $normPhone . ' err=' . $stkResponse['error']);
            jsonResponse(['error' => $stkResponse['error']], 502);
        }

        $checkoutId = $stkResponse['CheckoutRequestID'] ?? null;
        $merchantId = $stkResponse['MerchantRequestID'] ?? null;

        if (!$checkoutId) {
            error_log('[STK Push] Missing CheckoutRequestID: ' . json_encode($stkResponse));
            jsonResponse(['error' => 'Daraja did not return a CheckoutRequestID. Check your shortcode and passkey.'], 502);
        }

        db()->prepare("UPDATE payments SET checkout_request_id=?, merchant_request_id=? WHERE id=?")
            ->execute([$checkoutId, $merchantId, $payment['id']]);

        jsonResponse([
            'success'           => true,
            'message'           => 'M-Pesa STK prompt sent to ' . $normPhone . '. Enter your PIN on your phone.',
            'CheckoutRequestID' => $checkoutId,
            'amount'            => $payment['amount'],
        ]);

    case 'mpesa_query':
        requireLogin();
        $checkoutId = trim($_POST['checkout_request_id'] ?? '');
        if (!$checkoutId) jsonResponse(['error' => 'checkout_request_id required'], 400);
        require_once __DIR__ . '/mpesa.php';
        $mpesa  = new MpesaService();
        $result = $mpesa->stkQuery($checkoutId);
        $stmt   = db()->prepare("SELECT status, mpesa_ref FROM payments WHERE checkout_request_id = ? LIMIT 1");
        $stmt->execute([$checkoutId]);
        $row = $stmt->fetch();
        jsonResponse([
            'daraja'    => $result,
            'db_status' => $row['status']   ?? 'Unknown',
            'mpesa_ref' => $row['mpesa_ref'] ?? null,
        ]);

    case 'simulate_payment':
        requireLogin();
        if (currentRole() !== 'student') jsonResponse(['error' => 'Forbidden'], 403);
        $sessionId = (int)($_POST['session_id'] ?? 0);
        if (!$sessionId) jsonResponse(['error' => 'session_id required'], 400);
        $fakeRef = strtoupper(substr(md5(uniqid()), 0, 10));
        db()->prepare("UPDATE payments SET status='Cleared', mpesa_ref=?, paid_at=NOW() WHERE session_id=? AND status='Pending'")
            ->execute([$fakeRef, $sessionId]);
        db()->prepare("UPDATE sessions SET status='Confirmed' WHERE id=? AND status='Pending'")
            ->execute([$sessionId]);
        jsonResponse(['success' => true, 'message' => 'Payment simulated (sandbox). M-Pesa Ref: ' . $fakeRef, 'mpesa_ref' => $fakeRef]);

    // ── TUTOR APPLICATION ────────────────────────────────────
    case 'submit_tutor_application':
        requireLogin();
        if (currentRole() !== 'tutor') jsonResponse(['error' => 'Forbidden'], 403);
        $idNumber      = trim($_POST['id_number']     ?? '');
        $qualification = trim($_POST['qualification'] ?? '');
        $institution   = trim($_POST['institution']   ?? '');
        $yearsExp      = (int)($_POST['years_exp']    ?? 0);
        $motivation    = trim($_POST['motivation']    ?? '');
        $stmt = db()->prepare('SELECT id FROM tutor_applications WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        if ($stmt->fetchColumn()) {
            db()->prepare("UPDATE tutor_applications SET id_number=?,qualification=?,institution=?,years_exp=?,motivation=?,status='Pending' WHERE user_id=?")
                ->execute([$idNumber, $qualification, $institution, $yearsExp, $motivation, $_SESSION['user_id']]);
        } else {
            db()->prepare("INSERT INTO tutor_applications (user_id,id_number,qualification,institution,years_exp,motivation) VALUES (?,?,?,?,?,?)")
                ->execute([$_SESSION['user_id'], $idNumber, $qualification, $institution, $yearsExp, $motivation]);
        }
        jsonResponse(['success' => true, 'message' => 'Application submitted and awaiting review.']);

    // ── TUTOR MANAGER PORTAL ─────────────────────────────────
    case 'manager_approve_tutor':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $userId = (int)($_POST['user_id']     ?? 0);
        $notes  = trim($_POST['admin_notes']  ?? '');
        db()->beginTransaction();
        db()->prepare("UPDATE tutors SET verified=1 WHERE user_id=?")->execute([$userId]);
        db()->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$userId]);
        db()->prepare("UPDATE tutor_applications SET status='Approved',admin_notes=?,reviewed_by=?,reviewed_at=NOW() WHERE user_id=?")
            ->execute([$notes, $_SESSION['user_id'], $userId]);
        db()->commit();
        jsonResponse(['success' => true, 'message' => 'Tutor approved and activated.']);

    case 'manager_reject_tutor':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $userId = (int)($_POST['user_id']    ?? 0);
        $notes  = trim($_POST['admin_notes'] ?? '');
        db()->beginTransaction();
        db()->prepare("UPDATE users SET status='suspended' WHERE id=?")->execute([$userId]);
        db()->prepare("UPDATE tutor_applications SET status='Rejected',admin_notes=?,reviewed_by=?,reviewed_at=NOW() WHERE user_id=?")
            ->execute([$notes, $_SESSION['user_id'], $userId]);
        db()->commit();
        jsonResponse(['success' => true, 'message' => 'Tutor application rejected.']);

    case 'manager_get_applications':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        $filter = $_GET['status'] ?? 'Pending';
        $params = [];
        $sql = "
            SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.status AS account_status,
                   u.avatar_color, u.created_at,
                   t.subject, t.level, t.rate_per_hour, t.verified,
                   a.id AS app_id, a.id_number, a.qualification, a.institution,
                   a.years_exp, a.motivation, a.status AS app_status,
                   a.admin_notes, a.reviewed_at,
                   r.full_name AS reviewed_by_name
            FROM tutors t
            JOIN users u ON t.user_id = u.id
            LEFT JOIN tutor_applications a ON a.user_id = u.id
            LEFT JOIN users r ON r.id = a.reviewed_by
        ";
        if ($filter === 'Pending') {
            $sql .= " WHERE (a.status='Pending' OR a.id IS NULL) AND t.verified=0";
        } elseif ($filter !== 'all') {
            $sql    .= " WHERE a.status=?";
            $params[] = $filter;
        }
        $sql .= " ORDER BY u.created_at DESC";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        jsonResponse($stmt->fetchAll());

    // ── DARAJA CREDENTIAL TEST (admin only) ─────────────────
    case 'daraja_test':
        requireLogin();
        if (currentRole() !== 'admin') jsonResponse(['error' => 'Forbidden'], 403);
        require_once __DIR__ . '/mpesa.php';
        $mpesa  = new MpesaService();
        $result = $mpesa->getAccessToken();
        if (isset($result['error'])) {
            jsonResponse(['success' => false, 'error' => $result['error']], 502);
        }
        jsonResponse([
            'success' => true,
            'message' => 'Daraja credentials are valid. Token obtained successfully.',
            'env'     => MPESA_ENV,
            'token_preview' => substr($result['token'], 0, 12) . '…',
        ]);

    default:
        jsonResponse(['error' => 'Unknown action'], 404);
}
