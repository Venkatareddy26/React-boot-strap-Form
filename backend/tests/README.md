# ShopMart Authentication Testing Infrastructure

This directory contains the comprehensive testing infrastructure for ShopMart's PHP authentication system.

## Directory Structure

```
backend/tests/
├── README.md                         # This file - testing documentation
├── bootstrap.php                     # Test environment initialization
├── config.php                        # Test configuration and database setup
├── verify-schema-integrity.php       # Database schema verification test
├── SCHEMA_INTEGRITY_TEST.md          # Schema test documentation
├── helpers/
│   └── test-helpers.php              # Reusable test helper functions
└── integration/                      # Integration test scripts (to be created)
```

## Setup Instructions

### Prerequisites

1. **PHP 8.0 or higher** with required extensions:
   - PDO
   - pdo_mysql
   - curl
   - mbstring

2. **MySQL/MariaDB** database server

3. **Test Database**: Create a separate test database
   ```sql
   CREATE DATABASE `react-bootstrap-form-backend-test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. **Apply Schema**: Run the authentication schema on the test database
   ```bash
   mysql -u root -p react-bootstrap-form-backend-test < backend/database/auth-schema.sql
   ```

### Configuration

The test environment can be configured using environment variables or by modifying `config.php`:

#### Environment Variables

```bash
# Database configuration
export TEST_DB_HOST=localhost
export TEST_DB_NAME=react-bootstrap-form-backend-test
export TEST_DB_USER=root
export TEST_DB_PASSWORD=

# API configuration
export TEST_API_BASE_URL=http://localhost/backend/api
export TEST_FRONTEND_URL=http://localhost:5173

# JWT configuration
export TEST_JWT_SECRET=test-secret-key-minimum-32-characters-long-for-security
export TEST_JWT_ISSUER=shopmart-api
export TEST_JWT_AUDIENCE=shopmart-web

# Test output
export TEST_VERBOSE=true
export TEST_DEBUG=false
```

## Test Helper Functions

The `helpers/test-helpers.php` file provides reusable functions for all endpoint tests:

### User Management

- **`createTestUser(PDO $db, array $userData = [])`**: Create a test user with random or specified data
  ```php
  $user = createTestUser($db);
  $user = createTestUser($db, ['email' => 'custom@test.com', 'password' => 'Custom123!']);
  ```

- **`loginAsUser(string $identity, string $password, bool $remember = false)`**: Login and return tokens
  ```php
  $response = loginAsUser($user['email'], $user['password']);
  $accessToken = $response['data']['accessToken'];
  ```

- **`cleanupTestData(PDO $db, ?string $userId = null)`**: Clean up test users and related data
  ```php
  cleanupTestData($db); // Clean all test users
  cleanupTestData($db, $userId); // Clean specific user
  ```

### API Requests

- **`makeAuthRequest(...)`**: Make authenticated API requests with tokens
  ```php
  $response = makeAuthRequest(
      'GET',
      getTestApiUrl('auth/me.php'),
      null,
      $accessToken,
      $csrfToken
  );
  ```

- **`makeApiRequest(...)`**: Make general API requests
  ```php
  $response = makeApiRequest('POST', getTestApiUrl('auth/register.php'), [
      'username' => 'newuser',
      'email' => 'user@test.com',
      'password' => 'Password123!',
  ]);
  ```

### Assertions

- **`assertResponseSuccess(array $response, string $message = '')`**: Assert successful response
- **`assertResponseError(array $response, ?int $expectedHttpCode, ?string $expectedMessage, string $message = '')`**: Assert error response
- **`assertEqual($expected, $actual, string $message = '')`**: Assert equality
- **`assertTrue($value, string $message = '')`**: Assert true
- **`assertFalse($value, string $message = '')`**: Assert false
- **`assertArrayHasKey($key, array $array, string $message = '')`**: Assert array has key

### Test Execution

- **`runTest(string $testName, callable $testFunction)`**: Run a test with error handling
  ```php
  runTest('User Registration', function() use ($db) {
      $response = makeApiRequest('POST', getTestApiUrl('auth/register.php'), [
          'username' => 'testuser',
          'email' => 'test@example.com',
          'password' => 'TestPassword123!',
      ]);
      assertResponseSuccess($response);
      assertArrayHasKey('user', $response['data']);
  });
  ```

- **`reportTestResult(string $testName, bool $passed, string $message = '')`**: Output test results

## Writing Integration Tests

Create integration test scripts in the `integration/` directory. Each test should:

1. Include the bootstrap file
2. Use test helper functions
3. Clean up test data after execution

### Example Test Structure

```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// Get database connection
$db = getTestDbConnection();

// Track test results
$passed = 0;
$failed = 0;

// Test 1: User Registration
if (runTest('User registration with valid data', function() use ($db) {
    $testEmail = randomTestString(TEST_USER_PREFIX) . '@test.com';
    
    $response = makeApiRequest('POST', getTestApiUrl('auth/register.php'), [
        'username' => randomTestString(TEST_USER_PREFIX . 'user_'),
        'email' => $testEmail,
        'password' => 'TestPassword123!',
        'name' => 'Test User',
        'mobile' => '+12025551234',
    ]);
    
    assertResponseSuccess($response);
    assertArrayHasKey('accessToken', $response['data']);
    
    // Cleanup
    cleanupTestData($db);
})) {
    $passed++;
} else {
    $failed++;
}

// Output summary
echo PHP_EOL . "Tests: {$passed} passed, {$failed} failed" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
```

## Running Tests

### Run Individual Test

```bash
php backend/tests/integration/test-login.php
```

### Run With Verbose Output

```bash
TEST_VERBOSE=true php backend/tests/integration/test-login.php
```

### Run With Debug Mode

```bash
TEST_DEBUG=true php backend/tests/integration/test-login.php
```

## Best Practices

1. **Isolation**: Each test should be independent and not rely on other tests
2. **Cleanup**: Always clean up test data after execution
3. **Naming**: Use descriptive test names that explain what is being tested
4. **Assertions**: Use appropriate assertion functions for clear error messages
5. **Test Data**: Use the `TEST_USER_PREFIX` constant for all test users to enable easy cleanup
6. **Database**: Always use the test database, never run tests against production data

## Troubleshooting

### Database Connection Issues

```php
// Check database connection
$db = getTestDbConnection();
if (!$db) {
    echo "Failed to connect to test database" . PHP_EOL;
    exit(1);
}
```

### API Endpoint Issues

```php
// Verify API base URL is correct
echo "Testing API: " . getTestApiUrl('auth/login.php') . PHP_EOL;
```

### Environment Variables

```php
// Check if environment is properly configured
echo "JWT Secret: " . (TEST_JWT_SECRET ? 'Set' : 'Not set') . PHP_EOL;
echo "Database: " . TEST_DB_NAME . PHP_EOL;
```

## Endpoints to Test

The authentication system includes 10 endpoints that need testing:

1. **POST /auth/register.php** - User registration
2. **POST /auth/login.php** - User login
3. **POST /auth/logout.php** - User logout
4. **POST /auth/refresh.php** - Token refresh
5. **GET /auth/me.php** - Get current user profile
6. **POST /auth/change-password.php** - Change password
7. **POST /auth/forgot-password.php** - Request password reset
8. **POST /auth/reset-password.php** - Reset password with token
9. **POST /auth/verify-email.php** - Verify email address
10. **GET /auth/sessions.php** - List user sessions

## License

This testing infrastructure is part of the ShopMart authentication system.
