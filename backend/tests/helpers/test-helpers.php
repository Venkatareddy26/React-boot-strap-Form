<?php
declare(strict_types=1);

/**
 * Test Helper Functions
 * 
 * Provides reusable utility functions for testing authentication endpoints.
 */

/**
 * Generate random test data
 * 
 * @param string $prefix Prefix for generated value
 * @return string Random string
 */
function randomTestString(string $prefix = ''): string {
    return $prefix . bin2hex(random_bytes(8));
}

/**
 * Create a test user in the database
 * 
 * @param PDO $db Database connection
 * @param array $userData Optional user data to override defaults
 * @return array Created user data including ID and credentials
 */
function createTestUser(PDO $db, array $userData = []): array {
    $username = $userData['username'] ?? randomTestString(TEST_USER_PREFIX . 'user_');
    $email = $userData['email'] ?? randomTestString(TEST_USER_PREFIX) . '@test.com';
    $password = $userData['password'] ?? 'TestPassword123!';
    $name = $userData['name'] ?? 'Test User ' . bin2hex(random_bytes(4));
    $mobile = $userData['mobile'] ?? '+1' . rand(2000000000, 9999999999);
    $status = $userData['status'] ?? 'active';
    
    $userId = authUuid();
    $passwordHash = authPasswordHash($password);
    
    $stmt = $db->prepare(
        'INSERT INTO auth_users (id, username, email, password_hash, name, mobile, status, email_verified_at) 
         VALUES (:id, :username, :email, :password_hash, :name, :mobile, :status, UTC_TIMESTAMP())'
    );
    
    $stmt->execute([
        ':id' => $userId,
        ':username' => $username,
        ':email' => $email,
        ':password_hash' => $passwordHash,
        ':name' => $name,
        ':mobile' => $mobile,
        ':status' => $status,
    ]);
    
    return [
        'id' => $userId,
        'username' => $username,
        'email' => $email,
        'password' => $password,
        'name' => $name,
        'mobile' => $mobile,
        'status' => $status,
    ];
}

/**
 * Login as a test user and return authentication tokens
 * 
 * @param string $identity Username, email, or mobile
 * @param string $password User password
 * @param bool $remember Whether to set remember_me flag
 * @return array|null Authentication response with tokens, or null on failure
 */
function loginAsUser(string $identity, string $password, bool $remember = false): ?array {
    $url = getTestApiUrl('auth/login.php');
    
    $response = makeApiRequest('POST', $url, [
        'identity' => $identity,
        'password' => $password,
        'remember' => $remember,
    ]);
    
    return $response['success'] ?? false ? $response : null;
}

/**
 * Make an authenticated API request
 * 
 * @param string $method HTTP method (GET, POST, PUT, DELETE)
 * @param string $url Full URL to endpoint
 * @param array|null $data Request body data
 * @param string|null $accessToken Access token for authentication
 * @param string|null $csrfToken CSRF token for state-changing requests
 * @param array $headers Additional headers
 * @return array Response data
 */
function makeAuthRequest(
    string $method,
    string $url,
    ?array $data = null,
    ?string $accessToken = null,
    ?string $csrfToken = null,
    array $headers = []
): array {
    $defaultHeaders = ['Content-Type: application/json'];
    
    if ($accessToken) {
        $defaultHeaders[] = "Authorization: Bearer {$accessToken}";
    }
    
    if ($csrfToken) {
        $defaultHeaders[] = "X-CSRF-Token: {$csrfToken}";
    }
    
    return makeApiRequest($method, $url, $data, array_merge($defaultHeaders, $headers));
}

/**
 * Make an API request
 * 
 * @param string $method HTTP method
 * @param string $url Full URL to endpoint
 * @param array|null $data Request body data
 * @param array $headers Request headers
 * @return array Response data
 */
