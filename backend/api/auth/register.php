<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') authJson(false, null, 'Method not allowed.', 405);
$db = authDb();
$data = authInput();
$name = trim((string) ($data['name'] ?? ''));
$username = cleanUsername($data['username'] ?? null);
$email = cleanEmail($data['email'] ?? null);
$mobile = cleanMobile($data['mobile'] ?? '');
$password = $data['password'] ?? null;

if (strlen($name) < 2 || strlen($name) > 100 || $username === null || $email === null || ($data['mobile'] ?? '') !== '' && $mobile === null) {
    authJson(false, null, 'Please provide a valid name, username, email, and mobile number.', 422);
}
if (($error = passwordError(is_string($password) ? $password : null)) !== null) authJson(false, null, $error, 422);
if (!hash_equals((string) $password, (string) ($data['passwordConfirmation'] ?? ''))) authJson(false, null, 'Passwords do not match.', 422);
if (rateLimited($db, 'register:' . requestIp())) authJson(false, null, 'Too many requests. Please try again later.', 429);

try {
    $id = authUuid();
    $statement = $db->prepare('INSERT INTO auth_users (id, name, username, email, mobile, password_hash) VALUES (:id, :name, :username, :email, :mobile, :password_hash)');
    $statement->execute([':id' => $id, ':name' => $name, ':username' => $username, ':email' => $email, ':mobile' => $mobile, ':password_hash' => authPasswordHash($password)]);
    $role = $db->prepare("SELECT id FROM auth_roles WHERE name = 'Customer' LIMIT 1");
    $role->execute();
    $customerRole = $role->fetchColumn();
    if (!$customerRole) throw new RuntimeException('Customer role is missing.');
    $db->prepare('INSERT INTO auth_user_roles (user_id, role_id) VALUES (:user_id, :role_id)')->execute([':user_id' => $id, ':role_id' => $customerRole]);
    emailLink($db, 'auth_email_verification_tokens', $id, '/verify-email', 86400);
    audit($db, $id, 'auth.register', 'success', $id);
    authJson(true, null, 'Account created. Check your email to verify and activate it.', 201);
} catch (PDOException $exception) {
    recordRateFailure($db, 'register:' . requestIp());
    if ((string) $exception->getCode() === '23000') authJson(false, null, 'An account with those details already exists.', 409);
    error_log('Registration failed: ' . $exception->getMessage());
    authJson(false, null, 'Unable to create your account right now.', 500);
} catch (Throwable $exception) {
    error_log('Registration failed: ' . $exception->getMessage());
    authJson(false, null, 'Unable to create your account right now.', 500);
}
