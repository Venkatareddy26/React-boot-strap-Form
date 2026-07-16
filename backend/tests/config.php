<?php
declare(strict_types=1);

/**
 * Test Configuration
 * 
 * Provides test-specific configuration settings for database connection,
 * API endpoints, and test environment setup.
 */

// Test database configuration
define('TEST_DB_HOST', getenv('TEST_DB_HOST') ?: 'localhost');
define('TEST_DB_NAME', getenv('TEST_DB_NAME') ?: 'react-bootstrap-form-backend-test');
define('TEST_DB_USER', getenv('TEST_DB_USER') ?: 'root');
define('TEST_DB_PASSWORD', getenv('TEST_DB_PASSWORD') ?: '');

// Test API configuration
define('TEST_API_BASE_URL', getenv('TEST_API_BASE_URL') ?: 'http://localhost/backend/api');
define('TEST_FRONTEND_URL', getenv('TEST_FRONTEND_URL') ?: 'http://localhost:5173');

// Test environment settings
define('TEST_JWT_SECRET', getenv('TEST_JWT_SECRET') ?: 'test-secret-key-minimum-32-characters-long-for-security');
define('TEST_JWT_ISSUER', getenv('TEST_JWT_ISSUER') ?: 'shopmart-api');
define('TEST_JWT_AUDIENCE', getenv('TEST_JWT_AUDIENCE') ?: 'shopmart-web');

// Test user prefix to identify test data
define('TEST_USER_PREFIX', 'test_');

// Test timeouts and limits
define('TEST_REQUEST_TIMEOUT', 30); // seconds
define('TEST_MAX_RETRIES', 3);

// Test output settings
define('TEST_VERBOSE', getenv('TEST_VERBOSE') === 'true');
define('TEST_DEBUG', getenv('TEST_DEBUG') === 'true');

/**
 * Get test database connection
 * 
 * @return PDO|null Database connection or null on failure
 */
function getTestDbConnection(): ?PDO {
    try {
        $pdo = new PDO(
            "mysql:host=" . TEST_DB_HOST . ";dbname=" . TEST_DB_NAME . ";charset=utf8mb4",
            TEST_DB_USER,
            TEST_DB_PASSWORD,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        error_log('Test database connection failed: ' . $e->getMessage());
        return null;
    }
}

/**
 * Set test environment variables
 */
function setTestEnvironment(): void {
    putenv('APP_ENV=testing');
    putenv('DB_HOST=' . TEST_DB_HOST);
    putenv('DB_NAME=' . TEST_DB_NAME);
    putenv('DB_USER=' . TEST_DB_USER);
    putenv('DB_PASSWORD=' . TEST_DB_PASSWORD);
    putenv('JWT_SECRET=' . TEST_JWT_SECRET);
    putenv('JWT_ISSUER=' . TEST_JWT_ISSUER);
    putenv('JWT_AUDIENCE=' . TEST_JWT_AUDIENCE);
    putenv('APP_FRONTEND_URL=' . TEST_FRONTEND_URL);
    putenv('CORS_ALLOWED_ORIGINS=http://localhost:5173');
    putenv('TRUST_PROXY=false');
}

/**
 * Check if test database is available
 * 
 * @return bool True if database is available, false otherwise
 */
function isTestDatabaseAvailable(): bool {
    $db = getTestDbConnection();
    if (!$db) {
        return false;
    }
    
    try {
        // Check if required tables exist
        $tables = ['auth_users', 'auth_sessions', 'auth_roles', 'auth_user_roles'];
        foreach ($tables as $table) {
            $stmt = $db->query("SHOW TABLES LIKE '{$table}'");
            if ($stmt->rowCount() === 0) {
                error_log("Test database missing required table: {$table}");
                return false;
            }
        }
        return true;
    } catch (PDOException $e) {
        error_log('Test database check failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get test API endpoint URL
 * 
 * @param string $endpoint Endpoint path (e.g., 'auth/login.php')
 * @return string Full URL to endpoint
 */
function getTestApiUrl(string $endpoint): string {
    return TEST_API_BASE_URL . '/' . ltrim($endpoint, '/');
}
