<?php
declare(strict_types=1);

/**
 * Example Integration Test
 * 
 * This is a simple example test to demonstrate the testing infrastructure.
 * It shows how to use the test helpers and assertion functions.
 */

require_once __DIR__ . '/../bootstrap.php';

echo "Running example integration test..." . PHP_EOL;
echo str_repeat('=', 80) . PHP_EOL;

// Get database connection
$db = getTestDbConnection();

// Track test results
$passed = 0;
$failed = 0;

// Test 1: Database connection
if (runTest('Database connection', function() use ($db) {
    assertTrue($db !== null, 'Database connection should not be null');
    assertTrue($db instanceof PDO, 'Database connection should be PDO instance');
})) {
    $passed++;
} else {
    $failed++;
}

// Test 2: Create test user
if (runTest('Create test user', function() use ($db) {
    $user = createTestUser($db);
    
    assertArrayHasKey('id', $user, 'User should have an ID');
    assertArrayHasKey('username', $user, 'User should have a username');
    assertArrayHasKey('email', $user, 'User should have an email');
    assertArrayHasKey('password', $user, 'User should have a password');
    
    // Cleanup
    cleanupTestData($db, $user['id']);
})) {
    $passed++;
} else {
    $failed++;
}

// Test 3: Test configuration
if (runTest('Test configuration values', function() {
    assertTrue(defined('TEST_DB_NAME'), 'TEST_DB_NAME should be defined');
    assertTrue(defined('TEST_API_BASE_URL'), 'TEST_API_BASE_URL should be defined');
    assertTrue(defined('TEST_USER_PREFIX'), 'TEST_USER_PREFIX should be defined');
    
    assertEqual('test_', TEST_USER_PREFIX, 'TEST_USER_PREFIX should be "test_"');
})) {
    $passed++;
} else {
    $failed++;
}

// Test 4: Helper functions exist
if (runTest('Helper functions are available', function() {
    assertTrue(function_exists('createTestUser'), 'createTestUser function should exist');
    assertTrue(function_exists('loginAsUser'), 'loginAsUser function should exist');
    assertTrue(function_exists('makeAuthRequest'), 'makeAuthRequest function should exist');
    assertTrue(function_exists('cleanupTestData'), 'cleanupTestData function should exist');
    assertTrue(function_exists('assertResponseSuccess'), 'assertResponseSuccess function should exist');
    assertTrue(function_exists('assertResponseError'), 'assertResponseError function should exist');
})) {
    $passed++;
} else {
    $failed++;
}

// Output summary
echo str_repeat('=', 80) . PHP_EOL;
echo "Test Summary: {$passed} passed, {$failed} failed" . PHP_EOL;

exit($failed > 0 ? 1 : 0);
