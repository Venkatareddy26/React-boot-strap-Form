<?php
declare(strict_types=1);

/**
 * Authentication Schema Migration Script
 * 
 * This script migrates the authentication schema (auth-schema.sql) to the database.
 * It can be run multiple times safely due to CREATE TABLE IF NOT EXISTS statements.
 * 
 * Usage: php backend/migrate-auth-schema.php
 */

require_once __DIR__ . '/config/database.php';

echo "ShopMart Authentication Schema Migration" . PHP_EOL;
echo str_repeat('=', 80) . PHP_EOL . PHP_EOL;

// Get database connection
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo "✗ ERROR: Could not connect to database" . PHP_EOL;
    echo "Please check your database configuration in backend/config/database.php" . PHP_EOL;
    exit(1);
}

echo "✓ Connected to database successfully" . PHP_EOL;
echo "Database: " . $database->getDatabaseName() . PHP_EOL;
echo "Host: " . $database->getHost() . PHP_EOL;
echo PHP_EOL;

// Read schema file
$schemaFile = __DIR__ . '/database/auth-schema.sql';

if (!file_exists($schemaFile)) {
    echo "✗ ERROR: Schema file not found: {$schemaFile}" . PHP_EOL;
    exit(1);
}

echo "✓ Found schema file: {$schemaFile}" . PHP_EOL;

$schema = file_get_contents($schemaFile);

if ($schema === false) {
    echo "✗ ERROR: Could not read schema file" . PHP_EOL;
    exit(1);
}

echo "✓ Schema file loaded (" . strlen($schema) . " bytes)" . PHP_EOL;
echo PHP_EOL;

// Remove SQL comments before splitting
$schemaLines = explode("\n", $schema);
$cleanedLines = array_filter($schemaLines, function($line) {
    $trimmed = trim($line);
    // Skip empty lines and comment-only lines
    return !empty($trimmed) && !preg_match('/^--/', $trimmed);
});
$cleanedSchema = implode("\n", $cleanedLines);

// Split SQL statements by semicolon
$statements = array_filter(
    array_map('trim', explode(';', $cleanedSchema)),
    fn($stmt) => !empty($stmt)
);

echo "Found " . count($statements) . " SQL statements to execute" . PHP_EOL;
echo str_repeat('-', 80) . PHP_EOL . PHP_EOL;

$executed = 0;
$failed = 0;
$errors = [];

foreach ($statements as $index => $statement) {
    $number = $index + 1;
    
    // Extract operation type (CREATE TABLE, INSERT, etc.)
    preg_match('/^(CREATE TABLE|INSERT|ALTER TABLE|CREATE INDEX)/i', $statement, $matches);
    $operation = $matches[1] ?? 'SQL';
    
    // Extract table/entity name
    if (preg_match('/(?:TABLE|INTO)\s+(?:IF NOT EXISTS\s+)?`?(\w+)`?/i', $statement, $matches)) {
        $entity = $matches[1];
    } else {
        $entity = 'unknown';
    }
    
    try {
        $db->exec($statement);
        $executed++;
        echo "✓ [{$number}] {$operation} {$entity}" . PHP_EOL;
    } catch (PDOException $e) {
        $failed++;
        $errorMsg = $e->getMessage();
        echo "✗ [{$number}] {$operation} {$entity}: {$errorMsg}" . PHP_EOL;
        $errors[] = [
            'number' => $number,
            'operation' => $operation,
            'entity' => $entity,
            'error' => $errorMsg,
        ];
    }
}

// Summary
echo PHP_EOL . str_repeat('=', 80) . PHP_EOL;
echo "MIGRATION SUMMARY" . PHP_EOL;
echo str_repeat('=', 80) . PHP_EOL . PHP_EOL;

echo "Total Statements: " . count($statements) . PHP_EOL;
echo "✓ Executed Successfully: {$executed}" . PHP_EOL;
echo "✗ Failed: {$failed}" . PHP_EOL;
echo PHP_EOL;

if ($failed > 0) {
    echo "ERRORS:" . PHP_EOL;
    echo str_repeat('-', 80) . PHP_EOL;
    foreach ($errors as $error) {
        echo "[{$error['number']}] {$error['operation']} {$error['entity']}" . PHP_EOL;
        echo "    Error: {$error['error']}" . PHP_EOL;
    }
    echo PHP_EOL;
}

// Verify tables exist
echo "Verifying authentication tables..." . PHP_EOL;
echo str_repeat('-', 80) . PHP_EOL;

$requiredTables = [
    'auth_users',
    'auth_roles',
    'auth_user_roles',
    'auth_sessions',
    'auth_login_history',
    'auth_audit_logs',
    'auth_password_reset_tokens',
    'auth_email_verification_tokens',
    'auth_otps',
    'auth_rate_limits',
];

$existingTables = [];
$missingTables = [];

foreach ($requiredTables as $table) {
    try {
        $stmt = $db->query("SHOW TABLES LIKE '{$table}'");
        if ($stmt->rowCount() > 0) {
            $existingTables[] = $table;
            echo "✓ {$table}" . PHP_EOL;
        } else {
            $missingTables[] = $table;
            echo "✗ {$table} (missing)" . PHP_EOL;
        }
    } catch (PDOException $e) {
        $missingTables[] = $table;
        echo "✗ {$table} (error: {$e->getMessage()})" . PHP_EOL;
    }
}

echo PHP_EOL;

// Verify roles exist
echo "Verifying default roles..." . PHP_EOL;
echo str_repeat('-', 80) . PHP_EOL;

try {
    $stmt = $db->query("SELECT name FROM auth_roles ORDER BY name");
    $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $expectedRoles = ['Super Admin', 'Admin', 'Manager', 'Seller', 'Customer'];
    
    foreach ($expectedRoles as $role) {
        if (in_array($role, $roles)) {
            echo "✓ {$role}" . PHP_EOL;
        } else {
            echo "✗ {$role} (missing)" . PHP_EOL;
        }
    }
    
    echo PHP_EOL;
    echo "Total roles in database: " . count($roles) . PHP_EOL;
} catch (PDOException $e) {
    echo "✗ Could not verify roles: " . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL . str_repeat('=', 80) . PHP_EOL;

// Final status
if (empty($missingTables) && $failed === 0) {
    echo "✓ SUCCESS: Authentication schema migration completed successfully!" . PHP_EOL;
    echo "All tables and default roles are in place." . PHP_EOL;
    echo PHP_EOL;
    echo "Next steps:" . PHP_EOL;
    echo "1. Set up environment variables (JWT_SECRET, etc.)" . PHP_EOL;
    echo "2. Test authentication endpoints" . PHP_EOL;
    echo "3. Create your first admin user" . PHP_EOL;
    exit(0);
} else {
    echo "⚠ WARNING: Migration completed with issues" . PHP_EOL;
    if (!empty($missingTables)) {
        echo "Missing tables: " . implode(', ', $missingTables) . PHP_EOL;
    }
    if ($failed > 0) {
        echo "Failed statements: {$failed}" . PHP_EOL;
    }
    echo PHP_EOL;
    echo "Please review the errors above and fix any issues." . PHP_EOL;
    exit(1);
}
