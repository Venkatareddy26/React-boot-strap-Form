<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') authJson(false, null, 'Method not allowed.', 405);
$db = authDb();
$data = authInput();
$token = trim((string) ($data['token'] ?? ''));
$password = $data['password'] ?? null;
if ($token === '' || ($error = passwordError(is_string($password) ? $password : null)) !== null) authJson(false, null, $error ?? 'Invalid reset request.', 422);
if (!hash_equals((string) $password, (string) ($data['passwordConfirmation'] ?? ''))) authJson(false, null, 'Passwords do not match.', 422);

$db->beginTransaction();
try {
    $statement = $db->prepare('SELECT user_id FROM auth_password_reset_tokens WHERE token_hash = :token AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE');
    $statement->execute([':token' => hashOpaqueToken($token)]);
    $userId = $statement->fetchColumn();
    if (!$userId) {
        $db->rollBack();
        authJson(false, null, 'Reset link is invalid or expired.', 400);
    }
    $db->prepare('UPDATE auth_users SET password_hash = :password, failed_login_attempts = 0, locked_until = NULL WHERE id = :id')->execute([':password' => authPasswordHash($password), ':id' => $userId]);
    $db->prepare('UPDATE auth_password_reset_tokens SET used_at = NOW() WHERE user_id = :id AND used_at IS NULL')->execute([':id' => $userId]);
    $db->prepare('UPDATE auth_sessions SET revoked_at = NOW() WHERE user_id = :id AND revoked_at IS NULL')->execute([':id' => $userId]);
    $db->commit();
    audit($db, $userId, 'auth.password_reset', 'success', $userId);
    clearAuthCookies();
    authJson(true, null, 'Password reset. Please sign in with your new password.');
} catch (Throwable $exception) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Password reset failed: ' . $exception->getMessage());
    authJson(false, null, 'Unable to reset your password right now.', 500);
}
