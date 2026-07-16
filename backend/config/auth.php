<?php
declare(strict_types=1);

/**
 * Shared authentication/security helpers. Secrets must be supplied by the web
 * server's environment (never by the browser or committed to this repository).
 */

const ACCESS_TOKEN_TTL = 900; // 15 minutes
const DEFAULT_REFRESH_TTL = 604800; // 7 days
const REMEMBER_REFRESH_TTL = 2592000; // 30 days
const SESSION_IDLE_TTL = 1800; // 30 minutes without activity

function authEnv(string $name, ?string $default = null): ?string {
    $value = getenv($name);
    return $value === false || $value === '' ? $default : $value;
}

function authJson(bool $success, ?array $data = null, string $message = '', int $status = 200): never {
    http_response_code($status);
    $payload = ['success' => $success];
    if ($data !== null) $payload['data'] = $data;
    if ($message !== '') $payload['message'] = $message;
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit();
}

function authInput(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || strlen($raw) > 16384) authJson(false, null, 'Invalid request body.', 400);
    $data = json_decode($raw, true);
    if (!is_array($data)) authJson(false, null, 'Request body must be valid JSON.', 400);
    return $data;
}

function authUuid(): string {
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));
}

function authB64Encode(string $value): string {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function authB64Decode(string $value): ?string {
    $decoded = base64_decode(strtr($value, '-_', '+/'), true);
    return $decoded === false ? null : $decoded;
}

function jwtSecret(): string {
    $secret = authEnv('JWT_SECRET');
    if ($secret === null || strlen($secret) < 32) {
        authJson(false, null, 'Authentication service is not configured.', 503);
    }
    return $secret;
}

function issueAccessToken(array $user, string $sessionId, array $roles): string {
    $now = time();
    $header = authB64Encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_SLASHES));
    $payload = authB64Encode(json_encode([
        'iss' => authEnv('JWT_ISSUER', 'shopmart-api'),
        'aud' => authEnv('JWT_AUDIENCE', 'shopmart-web'),
        'sub' => $user['id'],
        'sid' => $sessionId,
        'roles' => array_values($roles),
        'iat' => $now,
        'exp' => $now + ACCESS_TOKEN_TTL,
        'jti' => authUuid(),
    ], JSON_UNESCAPED_SLASHES));
    $signature = authB64Encode(hash_hmac('sha256', "{$header}.{$payload}", jwtSecret(), true));
    return "{$header}.{$payload}.{$signature}";
}

function verifyAccessToken(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$header, $payload, $signature] = $parts;
    $expected = authB64Encode(hash_hmac('sha256', "{$header}.{$payload}", jwtSecret(), true));
    if (!hash_equals($expected, $signature)) return null;
    $head = authB64Decode($header);
    $body = authB64Decode($payload);
    if ($head === null || $body === null) return null;
    $headerData = json_decode($head, true);
    $claims = json_decode($body, true);
    if (!is_array($headerData) || !is_array($claims) || ($headerData['alg'] ?? '') !== 'HS256') return null;
    if (($claims['iss'] ?? '') !== authEnv('JWT_ISSUER', 'shopmart-api') || ($claims['aud'] ?? '') !== authEnv('JWT_AUDIENCE', 'shopmart-web')) return null;
    if (!isset($claims['sub'], $claims['sid'], $claims['exp']) || !is_string($claims['sub']) || !is_string($claims['sid']) || (int) $claims['exp'] < time()) return null;
    return $claims;
}

function authBearer(): ?string {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    return preg_match('/^Bearer\\s+(.+)$/i', $header, $matches) ? trim($matches[1]) : null;
}

