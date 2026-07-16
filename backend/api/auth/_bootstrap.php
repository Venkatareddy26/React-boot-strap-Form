<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

function authDb(): PDO {
    $db = (new Database())->getConnection();
    if (!$db) authJson(false, null, 'Authentication service is temporarily unavailable.', 503);
    return $db;
}

function authPasswordHash(string $password): string {
    if (defined('PASSWORD_ARGON2ID')) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 2,
        ]);
    }
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function cleanUsername(mixed $value): ?string {
    $username = strtolower(trim((string) $value));
    return preg_match('/^[a-z0-9][a-z0-9._-]{2,49}$/', $username) ? $username : null;
}

function cleanEmail(mixed $value): ?string {
    $email = strtolower(trim((string) $value));
    return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
}

function cleanMobile(mixed $value): ?string {
    $mobile = preg_replace('/[\\s()-]/', '', trim((string) $value));
    return $mobile !== null && preg_match('/^\\+[1-9]\\d{7,14}$/', $mobile) ? $mobile : null;
}

function rateLimited(PDO $db, string $key): bool {
    $statement = $db->prepare('SELECT attempts, window_started_at, locked_until FROM auth_rate_limits WHERE key_hash = :key LIMIT 1');
    $statement->execute([':key' => hashOpaqueToken($key)]);
    $record = $statement->fetch();
    return $record && $record['locked_until'] !== null && strtotime($record['locked_until']) > time();
}

function recordRateFailure(PDO $db, string $key): void {
    $hash = hashOpaqueToken($key);
    $statement = $db->prepare('SELECT attempts, window_started_at FROM auth_rate_limits WHERE key_hash = :key LIMIT 1 FOR UPDATE');
    $db->beginTransaction();
    try {
        $statement->execute([':key' => $hash]);
        $record = $statement->fetch();
        if (!$record) {
            $db->prepare('INSERT INTO auth_rate_limits (key_hash, attempts, window_started_at) VALUES (:key, 1, NOW())')->execute([':key' => $hash]);
        } elseif (strtotime($record['window_started_at']) + 900 < time()) {
            $db->prepare('UPDATE auth_rate_limits SET attempts = 1, window_started_at = NOW(), locked_until = NULL WHERE key_hash = :key')->execute([':key' => $hash]);
        } else {
            $attempts = (int) $record['attempts'] + 1;
            $db->prepare('UPDATE auth_rate_limits SET attempts = :attempts, locked_until = CASE WHEN :attempts >= 15 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE) ELSE locked_until END WHERE key_hash = :key')->execute([':attempts' => $attempts, ':key' => $hash]);
        }
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('Rate limit update failed: ' . $exception->getMessage());
    }
}

function clearRateFailures(PDO $db, string $key): void {
    $db->prepare('DELETE FROM auth_rate_limits WHERE key_hash = :key')->execute([':key' => hashOpaqueToken($key)]);
}

function emailLink(PDO $db, string $table, string $userId, string $path, int $expiresIn): void {
    $token = rawOpaqueToken();
    $statement = $db->prepare("INSERT INTO {$table} (id, user_id, token_hash, expires_at) VALUES (:id, :user_id, :token_hash, DATE_ADD(NOW(), INTERVAL :ttl SECOND))");
    $statement->bindValue(':id', authUuid());
    $statement->bindValue(':user_id', $userId);
    $statement->bindValue(':token_hash', hashOpaqueToken($token));
    $statement->bindValue(':ttl', $expiresIn, PDO::PARAM_INT);
    $statement->execute();

    $user = $db->prepare('SELECT email, name FROM auth_users WHERE id = :id LIMIT 1');
    $user->execute([':id' => $userId]);
    $recipient = $user->fetch();
    if (!$recipient) return;
    $frontEnd = rtrim(authEnv('APP_FRONTEND_URL', 'http://localhost:5173') ?? '', '/');
    $url = $frontEnd . $path . '?token=' . rawurlencode($token);
    $subject = str_contains($path, 'reset') ? 'Reset your ShopMart password' : 'Verify your ShopMart email';
    $message = "Hello {$recipient['name']},\n\n" . (str_contains($path, 'reset') ? 'Reset your password here: ' : 'Verify your email here: ') . $url . "\n\nIf you did not request this, you can ignore this message.";
    $from = authEnv('MAIL_FROM');
    if ($from !== null) {
        @mail($recipient['email'], $subject, $message, "From: {$from}\r\nContent-Type: text/plain; charset=UTF-8");
    } else {
        // Tokens are never returned by the API. Local development can retrieve the link from the PHP error log.
        error_log("ShopMart development email for {$recipient['email']}: {$url}");
    }
}

function accountByIdentity(PDO $db, string $identity): ?array
{
    $statement = $db->prepare("
        SELECT *
        FROM auth_users
        WHERE deleted_at IS NULL
          AND (
                email = :email
             OR username = :username
             OR mobile = :mobile
          )
        LIMIT 1
    ");

    $statement->execute([
        ':email'    => $identity,
        ':username' => $identity,
        ':mobile'   => $identity,
    ]);

    return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
}