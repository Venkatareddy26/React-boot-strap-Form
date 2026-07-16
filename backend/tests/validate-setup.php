<?php
declare(strict_types=1);

/**
 * Validate Test Infrastructure Setup
 * 
 * This script validates that the test infrastructure is properly configured
 * and all required components are available.
 */

echo "ShopMart Test Infrastructure Validation" . PHP_EOL;
echo str_repeat('=', 80) . PHP_EOL . PHP_EOL;

$errors = [];
$warnings = [];
$success = [];

// Check 1: Required files exist
echo "Checking required files..." . PHP_EOL;
$requiredFiles = [
    __DIR__ . '/config.php' => 'Test configuration',
    __DIR__ . '/bootstrap.php' => 'Test bootstrap',
    __DIR__ . '/helpers/test-helpers.php' => 'Test helper functions',
    __DIR__ . '/README.md' => 'Test documentation',
];

foreach ($requiredFiles as $file => $description) {
    if (file_exists($file)) {
        $success[] = "✓ {$description} exists";
    } else {
        $errors[] = "✗ {$description} missing: {$file}";
    }
}

// Check 2: Required directories exist
echo "Checking required directories..." . PHP_EOL;
$requiredDirs = [
    __DIR__ . '/helpers' => 'Helpers directory',
    __DIR__ . '/integration' => 'Integration tests directory',
];

foreach ($requiredDirs as $dir => $description) {
    if (is_dir($dir)) {
        $success[] = "✓ {$description} exists";
    } else {
        $errors[] = "✗ {$description} missing: {$dir}";
    }
}

// Check 3: Load configuration
echo "Loading configuration..." . PHP_EOL;
try {
    require_once __DIR__ . '/config.php';
    $success[] = "✓ Configuration loaded successfully";
    
    // Check required constants
    $requiredConstants = [
        'TEST_DB_HOST', 'TEST_DB_NAME', 'TEST_DB_USER', 'TEST_DB_PASSWORD',
        'TEST_API_BASE_URL', 'TEST_JWT_SECRET', 'TEST_USER_PREFIX'
    ];
    
    foreach ($requiredConstants as $constant) {
        if (defined($constant)) {
            $success[] = "✓ Constant {$constant} defined";
        } else {
            $errors[] = "✗ Constant {$constant} not defined";
        }
    }
} catch (Throwable $e) {
    $errors[] = "✗ Failed to load configuration: " . $e->getMessage();
}

// Check 4: Load helper functions
echo "Loading helper functions..." . PHP_EOL;
try {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../config/auth.php';
    require_once __DIR__ . '/../api/auth/_bootstrap.php';
    require_once __DIR__ . '/helpers/test-helpers.php';
    $success[] = "✓ Helper functions loaded successfully";
    
    // Check required functions
    $requiredFunctions = [
        'createTestUser', 'loginAsUser', 'makeAuthRequest', 'makeApiRequest',
        'cleanupTestData', 'assertResponseSuccess', 'assertResponseError',
        'assertEqual', 'assertTrue', 'assertFalse', 'assertArrayHasKey',
        'runTest', 'reportTestResult', 'getTestDbConnection', 'getTestApiUrl'
    ];
    
    foreach ($requiredFunctions as $function) {
        if (function_exists($function)) {
            $success[] = "✓ Function {$function} available";
        } else {
            $errors[] = "✗ Function {$function} not found";
        }
    }
} catch (Throwable $e) {
    $errors[] = "✗ Failed to load helper functions: " . $e->getMessage();
}

// Check 5: Test database connection (optional - may not exist yet)
echo "Testing database connection..." . PHP_EOL;
try {
    $db = getTestDbConnection();
    if ($db) {
        $success[] = "✓ Test database connection successful";
        
        // Check if tables exist
        $requiredTables = ['auth_users', 'auth_sessions', 'auth_roles', 'auth_user_roles'];
        $existingTables = [];
        
        foreach ($requiredTables as $table) {
            $stmt = $db->query("SHOW TABLES LIKE '{$table}'");
            if ($stmt->rowCount() > 0) {
                $existingTables[] = $table;
            }
        }
        
        if (count($existingTables) === count($requiredTables)) {
            $success[] = "✓ All required database tables exist";
        } else {
            $missing = array_diff($requiredTables, $existingTables);
            $warnings[] = "⚠ Some database tables missing: " . implode(', ', $missing);
            $warnings[] = "  Run: mysql -u root -p " . TEST_DB_NAME . " < backend/database/auth-schema.sql";
        }
    } else {
        $warnings[] = "⚠ Test database not configured yet";
        $warnings[] = "  Create database: CREATE DATABASE `" . TEST_DB_NAME . "`;";
        $warnings[] = "  Import schema: mysql -u root -p " . TEST_DB_NAME . " < backend/database/auth-schema.sql";
    }
} catch (Throwable $e) {
    $warnings[] = "⚠ Database connection test failed: " . $e->getMessage();
}

// Output results
echo PHP_EOL . str_repeat('=', 80) . PHP_EOL;
echo "VALIDATION RESULTS" . PHP_EOL;
echo str_repeat('=', 80) . PHP_EOL . PHP_EOL;

if (!empty($success)) {
    echo "SUCCESS (" . count($success) . " checks passed):" . PHP_EOL;
    foreach ($success as $msg) {
        echo "  {$msg}" . PHP_EOL;
    }
    echo PHP_EOL;
}

if (!empty($warnings)) {
    echo "WARNINGS (" . count($warnings) . " warnings):" . PHP_EOL;
    foreach ($warnings as $msg) {
        echo "  {$msg}" . PHP_EOL;
    }
    echo PHP_EOL;
}

if (!empty($errors)) {
    echo "ERRORS (" . count($errors) . " errors):" . PHP_EOL;
    foreach ($errors as $msg) {
        echo "  {$msg}" . PHP_EOL;
    }
    echo PHP_EOL;
}

// Final status
if (empty($errors)) {
    if (empty($warnings)) {
        echo "✓ Test infrastructure is fully configured and ready!" . PHP_EOL;
        exit(0);
    } else {
        echo "⚠ Test infrastructure is configured with minor warnings." . PHP_EOL;
        exit(0);
    }
} else {
    echo "✗ Test infrastructure has errors that need to be fixed." . PHP_EOL;
    exit(1);
}