function requestIp(): string {
    // Only accept proxy headers when the deployment has deliberately enabled it.
    if (authEnv('TRUST_PROXY') === 'true' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    }
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

function clientUserAgent(): string {
    return substr(preg_replace('/[\\x00-\\x1F\\x7F]/u', '', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown')) ?? 'Unknown', 0, 512);
}

function clientDevice(string $agent): string {
    if (preg_match('/(iPhone|iPad|Android|Mobile)/i', $agent)) return 'Mobile device';
    return 'Desktop browser';
}

function clientBrowser(string $agent): string {
    foreach (['Edg' => 'Microsoft Edge', 'Chrome' => 'Chrome', 'Firefox' => 'Firefox', 'Safari' => 'Safari'] as $needle => $name) {
        if (stripos($agent, $needle) !== false) return $name;
    }
    return 'Unknown browser';
}

function hashOpaqueToken(string $token): string { return hash('sha256', $token); }
function rawOpaqueToken(): string { return authB64Encode(random_bytes(48)); }

function refreshCookieName(): string { return authEnv('REFRESH_COOKIE_NAME', 'sm_refresh') ?? 'sm_refresh'; }
function csrfCookieName(): string { return authEnv('CSRF_COOKIE_NAME', 'sm_csrf') ?? 'sm_csrf'; }
function secureCookies(): bool { return authEnv('APP_ENV', 'development') === 'production'; }

function setAuthCookie(string $name, string $value, int $expires, bool $httpOnly): void {
    $options = [
        'expires' => $expires,
        'path' => '/',
        'secure' => secureCookies(),
        'httponly' => $httpOnly,
        'samesite' => 'Strict',
    ];
    $domain = authEnv('COOKIE_DOMAIN');
    if ($domain !== null) $options['domain'] = $domain;
    setcookie($name, $value, $options);
}

function clearAuthCookies(): void {
    setAuthCookie(refreshCookieName(), '', time() - 3600, true);
    setAuthCookie(csrfCookieName(), '', time() - 3600, false);
}

function requireCsrf(): void {
    $cookie = $_COOKIE[csrfCookieName()] ?? '';
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($cookie) || !is_string($header) || $cookie === '' || !hash_equals($cookie, $header)) {
        authJson(false, null, 'Your security token is missing or expired.', 403);
    }
}

function rolesForUser(PDO $db, string $userId): array {
    $statement = $db->prepare('SELECT r.name FROM auth_roles r INNER JOIN auth_user_roles ur ON ur.role_id = r.id WHERE ur.user_id = :id');
    $statement->execute([':id' => $userId]);
    return array_map(static fn(array $role): string => $role['name'], $statement->fetchAll());
}

function publicUser(array $user, array $roles): array {
    return [
        'id' => $user['id'],
        'name' => $user['name'],
        'username' => $user['username'],
        'email' => $user['email'],
        'mobile' => $user['mobile'],
        'roles' => $roles,
    ];
}

function requireAuthenticated(PDO $db, array $requiredRoles = []): array {
    $token = authBearer();
    $claims = $token === null ? null : verifyAccessToken($token);
    if ($claims === null) authJson(false, null, 'Authentication is required.', 401);

    $statement = $db->prepare('SELECT s.id AS session_id, s.user_id, s.expires_at, s.revoked_at, s.last_activity_at, u.id, u.name, u.username, u.email, u.mobile, u.password_hash, u.status, u.deleted_at FROM auth_sessions s INNER JOIN auth_users u ON u.id = s.user_id WHERE s.id = :sid AND u.id = :uid LIMIT 1');
    $statement->execute([':sid' => $claims['sid'], ':uid' => $claims['sub']]);
    $session = $statement->fetch();
    if (!$session || $session['revoked_at'] !== null || $session['deleted_at'] !== null || $session['status'] !== 'active' || strtotime($session['expires_at']) < time() || strtotime($session['last_activity_at']) + SESSION_IDLE_TTL < time()) {
        if ($session) $db->prepare('UPDATE auth_sessions SET revoked_at = COALESCE(revoked_at, NOW()) WHERE id = :id')->execute([':id' => $session['session_id']]);
        authJson(false, null, 'Your session has expired. Please sign in again.', 401);
    }
    $db->prepare('UPDATE auth_sessions SET last_activity_at = NOW() WHERE id = :id')->execute([':id' => $session['session_id']]);
    $roles = rolesForUser($db, $session['user_id']);
    if ($requiredRoles && !array_intersect($requiredRoles, $roles)) authJson(false, null, 'You do not have permission for this action.', 403);
    return ['user' => $session, 'roles' => $roles, 'session_id' => $session['session_id'], 'claims' => $claims];
}

function audit(PDO $db, ?string $actorId, string $event, string $outcome, ?string $targetId = null, array $metadata = []): void {
    try {
        $statement = $db->prepare('INSERT INTO auth_audit_logs (id, actor_user_id, target_user_id, event_type, outcome, ip_address, user_agent, metadata) VALUES (:id, :actor, :target, :event, :outcome, :ip, :agent, :metadata)');
        $statement->execute([':id' => authUuid(), ':actor' => $actorId, ':target' => $targetId, ':event' => $event, ':outcome' => $outcome, ':ip' => requestIp(), ':agent' => clientUserAgent(), ':metadata' => json_encode($metadata, JSON_UNESCAPED_SLASHES)]);
    } catch (Throwable $exception) {
        error_log('Audit log failure: ' . $exception->getMessage());
    }
}

function recordLogin(PDO $db, ?string $userId, bool $success, string $reason = ''): void {
    $agent = clientUserAgent();
    $statement = $db->prepare('INSERT INTO auth_login_history (id, user_id, successful, failure_reason, ip_address, user_agent, device, browser) VALUES (:id, :user_id, :successful, :reason, :ip, :agent, :device, :browser)');
    $statement->execute([':id' => authUuid(), ':user_id' => $userId, ':successful' => $success ? 1 : 0, ':reason' => $reason ?: null, ':ip' => requestIp(), ':agent' => $agent, ':device' => clientDevice($agent), ':browser' => clientBrowser($agent)]);
}

function createSession(PDO $db, string $userId, bool $remember): array {
    $token = rawOpaqueToken();
    $sessionId = authUuid();
    $ttl = $remember ? REMEMBER_REFRESH_TTL : DEFAULT_REFRESH_TTL;
    $agent = clientUserAgent();
    $statement = $db->prepare('INSERT INTO auth_sessions (id, user_id, refresh_token_hash, remember_me, expires_at, ip_address, user_agent, device, browser) VALUES (:id, :user_id, :token_hash, :remember, DATE_ADD(NOW(), INTERVAL :ttl SECOND), :ip, :agent, :device, :browser)');
    $statement->bindValue(':id', $sessionId);
    $statement->bindValue(':user_id', $userId);
    $statement->bindValue(':token_hash', hashOpaqueToken($token));
    $statement->bindValue(':remember', $remember ? 1 : 0, PDO::PARAM_INT);
    $statement->bindValue(':ttl', $ttl, PDO::PARAM_INT);
    $statement->bindValue(':ip', requestIp());
    $statement->bindValue(':agent', $agent);
    $statement->bindValue(':device', clientDevice($agent));
    $statement->bindValue(':browser', clientBrowser($agent));
    $statement->execute();
    return ['id' => $sessionId, 'refresh' => $token, 'expires' => time() + $ttl];
}

function completeSignIn(PDO $db, array $user, bool $remember): never {
    $roles = rolesForUser($db, $user['id']);
    $session = createSession($db, $user['id'], $remember);
    $csrf = rawOpaqueToken();
    setAuthCookie(refreshCookieName(), $session['refresh'], $session['expires'], true);
    setAuthCookie(csrfCookieName(), $csrf, $session['expires'], false);
    $db->prepare('UPDATE auth_users SET failed_login_attempts = 0, locked_until = NULL, last_login_at = NOW(), last_login_ip = :ip WHERE id = :id')->execute([':id' => $user['id'], ':ip' => requestIp()]);
    recordLogin($db, $user['id'], true);
    audit($db, $user['id'], 'auth.login', 'success', $user['id']);
    authJson(true, ['accessToken' => issueAccessToken($user, $session['id'], $roles), 'csrfToken' => $csrf, 'user' => publicUser($user, $roles), 'expiresIn' => ACCESS_TOKEN_TTL], 'Signed in successfully.');
}

function passwordError(?string $password): ?string {
    if (!is_string($password) || strlen($password) < 12 || strlen($password) > 128) return 'Use a password between 12 and 128 characters.';
    if (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/\\d/', $password) || !preg_match('/[^a-zA-Z\\d]/', $password)) return 'Use uppercase, lowercase, number, and symbol characters.';
    return null;
}
