<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') authJson(false, null, 'Method not allowed.', 405);
requireCsrf();
$db = authDb();
$auth = requireAuthenticated($db);
$scope = (string) (authInput()['scope'] ?? 'current');
if ($scope === 'all') {
    $db->prepare('UPDATE auth_sessions SET revoked_at = NOW() WHERE user_id = :user_id AND revoked_at IS NULL')->execute([':user_id' => $auth['user']['id']]);
    audit($db, $auth['user']['id'], 'auth.logout_all', 'success', $auth['user']['id']);
} else {
    $db->prepare('UPDATE auth_sessions SET revoked_at = NOW() WHERE id = :id AND revoked_at IS NULL')->execute([':id' => $auth['session_id']]);
    audit($db, $auth['user']['id'], 'auth.logout', 'success', $auth['user']['id']);
}
clearAuthCookies();
authJson(true, null, 'You have been signed out.');
