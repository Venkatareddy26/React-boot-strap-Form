<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') authJson(false, null, 'Method not allowed.', 405);
$db = authDb();
$data = authInput();
$identity = trim((string) ($data['identity'] ?? ''));
$password = $data['password'] ?? '';
$rateKey = 'login:' . requestIp() . ':' . strtolower($identity);
if ($identity === '' || !is_string($password)) authJson(false, null, 'Enter your email, username, or mobile number and password.', 422);
if (rateLimited($db, $rateKey)) authJson(false, null, 'Too many sign-in attempts. Please try again later.', 429);

$user = accountByIdentity($db, $identity);
$passwordHash = $user['password_hash'] ?? '$2y$12$ZqCVCphtmflYhXTqdo9EI.Hl2Ke3TzZq10C5Vx7X2vPL4HU6RGLyO';
if (!$user || !password_verify($password, $passwordHash)) {
    recordRateFailure($db, $rateKey);
    if ($user) {
        $db->prepare('UPDATE auth_users SET failed_login_attempts = failed_login_attempts + 1, locked_until = CASE WHEN failed_login_attempts + 1 >= 5 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE) ELSE locked_until END WHERE id = :id')->execute([':id' => $user['id']]);
        recordLogin($db, $user['id'], false, 'invalid_credentials');
        audit($db, $user['id'], 'auth.login', 'denied', $user['id']);
    } else {
        recordLogin($db, null, false, 'invalid_credentials');
    }
    authJson(false, null, 'Invalid sign-in details.', 401);
}
if ($user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
    recordLogin($db, $user['id'], false, 'account_locked');
    authJson(false, null, 'This account is temporarily locked. Try again later or reset your password.', 423);
}
if ($user['status'] === 'pending') authJson(false, null, 'Verify your email before signing in.', 403);
if ($user['status'] !== 'active') authJson(false, null, 'This account is not available. Contact support if you need help.', 403);
clearRateFailures($db, $rateKey);
completeSignIn($db, $user, !empty($data['rememberMe']));
