<?php
declare(strict_types=1);

/**
 * Test Bootstrap
 * 
 * Initializes the test environment by loading dependencies,
 * setting up configuration, and preparing error handling.
 */

// Load test configuration
require_once __DIR__ . '/config.php';

// Load application dependencies
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../api/auth/_bootstrap.php';

// Load test helpers
require_once __DIR__ . '/helpers/test-helpers.php';

// Set test environment variables
setTestEnvironment();

// Configure error reporting for tests
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/test-errors.log');

// Set default timezone
date_default_timezone_set('UTC');

// Custom error handler for tests
set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    $errorType = match ($errno) {
        E_ERROR, E_USER_ERROR => 'ERROR',
        E_WARNING, E_USER_WARNING => 'WARNING',
        E_NOTICE, E_USER_NOTICE => 'NOTICE',
        E_DEPRECATED, E_USER_DEPRECATED => 'DEPRECATED',
        default => 'UNKNOWN',
    };
    
    $message = "[{$errorType}] {$errstr} in {$errfile} on line {$errline}";
    error_log($message);
    
    if (TEST_VERBOSE) {
        echo $message . PHP_EOL;
    }
    
    return true;
});

// Custom exception handler for tests
set_exception_handler(function (Throwable $exception) {
    $message = sprintf(
        "[EXCEPTION] %s: %s in %s on line %d\nStack trace:\n%s",
        get_class($exception),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );
    
    error_log($message);
    
    if (TEST_VERBOSE) {
        echo $message . PHP_EOL;
    }
    
    exit(1);
});

// Verify test database is available
if (!isTestDatabaseAvailable()) {
    echo "ERROR: Test database is not available or not properly configured." . PHP_EOL;
    echo "Please ensure the test database exists and has the required schema." . PHP_EOL;
    exit(1);
}

// Output test initialization message
if (TEST_VERBOSE) {
    echo "Test environment initialized successfully." . PHP_EOL;
    echo "Database: " . TEST_DB_NAME . PHP_EOL;
    echo "API Base URL: " . TEST_API_BASE_URL . PHP_EOL;
    echo str_repeat('-', 80) . PHP_EOL;
}

// Register shutdown function for cleanup
register_shutdown_function(function () {
    if (TEST_VERBOSE) {
        echo str_repeat('-', 80) . PHP_EOL;
        echo "Test execution completed." . PHP_EOL;
    }
});