function makeApiRequest(string $method, string $url, ?array $data = null, array $headers = []): array {
    $ch = curl_init();
    
    $defaultHeaders = ['Content-Type: application/json'];
    $allHeaders = array_merge($defaultHeaders, $headers);
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => TEST_REQUEST_TIMEOUT,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $allHeaders,
        CURLOPT_HEADER => true,
    ]);
    
    if ($data !== null && in_array(strtoupper($method), ['POST', 'PUT', 'PATCH'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    if ($error) {
        return [
            'success' => false,
            'error' => $error,
            'http_code' => $httpCode,
        ];
    }
    
    $headerString = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    
    $responseData = json_decode($body, true) ?? [];
    $responseData['http_code'] = $httpCode;
    
    // Extract cookies from headers
    if (preg_match_all('/^Set-Cookie:\s*([^;\r\n]+)/mi', $headerString, $matches)) {
        $responseData['cookies'] = $matches[1];
    }
    
    return $responseData;
}

/**
 * Clean up test data from the database
 * 
 * @param PDO $db Database connection
 * @param string|null $userId Specific user ID to clean up, or null to clean all test users
 * @return int Number of users deleted
 */
function cleanupTestData(PDO $db, ?string $userId = null): int {
    $db->beginTransaction();
    
    try {
        if ($userId !== null) {
            // Clean up specific user
            $where = 'id = :id';
            $params = [':id' => $userId];
        } else {
            // Clean up all test users (those with test prefix)
            $where = "username LIKE :prefix OR email LIKE :prefix";
            $params = [':prefix' => TEST_USER_PREFIX . '%'];
        }
        
        // Get user IDs to clean up
        $stmt = $db->prepare("SELECT id FROM auth_users WHERE {$where}");
        $stmt->execute($params);
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($userIds)) {
            $db->commit();
            return 0;
        }
        
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        
        // Delete related data
        $db->prepare("DELETE FROM auth_sessions WHERE user_id IN ({$placeholders})")->execute($userIds);
        $db->prepare("DELETE FROM auth_user_roles WHERE user_id IN ({$placeholders})")->execute($userIds);
        $db->prepare("DELETE FROM auth_password_resets WHERE user_id IN ({$placeholders})")->execute($userIds);
        $db->prepare("DELETE FROM auth_email_verifications WHERE user_id IN ({$placeholders})")->execute($userIds);
        $db->prepare("DELETE FROM auth_login_history WHERE user_id IN ({$placeholders})")->execute($userIds);
        $db->prepare("DELETE FROM auth_audit_logs WHERE actor_user_id IN ({$placeholders}) OR target_user_id IN ({$placeholders})")->execute(array_merge($userIds, $userIds));
        
        // Delete users
        $stmt = $db->prepare("DELETE FROM auth_users WHERE id IN ({$placeholders})");
        $stmt->execute($userIds);
        $count = $stmt->rowCount();
        
        $db->commit();
        return $count;
    } catch (PDOException $e) {
        $db->rollBack();
        error_log('Cleanup failed: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Assert that an API response indicates success
 * 
 * @param array $response API response data
 * @param string $message Optional assertion message
 * @return bool True if assertion passes
 * @throws AssertionError If assertion fails
 */
function assertResponseSuccess(array $response, string $message = ''): bool {
    $defaultMessage = $message ?: 'Expected successful response';
    
    if (!isset($response['success']) || $response['success'] !== true) {
        $errorDetails = isset($response['message']) ? " (Message: {$response['message']})" : '';
        $httpCode = isset($response['http_code']) ? " [HTTP {$response['http_code']}]" : '';
        throw new AssertionError("{$defaultMessage}{$errorDetails}{$httpCode}");
    }
    
    return true;
}

/**
 * Assert that an API response indicates an error
 * 
 * @param array $response API response data
 * @param int|null $expectedHttpCode Expected HTTP status code
 * @param string|null $expectedMessage Expected error message (partial match)
 * @param string $message Optional assertion message
 * @return bool True if assertion passes
 * @throws AssertionError If assertion fails
 */
function assertResponseError(
    array $response,
    ?int $expectedHttpCode = null,
    ?string $expectedMessage = null,
    string $message = ''
): bool {
    $defaultMessage = $message ?: 'Expected error response';
    
    if (!isset($response['success']) || $response['success'] !== false) {
        throw new AssertionError("{$defaultMessage}: Response indicates success when error was expected");
    }
    
    if ($expectedHttpCode !== null && ($response['http_code'] ?? 0) !== $expectedHttpCode) {
        $actualCode = $response['http_code'] ?? 'none';
        throw new AssertionError("{$defaultMessage}: Expected HTTP {$expectedHttpCode}, got {$actualCode}");
    }
    
    if ($expectedMessage !== null) {
        $actualMessage = $response['message'] ?? '';
        if (stripos($actualMessage, $expectedMessage) === false) {
            throw new AssertionError("{$defaultMessage}: Expected message containing '{$expectedMessage}', got '{$actualMessage}'");
        }
    }
    
    return true;
}

/**
 * Assert that two values are equal
 * 
 * @param mixed $expected Expected value
 * @param mixed $actual Actual value
 * @param string $message Optional assertion message
 * @return bool True if assertion passes
 * @throws AssertionError If assertion fails
 */
function assertEqual($expected, $actual, string $message = ''): bool {
    if ($expected !== $actual) {
        $defaultMessage = $message ?: 'Values are not equal';
        $expectedStr = is_scalar($expected) ? (string)$expected : json_encode($expected);
        $actualStr = is_scalar($actual) ? (string)$actual : json_encode($actual);
        throw new AssertionError("{$defaultMessage}: Expected {$expectedStr}, got {$actualStr}");
    }
    
    return true;
}

/**
 * Assert that a value is true
 * 
 * @param mixed $value Value to check
 * @param string $message Optional assertion message
 * @return bool True if assertion passes
 * @throws AssertionError If assertion fails
 */
function assertTrue($value, string $message = ''): bool {
    if ($value !== true) {
        $defaultMessage = $message ?: 'Value is not true';
        throw new AssertionError($defaultMessage);
    }
    
    return true;
}

/**
 * Assert that a value is false
 * 
 * @param mixed $value Value to check
 * @param string $message Optional assertion message
 * @return bool True if assertion passes
 * @throws AssertionError If assertion fails
 */
function assertFalse($value, string $message = ''): bool {
    if ($value !== false) {
        $defaultMessage = $message ?: 'Value is not false';
        throw new AssertionError($defaultMessage);
    }
    
    return true;
}

/**
 * Assert that an array has a specific key
 * 
 * @param string|int $key Key to check for
 * @param array $array Array to check
 * @param string $message Optional assertion message
 * @return bool True if assertion passes
 * @throws AssertionError If assertion fails
 */
function assertArrayHasKey($key, array $array, string $message = ''): bool {
    if (!array_key_exists($key, $array)) {
        $defaultMessage = $message ?: "Array does not have key '{$key}'";
        throw new AssertionError($defaultMessage);
    }
    
    return true;
}

/**
 * Output test result
 * 
 * @param string $testName Name of the test
 * @param bool $passed Whether the test passed
 * @param string $message Optional message
 */
function reportTestResult(string $testName, bool $passed, string $message = ''): void {
    $status = $passed ? '✓ PASS' : '✗ FAIL';
    $output = "[{$status}] {$testName}";
    
    if ($message) {
        $output .= ": {$message}";
    }
    
    echo $output . PHP_EOL;
}

/**
 * Run a test function with error handling
 * 
 * @param string $testName Name of the test
 * @param callable $testFunction Test function to execute
 * @return bool True if test passed, false otherwise
 */
function runTest(string $testName, callable $testFunction): bool {
    try {
        $testFunction();
        reportTestResult($testName, true);
        return true;
    } catch (AssertionError $e) {
        reportTestResult($testName, false, $e->getMessage());
        if (TEST_DEBUG) {
            echo "  Stack trace: " . $e->getTraceAsString() . PHP_EOL;
        }
        return false;
    } catch (Throwable $e) {
        reportTestResult($testName, false, "Exception: " . $e->getMessage());
        if (TEST_DEBUG) {
            echo "  Stack trace: " . $e->getTraceAsString() . PHP_EOL;
        }
        return false;
    }
}
