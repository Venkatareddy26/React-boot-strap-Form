<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') authJson(false, null, 'Method not allowed.', 405);
$db = authDb();
$identity = trim((string) (authInput()['identity'] ?? ''));
$rateKey = 'password-reset:' . requestIp() . ':' . strtolower($identity);
if ($identity !== '' && !rateLimited($db, $rateKey)) {
    $user = accountByIdentity($db, $identity);
    if ($user && $user['status'] === 'active') {
        $db->prepare('UPDATE auth_password_reset_tokens SET used_at = NOW() WHERE user_id = :id AND used_at IS NULL')->execute([':id' => $user['id']]);
        emailLink($db, 'auth_password_reset_tokens', $user['id'], '/reset-password', 3600);
        audit($db, $user['id'], 'auth.password_reset_requested', 'success', $user['id']);
    }
    recordRateFailure($db, $rateKey);
}
// Same response prevents user-enumeration attacks.
authJson(true, null, 'If that account exists, a password-reset link has been sent.');
