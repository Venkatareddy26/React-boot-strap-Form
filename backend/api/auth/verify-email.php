<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') authJson(false, null, 'Method not allowed.', 405);
$db = authDb();
$token = trim((string) (authInput()['token'] ?? ''));
if ($token === '') authJson(false, null, 'Verification link is invalid or expired.', 400);

$db->beginTransaction();
try {
    $statement = $db->prepare('SELECT user_id FROM auth_email_verification_tokens WHERE token_hash = :token AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE');
    $statement->execute([':token' => hashOpaqueToken($token)]);
    $userId = $statement->fetchColumn();
    if (!$userId) {
        $db->rollBack();
        authJson(false, null, 'Verification link is invalid or expired.', 400);
    }
    $db->prepare("UPDATE auth_users SET email_verified_at = NOW(), status = CASE WHEN status = 'pending' THEN 'active' ELSE status END WHERE id = :id")->execute([':id' => $userId]);
    $db->prepare('UPDATE auth_email_verification_tokens SET used_at = NOW() WHERE token_hash = :token')->execute([':token' => hashOpaqueToken($token)]);
    $db->commit();
    audit($db, $userId, 'auth.email_verified', 'success', $userId);
    authJson(true, null, 'Email verified. You can now sign in.');
} catch (Throwable $exception) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Email verification failed: ' . $exception->getMessage());
    authJson(false, null, 'Unable to verify this email right now.', 500);
}
