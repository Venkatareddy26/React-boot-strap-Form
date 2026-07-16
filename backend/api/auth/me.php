<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') authJson(false, null, 'Method not allowed.', 405);
$db = authDb();
$auth = requireAuthenticated($db);
authJson(true, ['user' => publicUser($auth['user'], $auth['roles'])]);
