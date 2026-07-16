<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

$db = authDb();
$auth = requireAuthenticated($db);
$method = $_SERVER['REQUEST_METHOD'] ?? '';

if ($method === 'GET') {
    $userId = $auth['user']['id'];
    $requestedUserId = trim((string) ($_GET['user_id'] ?? ''));
    if ($requestedUserId !== '' && $requestedUserId !== $userId) {
        if (!array_intersect(['Super Admin', 'Admin'], $auth['roles'])) authJson(false, null, 'You do not have permission for this action.', 403);
        $userId = $requestedUserId;
    }
    $sessions = $db->prepare('SELECT id, created_at, updated_at, last_activity_at, expires_at, revoked_at, ip_address, device, browser FROM auth_sessions WHERE user_id = :user_id ORDER BY last_activity_at DESC LIMIT 50');
    $sessions->execute([':user_id' => $userId]);
    $history = $db->prepare('SELECT successful, failure_reason, created_at, ip_address, device, browser FROM auth_login_history WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 50');
    $history->execute([':user_id' => $userId]);
    authJson(true, ['sessions' => $sessions->fetchAll(), 'loginHistory' => $history->fetchAll(), 'currentSessionId' => $auth['session_id']]);
}

if ($method === 'DELETE') {
    requireCsrf();
    $sessionId = trim((string) (authInput()['sessionId'] ?? ''));
    if (!preg_match('/^[a-f0-9-]{36}$/i', $sessionId)) authJson(false, null, 'Invalid session.', 422);
    $owner = $db->prepare('SELECT user_id FROM auth_sessions WHERE id = :id LIMIT 1');
    $owner->execute([':id' => $sessionId]);
    $ownerId = $owner->fetchColumn();
    if (!$ownerId) authJson(false, null, 'Session not found.', 404);
    if ($ownerId !== $auth['user']['id'] && !array_intersect(['Super Admin', 'Admin'], $auth['roles'])) authJson(false, null, 'You do not have permission for this action.', 403);
    $db->prepare('UPDATE auth_sessions SET revoked_at = NOW() WHERE id = :id AND revoked_at IS NULL')->execute([':id' => $sessionId]);
    audit($db, $auth['user']['id'], 'auth.session_revoked', 'success', $ownerId, ['sessionId' => $sessionId]);
    authJson(true, null, 'Session revoked.');
}
authJson(false, null, 'Method not allowed.', 405);
