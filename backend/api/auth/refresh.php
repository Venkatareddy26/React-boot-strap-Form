<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') authJson(false, null, 'Method not allowed.', 405);
requireCsrf();
$db = authDb();
$token = $_COOKIE[refreshCookieName()] ?? '';
if (!is_string($token) || $token === '') authJson(false, null, 'Session expired. Please sign in again.', 401);

$statement = $db->prepare('SELECT s.*, u.id AS user_id, u.name, u.username, u.email, u.mobile, u.status, u.deleted_at FROM auth_sessions s INNER JOIN auth_users u ON u.id = s.user_id WHERE s.refresh_token_hash = :token LIMIT 1');
$statement->execute([':token' => hashOpaqueToken($token)]);
$session = $statement->fetch();
if (!$session || $session['revoked_at'] !== null || $session['deleted_at'] !== null || $session['status'] !== 'active' || strtotime($session['expires_at']) < time() || strtotime($session['last_activity_at']) + SESSION_IDLE_TTL < time()) {
    if ($session) $db->prepare('UPDATE auth_sessions SET revoked_at = COALESCE(revoked_at, NOW()) WHERE id = :id')->execute([':id' => $session['id']]);
    clearAuthCookies();
    authJson(false, null, 'Session expired. Please sign in again.', 401);
}

// Refresh-token rotation: a used token is immediately invalidated and replaced.
$replacement = rawOpaqueToken();
$csrf = rawOpaqueToken();
$ttl = (int) $session['remember_me'] === 1 ? REMEMBER_REFRESH_TTL : DEFAULT_REFRESH_TTL;
$update = $db->prepare('UPDATE auth_sessions SET refresh_token_hash = :new_hash, last_activity_at = NOW(), expires_at = DATE_ADD(NOW(), INTERVAL :ttl SECOND) WHERE id = :id AND refresh_token_hash = :old_hash AND revoked_at IS NULL');
$update->bindValue(':new_hash', hashOpaqueToken($replacement));
$update->bindValue(':ttl', $ttl, PDO::PARAM_INT);
$update->bindValue(':id', $session['id']);
$update->bindValue(':old_hash', hashOpaqueToken($token));
$update->execute();
if ($update->rowCount() !== 1) {
    $db->prepare('UPDATE auth_sessions SET revoked_at = NOW() WHERE user_id = :user_id AND revoked_at IS NULL')->execute([':user_id' => $session['user_id']]);
    clearAuthCookies();
    audit($db, $session['user_id'], 'auth.refresh_reuse', 'denied', $session['user_id']);
    authJson(false, null, 'Session expired. Please sign in again.', 401);
}
setAuthCookie(refreshCookieName(), $replacement, time() + $ttl, true);
setAuthCookie(csrfCookieName(), $csrf, time() + $ttl, false);
$user = ['id' => $session['user_id'], 'name' => $session['name'], 'username' => $session['username'], 'email' => $session['email'], 'mobile' => $session['mobile']];
$roles = rolesForUser($db, $session['user_id']);
authJson(true, ['accessToken' => issueAccessToken($user, $session['id'], $roles), 'csrfToken' => $csrf, 'user' => publicUser($user, $roles), 'expiresIn' => ACCESS_TOKEN_TTL]);
