<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') authJson(false, null, 'Method not allowed.', 405);
requireCsrf();
$db = authDb();
$auth = requireAuthenticated($db);
$data = authInput();
$current = $data['currentPassword'] ?? '';
$password = $data['password'] ?? null;
if (!is_string($current) || !password_verify($current, (string) $auth['user']['password_hash'])) authJson(false, null, 'Your current password is incorrect.', 401);
if (($error = passwordError(is_string($password) ? $password : null)) !== null) authJson(false, null, $error, 422);
if (!hash_equals((string) $password, (string) ($data['passwordConfirmation'] ?? ''))) authJson(false, null, 'Passwords do not match.', 422);
$db->prepare('UPDATE auth_users SET password_hash = :password WHERE id = :id')->execute([':password' => authPasswordHash($password), ':id' => $auth['user']['id']]);
$db->prepare('UPDATE auth_sessions SET revoked_at = NOW() WHERE user_id = :user_id AND revoked_at IS NULL')->execute([':user_id' => $auth['user']['id']]);
audit($db, $auth['user']['id'], 'auth.password_changed', 'success', $auth['user']['id']);
clearAuthCookies();
authJson(true, null, 'Password changed. Please sign in again.');
