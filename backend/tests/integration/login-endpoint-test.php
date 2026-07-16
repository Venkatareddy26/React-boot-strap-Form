<?php
declare(strict_types=1);

/**
 * Login Endpoint Integration Tests
 * 
 * Tests the /auth/login.php endpoint with various scenarios including:
 * - Valid credentials (success case)
 * - Invalid password (401 response)
 * - Non-existent user (401 response)
 * - Locked account (423 response)
 * - Inactive/pending user (403 response)
 * - Token and cookie verification
 * - Audit log verification
 * 
 * Requirements: 1.1, 4.9
 */

require_once __DIR__ . '/../bootstrap.php';

// Test counter
$passed = 0;
$failed = 0;

// Get database connection
$db = getTestDbConnection();
if (!$db) {
    echo "ERROR: Could not connect to test database." . PHP_EOL;
    exit(1);
}

echo "=== Login Endpoint Integration Tests ===" . PHP_EOL;
echo PHP_EOL;

// ============================================================================
// Test 1: Valid Credentials (Success Case)
// ============================================================================
$testPassed = runTest('Test 1: Valid credentials - successful login', function () use ($db) {
    // Create a test user with active status
    $testUser = createTestUser($db, [
        'status' => 'active',
        'password' => 'ValidPassword123!',
    ]);
    
    // Attempt login with valid credentials
    $url = getTestApiUrl('auth/login.php');
    $response = makeApiRequest('POST', $url, [
        'identity' => $testUser['email'],
        'password' => $testUser['password'],
    ]);
    
    // Assert response is successful
    assertResponseSuccess($response, 'Login should succeed with valid credentials');
    assertEqual(200, $response['http_code'], 'HTTP status should be 200');
    
    // Verify response structure
    assertArrayHasKey('data', $response, 'Response should contain data');
    $data = $response['data'];
    
    assertArrayHasKey('accessToken', $data, 'Response should contain accessToken');
    assertArrayHasKey('csrfToken', $data, 'Response should contain csrfToken');
    assertArrayHasKey('user', $data, 'Response should contain user');
    assertArrayHasKey('expiresIn', $data, 'Response should contain expiresIn');
    
    // Verify access token is a valid JWT (3 parts separated by dots)
    $tokenParts = explode('.', $data['accessToken']);
    assertEqual(3, count($tokenParts), 'Access token should be a valid JWT with 3 parts');
    
    // Verify CSRF token is not empty
    assertTrue(strlen($data['csrfToken']) > 0, 'CSRF token should not be empty');
    
    // Verify user object contains expected fields
    assertArrayHasKey('id', $data['user'], 'User object should contain id');
    assertArrayHasKey('name', $data['user'], 'User object should contain name');
    assertArrayHasKey('email', $data['user'], 'User object should contain email');
    assertArrayHasKey('username', $data['user'], 'User object should contain username');
    assertArrayHasKey('roles', $data['user'], 'User object should contain roles');
    
    assertEqual($testUser['id'], $data['user']['id'], 'User ID should match');
    assertEqual($testUser['email'], $data['user']['email'], 'Email should match');
    
    // Verify expiration time is 900 seconds (15 minutes)
    assertEqual(900, $data['expiresIn'], 'Access token should expire in 900 seconds (15 minutes)');
    
    // Verify cookies were set
    assertArrayHasKey('cookies', $response, 'Response should contain Set-Cookie headers');
    assertTrue(count($response['cookies']) >= 2, 'At least 2 cookies should be set (refresh and CSRF)');
    
    // Verify refresh token cookie has HttpOnly flag
    $hasRefreshCookie = false;
    $hasCsrfCookie = false;
    foreach ($response['cookies'] as $cookie) {
        if (str_contains($cookie, 'sm_refresh=')) {
            $hasRefreshCookie = true;
            assertTrue(str_contains($cookie, 'HttpOnly'), 'Refresh token cookie should have HttpOnly flag');
            assertTrue(str_contains($cookie, 'SameSite=Strict'), 'Refresh token cookie should have SameSite=Strict');
        }
        if (str_contains($cookie, 'sm_csrf=')) {
            $hasCsrfCookie = true;
            assertTrue(str_contains($cookie, 'SameSite=Strict'), 'CSRF token cookie should have SameSite=Strict');
            assertFalse(str_contains($cookie, 'HttpOnly'), 'CSRF token cookie should NOT have HttpOnly flag');
        }
    }
    assertTrue($hasRefreshCookie, 'Refresh token cookie should be set');
    assertTrue($hasCsrfCookie, 'CSRF token cookie should be set');
    
    // Verify audit log entry was created
    $auditStmt = $db->prepare('SELECT * FROM auth_audit_logs WHERE actor_user_id = :id AND event_type = :event AND outcome = :outcome ORDER BY created_at DESC LIMIT 1');
    $auditStmt->execute([
        ':id' => $testUser['id'],
        ':event' => 'auth.login',
        ':outcome' => 'success',
    ]);
    $auditLog = $auditStmt->fetch();
    assertTrue($auditLog !== false, 'Audit log entry should be created for successful login');
    
    // Verify login history was recorded
    $historyStmt = $db->prepare('SELECT * FROM auth_login_history WHERE user_id = :id AND successful = 1 ORDER BY created_at DESC LIMIT 1');
    $historyStmt->execute([':id' => $testUser['id']]);
    $loginHistory = $historyStmt->fetch();
    assertTrue($loginHistory !== false, 'Login history should be recorded');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 2: Invalid Password (401 Response)
// ============================================================================
$testPassed = runTest('Test 2: Invalid password - authentication failure', function () use ($db) {
    // Create a test user
    $testUser = createTestUser($db, [
        'status' => 'active',
        'password' => 'ValidPassword123!',
    ]);
    
    // Attempt login with incorrect password
    $url = getTestApiUrl('auth/login.php');
    $response = makeApiRequest('POST', $url, [
        'identity' => $testUser['email'],
        'password' => 'WrongPassword123!',
    ]);
    
    // Assert response indicates error
    assertResponseError($response, 401, 'Invalid sign-in details', 'Login should fail with invalid password');
    
    // Verify failed login attempts counter was incremented
    $userStmt = $db->prepare('SELECT failed_login_attempts FROM auth_users WHERE id = :id');
    $userStmt->execute([':id' => $testUser['id']]);
    $user = $userStmt->fetch();
    assertEqual(1, (int)$user['failed_login_attempts'], 'Failed login attempts should be incremented');
    
    // Verify audit log entry was created with denied outcome
    $auditStmt = $db->prepare('SELECT * FROM auth_audit_logs WHERE target_user_id = :id AND event_type = :event AND outcome = :outcome ORDER BY created_at DESC LIMIT 1');
    $auditStmt->execute([
        ':id' => $testUser['id'],
        ':event' => 'auth.login',
        ':outcome' => 'denied',
    ]);
    $auditLog = $auditStmt->fetch();
    assertTrue($auditLog !== false, 'Audit log entry should be created for failed login');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 3: Non-existent User (401 Response)
// ============================================================================
$testPassed = runTest('Test 3: Non-existent user - authentication failure', function () use ($db) {
    // Attempt login with non-existent user
    $url = getTestApiUrl('auth/login.php');
    $response = makeApiRequest('POST', $url, [
        'identity' => 'nonexistent@example.com',
        'password' => 'SomePassword123!',
    ]);
    
    // Assert response indicates error
    assertResponseError($response, 401, 'Invalid sign-in details', 'Login should fail for non-existent user');
    
    // Verify login history was recorded with null user_id
    $historyStmt = $db->prepare('SELECT * FROM auth_login_history WHERE user_id IS NULL AND successful = 0 ORDER BY created_at DESC LIMIT 1');
    $historyStmt->execute();
    $loginHistory = $historyStmt->fetch();
    assertTrue($loginHistory !== false, 'Login history should be recorded for non-existent user');
    assertEqual('invalid_credentials', $loginHistory['failure_reason'], 'Failure reason should be invalid_credentials');
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 4: Locked Account (423 Response)
// ============================================================================
$testPassed = runTest('Test 4: Locked account - authentication denied', function () use ($db) {
    // Create a test user with locked status
    $testUser = createTestUser($db, [
        'status' => 'active',
        'password' => 'ValidPassword123!',
    ]);
    
    // Lock the account by setting locked_until in the future
    $lockStmt = $db->prepare('UPDATE auth_users SET locked_until = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 MINUTE) WHERE id = :id');
    $lockStmt->execute([':id' => $testUser['id']]);
    
    // Attempt login
    $url = getTestApiUrl('auth/login.php');
    $response = makeApiRequest('POST', $url, [
        'identity' => $testUser['email'],
        'password' => $testUser['password'],
    ]);
    
    // Assert response indicates locked account (423 status)
    assertResponseError($response, 423, 'temporarily locked', 'Login should fail for locked account');
    
    // Verify login history was recorded
    $historyStmt = $db->prepare('SELECT * FROM auth_login_history WHERE user_id = :id AND successful = 0 AND failure_reason = :reason ORDER BY created_at DESC LIMIT 1');
    $historyStmt->execute([
        ':id' => $testUser['id'],
        ':reason' => 'account_locked',
    ]);
    $loginHistory = $historyStmt->fetch();
    assertTrue($loginHistory !== false, 'Login history should record account_locked failure');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 5: Pending User (403 Response)
// ============================================================================
$testPassed = runTest('Test 5: Pending user - email verification required', function () use ($db) {
    // Create a test user with pending status
    $testUser = createTestUser($db, [
        'status' => 'pending',
        'password' => 'ValidPassword123!',
    ]);
    
    // Remove email_verified_at to simulate unverified email
    $updateStmt = $db->prepare('UPDATE auth_users SET email_verified_at = NULL WHERE id = :id');
    $updateStmt->execute([':id' => $testUser['id']]);
    
    // Attempt login
    $url = getTestApiUrl('auth/login.php');
    $response = makeApiRequest('POST', $url, [
        'identity' => $testUser['email'],
        'password' => $testUser['password'],
    ]);
    
    // Assert response indicates pending status
    assertResponseError($response, 403, 'Verify your email', 'Login should fail for pending user');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 6: Suspended User (403 Response)
// ============================================================================
$testPassed = runTest('Test 6: Suspended user - account not available', function () use ($db) {
    // Create a test user with suspended status
    $testUser = createTestUser($db, [
        'status' => 'suspended',
        'password' => 'ValidPassword123!',
    ]);
    
    // Attempt login
    $url = getTestApiUrl('auth/login.php');
    $response = makeApiRequest('POST', $url, [
        'identity' => $testUser['email'],
        'password' => $testUser['password'],
    ]);
    
    // Assert response indicates inactive account
    assertResponseError($response, 403, 'not available', 'Login should fail for suspended user');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 7: Login with Username (Success Case)
// ============================================================================
$testPassed = runTest('Test 7: Login with username - successful login', function () use ($db) {
    // Create a test user
    $testUser = createTestUser($db, [
        'status' => 'active',
        'password' => 'ValidPassword123!',
    ]);
    
    // Attempt login with username instead of email
    $url = getTestApiUrl('auth/login.php');
    $response = makeApiRequest('POST', $url, [
        'identity' => $testUser['username'],
        'password' => $testUser['password'],
    ]);
    
    // Assert response is successful
    assertResponseSuccess($response, 'Login should succeed with username');
    assertEqual(200, $response['http_code'], 'HTTP status should be 200');
    
    // Verify user data matches
    $data = $response['data'];
    assertEqual($testUser['username'], $data['user']['username'], 'Username should match');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 8: Login with Mobile (Success Case)
// ============================================================================
$testPassed = runTest('Test 8: Login with mobile - successful login', function () use ($db) {
    // Create a test user with mobile number
    $testUser = createTestUser($db, [
        'status' => 'active',
        'password' => 'ValidPassword123!',
        'mobile' => '+1234567890',
    ]);
    
    // Attempt login with mobile number
    $url = getTestApiUrl('auth/login.php');
    $response = makeApiRequest('POST', $url, [
        'identity' => $testUser['mobile'],
        'password' => $testUser['password'],
    ]);
    
    // Assert response is successful
    assertResponseSuccess($response, 'Login should succeed with mobile number');
    assertEqual(200, $response['http_code'], 'HTTP status should be 200');
    
    // Verify user data matches
    $data = $response['data'];
    assertEqual($testUser['mobile'], $data['user']['mobile'], 'Mobile should match');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 9: Remember Me Functionality
// ============================================================================
$testPassed = runTest('Test 9: Remember me - extended session', function () use ($db) {
    // Create a test user
    $testUser = createTestUser($db, [
        'status' => 'active',
        'password' => 'ValidPassword123!',
    ]);
    
    // Attempt login with rememberMe flag
    $url = getTestApiUrl('auth/login.php');
    $response = makeApiRequest('POST', $url, [
        'identity' => $testUser['email'],
        'password' => $testUser['password'],
        'rememberMe' => true,
    ]);
    
    // Assert response is successful
    assertResponseSuccess($response, 'Login should succeed with rememberMe');
    
    // Verify session was created with remember_me flag
    $sessionStmt = $db->prepare('SELECT remember_me FROM auth_sessions WHERE user_id = :id ORDER BY created_at DESC LIMIT 1');
    $sessionStmt->execute([':id' => $testUser['id']]);
    $session = $sessionStmt->fetch();
    assertTrue($session !== false, 'Session should be created');
    assertEqual(1, (int)$session['remember_me'], 'Remember me flag should be set');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 10: Failed Login Attempts Counter
// ============================================================================
$testPassed = runTest('Test 10: Failed login attempts - counter increments', function () use ($db) {
    // Create a test user
    $testUser = createTestUser($db, [
        'status' => 'active',
        'password' => 'ValidPassword123!',
    ]);
    
    $url = getTestApiUrl('auth/login.php');
    
    // Make 3 failed login attempts
    for ($i = 0; $i < 3; $i++) {
        makeApiRequest('POST', $url, [
            'identity' => $testUser['email'],
            'password' => 'WrongPassword123!',
        ]);
    }
    
    // Verify failed login attempts counter
    $userStmt = $db->prepare('SELECT failed_login_attempts FROM auth_users WHERE id = :id');
    $userStmt->execute([':id' => $testUser['id']]);
    $user = $userStmt->fetch();
    assertEqual(3, (int)$user['failed_login_attempts'], 'Failed login attempts should be 3');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 11: Account Auto-lock After 5 Failed Attempts
// ============================================================================
$testPassed = runTest('Test 11: Account auto-lock - after 5 failed attempts', function () use ($db) {
    // Create a test user
    $testUser = createTestUser($db, [
        'status' => 'active',
        'password' => 'ValidPassword123!',
    ]);
    
    $url = getTestApiUrl('auth/login.php');
    
    // Make 5 failed login attempts
    for ($i = 0; $i < 5; $i++) {
        makeApiRequest('POST', $url, [
            'identity' => $testUser['email'],
            'password' => 'WrongPassword123!',
        ]);
    }
    
    // Verify account is locked
    $userStmt = $db->prepare('SELECT failed_login_attempts, locked_until FROM auth_users WHERE id = :id');
    $userStmt->execute([':id' => $testUser['id']]);
    $user = $userStmt->fetch();
    assertEqual(5, (int)$user['failed_login_attempts'], 'Failed login attempts should be 5');
    assertTrue($user['locked_until'] !== null, 'Account should be locked');
    assertTrue(strtotime($user['locked_until']) > time(), 'Lock should be in the future');
    
    // Try to login with correct password - should still fail because account is locked
    $response = makeApiRequest('POST', $url, [
        'identity' => $testUser['email'],
        'password' => $testUser['password'],
    ]);
    assertResponseError($response, 423, 'temporarily locked', 'Login should fail for locked account even with correct password');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test 12: Failed Attempts Counter Reset on Successful Login
// ============================================================================
$testPassed = runTest('Test 12: Failed attempts reset - on successful login', function () use ($db) {
    // Create a test user
    $testUser = createTestUser($db, [
        'status' => 'active',
        'password' => 'ValidPassword123!',
    ]);
    
    $url = getTestApiUrl('auth/login.php');
    
    // Make 2 failed login attempts
    for ($i = 0; $i < 2; $i++) {
        makeApiRequest('POST', $url, [
            'identity' => $testUser['email'],
            'password' => 'WrongPassword123!',
        ]);
    }
    
    // Verify counter is at 2
    $userStmt = $db->prepare('SELECT failed_login_attempts FROM auth_users WHERE id = :id');
    $userStmt->execute([':id' => $testUser['id']]);
    $user = $userStmt->fetch();
    assertEqual(2, (int)$user['failed_login_attempts'], 'Failed login attempts should be 2');
    
    // Now login with correct password
    $response = makeApiRequest('POST', $url, [
        'identity' => $testUser['email'],
        'password' => $testUser['password'],
    ]);
    assertResponseSuccess($response, 'Login should succeed');
    
    // Verify counter is reset to 0
    $userStmt->execute([':id' => $testUser['id']]);
    $user = $userStmt->fetch();
    assertEqual(0, (int)$user['failed_login_attempts'], 'Failed login attempts should be reset to 0');
    
    // Clean up
    cleanupTestData($db, $testUser['id']);
});
$testPassed ? $passed++ : $failed++;

echo PHP_EOL;

// ============================================================================
// Test Summary
// ============================================================================
echo str_repeat('=', 80) . PHP_EOL;
echo "Test Summary:" . PHP_EOL;
echo "  Passed: {$passed}" . PHP_EOL;
echo "  Failed: {$failed}" . PHP_EOL;
echo "  Total:  " . ($passed + $failed) . PHP_EOL;
echo str_repeat('=', 80) . PHP_EOL;

// Exit with appropriate code
exit($failed > 0 ? 1 : 0);
