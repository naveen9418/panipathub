<?php
require dirname(__DIR__, 2).'/config/admin.php';
$msg = db() ? '' : 'Database not connected.';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && db()) {
    $m = strtolower(trim((string)($_POST['email'] ?? ''))); $ip = $_SERVER['REMOTE_ADDR'];
    $tries = rows('SELECT COUNT(*) c FROM login_attempts WHERE ip=? AND created_at > NOW() - INTERVAL 15 MINUTE', [$ip])[0]['c'];
    $u = rows('SELECT id,password_hash FROM admin_users WHERE email=? AND is_active=1', [$m])[0] ?? null;
    if ($tries >= 5) $msg = 'Too many attempts. Try again after 15 minutes.';
    elseif ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) { session_regenerate_id(true); $_SESSION['admin_id'] = $u['id']; go('admin/'); }
    else { run('INSERT INTO login_attempts (identifier,ip) VALUES (?,?)', [substr($m, 0, 190), $ip]); $msg = 'Wrong email or password.'; }
}
page('Admin login', '<form method="post">'.csrf().'Email<input type="email" name="email" required>Password<input type="password" name="password" required><button>Log in</button></form>', $msg);
