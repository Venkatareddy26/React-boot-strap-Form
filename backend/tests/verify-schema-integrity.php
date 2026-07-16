<?php
declare(strict_types=1);

/**
 * Database Schema Integrity Verification Test
 * 
 * Verifies:
 * - All auth tables exist
 * - Foreign key constraints (CASCADE DELETE, RESTRICT UPDATE)
 * - Indexes created on appropriate columns
 * - Default roles inserted (Super Admin, Admin, Manager, Seller, Customer)
 * - UUID generation uniqueness
 * 
 * Requirements: 5.1-5.5
 * 
 * Usage: php backend/tests/verify-schema-integrity.php
 */

// Load database configuration
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/auth/_bootstrap.php';

echo "Database Schema Integrity Verification" . PHP_EOL;
echo str_repeat('=', 80) . PHP_EOL . PHP_EOL;

// Get database connection
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo "✗ ERROR: Could not connect to database" . PHP_EOL;
    echo "Please check your database configuration" . PHP_EOL;
    exit(1);
}

echo "✓ Connected to database: " . $database->getDatabaseName() . PHP_EOL;
echo "  Host: " . $database->getHost() . PHP_EOL;
echo PHP_EOL;
$testsPassed = 0;
$testsFailed = 0;

/**
 * Test 1: Verify all auth tables exist
 */
echo "Test 1: Verify all auth tables exist" . PHP_EOL;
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

$missingTables = [];

foreach ($requiredTables as $table) {
    try {
        $stmt = $db->query("SHOW TABLES LIKE '{$table}'");
        if ($stmt->rowCount() > 0) {
            echo "  ✓ Table '{$table}' exists" . PHP_EOL;
        } else {
            $missingTables[] = $table;
            echo "  ✗ Table '{$table}' MISSING" . PHP_EOL;
        }
    } catch (PDOException $e) {
        $missingTables[] = $table;
        echo "  ✗ Error checking table '{$table}': {$e->getMessage()}" . PHP_EOL;
    }
}

if (empty($missingTables)) {
    echo PHP_EOL . "✓ PASS: All " . count($requiredTables) . " auth tables exist" . PHP_EOL;
    $testsPassed++;
} else {
    echo PHP_EOL . "✗ FAIL: Missing tables: " . implode(', ', $missingTables) . PHP_EOL;
    $testsFailed++;
}

echo PHP_EOL;

/**
 * Test 2: Verify foreign key constraints
 */
echo "Test 2: Verify foreign key constraints" . PHP_EOL;
echo str_repeat('-', 80) . PHP_EOL;

$expectedForeignKeys = [
    'auth_user_roles' => [
        ['constraint' => 'fk_auth_user_roles_user', 'column' => 'user_id', 'ref_table' => 'auth_users', 'ref_column' => 'id', 'delete' => 'CASCADE', 'update' => 'RESTRICT'],
        ['constraint' => 'fk_auth_user_roles_role', 'column' => 'role_id', 'ref_table' => 'auth_roles', 'ref_column' => 'id', 'delete' => 'CASCADE', 'update' => 'RESTRICT'],
    ],
    'auth_sessions' => [
        ['constraint' => 'fk_auth_sessions_user', 'column' => 'user_id', 'ref_table' => 'auth_users', 'ref_column' => 'id', 'delete' => 'CASCADE', 'update' => 'RESTRICT'],
    ],
    'auth_login_history' => [
        ['constraint' => 'fk_auth_login_history_user', 'column' => 'user_id', 'ref_table' => 'auth_users', 'ref_column' => 'id', 'delete' => 'SET NULL', 'update' => 'RESTRICT'],
    ],
    'auth_password_reset_tokens' => [
        ['constraint' => 'fk_auth_reset_user', 'column' => 'user_id', 'ref_table' => 'auth_users', 'ref_column' => 'id', 'delete' => 'CASCADE', 'update' => 'RESTRICT'],
    ],
    'auth_email_verification_tokens' => [
        ['constraint' => 'fk_auth_verify_user', 'column' => 'user_id', 'ref_table' => 'auth_users', 'ref_column' => 'id', 'delete' => 'CASCADE', 'update' => 'RESTRICT'],
    ],
    'auth_otps' => [
        ['constraint' => 'fk_auth_otp_user', 'column' => 'user_id', 'ref_table' => 'auth_users', 'ref_column' => 'id', 'delete' => 'CASCADE', 'update' => 'RESTRICT'],
    ],
];

$fkTestsPassed = 0;
$fkTestsFailed = 0;

foreach ($expectedForeignKeys as $tableName => $foreignKeys) {
    echo PHP_EOL . "Checking table: {$tableName}" . PHP_EOL;
    
    // Get actual foreign keys from information_schema
    $stmt = $db->prepare("
        SELECT 
            kcu.CONSTRAINT_NAME as constraint_name,
            kcu.COLUMN_NAME as column_name,
            kcu.REFERENCED_TABLE_NAME as referenced_table,
            kcu.REFERENCED_COLUMN_NAME as referenced_column,
            rc.DELETE_RULE as delete_rule,
            rc.UPDATE_RULE as update_rule
        FROM information_schema.KEY_COLUMN_USAGE kcu
        JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
            ON kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
            AND kcu.TABLE_SCHEMA = rc.CONSTRAINT_SCHEMA
        WHERE kcu.TABLE_SCHEMA = DATABASE()
        AND kcu.TABLE_NAME = :table
        AND kcu.REFERENCED_TABLE_NAME IS NOT NULL
    ");
    $stmt->execute([':table' => $tableName]);
    $actualFKs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Create a map for easy lookup
    $actualFKMap = [];
    foreach ($actualFKs as $fk) {
        $actualFKMap[$fk['constraint_name']] = $fk;
    }
    
    foreach ($foreignKeys as $expectedFK) {
        $constraintName = $expectedFK['constraint'];
        
        if (isset($actualFKMap[$constraintName])) {
            $actualFK = $actualFKMap[$constraintName];
            
            $errors = [];
            
            // Check column
            if ($actualFK['column_name'] !== $expectedFK['column']) {
                $errors[] = "column mismatch (expected: {$expectedFK['column']}, got: {$actualFK['column_name']})";
            }
            
            // Check referenced table
            if ($actualFK['referenced_table'] !== $expectedFK['ref_table']) {
                $errors[] = "referenced table mismatch (expected: {$expectedFK['ref_table']}, got: {$actualFK['referenced_table']})";
            }
            
            // Check referenced column
            if ($actualFK['referenced_column'] !== $expectedFK['ref_column']) {
                $errors[] = "referenced column mismatch (expected: {$expectedFK['ref_column']}, got: {$actualFK['referenced_column']})";
            }
            
            // Check delete rule
            if ($actualFK['delete_rule'] !== $expectedFK['delete']) {
                $errors[] = "DELETE rule mismatch (expected: {$expectedFK['delete']}, got: {$actualFK['delete_rule']})";
            }
            
            // Check update rule
            if ($actualFK['update_rule'] !== $expectedFK['update']) {
                $errors[] = "UPDATE rule mismatch (expected: {$expectedFK['update']}, got: {$actualFK['update_rule']})";
            }
            
            if (empty($errors)) {
                echo "  ✓ FK '{$constraintName}' is correct (DELETE {$expectedFK['delete']}, UPDATE {$expectedFK['update']})" . PHP_EOL;
                $fkTestsPassed++;
            } else {
                echo "  ✗ FK '{$constraintName}' has issues: " . implode(', ', $errors) . PHP_EOL;
                $fkTestsFailed++;
            }
        } else {
            echo "  ✗ FK '{$constraintName}' is MISSING" . PHP_EOL;
            $fkTestsFailed++;
        }
    }
}

echo PHP_EOL;
if ($fkTestsFailed === 0) {
    echo "✓ PASS: All foreign key constraints are correctly configured" . PHP_EOL;
    $testsPassed++;
} else {
    echo "✗ FAIL: {$fkTestsFailed} foreign key constraint(s) failed verification" . PHP_EOL;
    $testsFailed++;
}

echo PHP_EOL;

/**
 * Test 3: Verify indexes created on appropriate columns
 */
echo "Test 3: Verify indexes created on appropriate columns" . PHP_EOL;
echo str_repeat('-', 80) . PHP_EOL;

$expectedIndexes = [
    'auth_users' => [
        'idx_auth_users_status' => ['status'],
        'idx_auth_users_deleted' => ['deleted_at'],
    ],
    'auth_sessions' => [
        'idx_auth_sessions_user_active' => ['user_id', 'revoked_at', 'expires_at'],
        'idx_auth_sessions_activity' => ['last_activity_at'],
    ],
    'auth_login_history' => [
        'idx_auth_login_history_user_date' => ['user_id', 'created_at'],
        'idx_auth_login_history_ip_date' => ['ip_address', 'created_at'],
    ],
    'auth_audit_logs' => [
        'idx_auth_audit_actor_date' => ['actor_user_id', 'created_at'],
        'idx_auth_audit_target_date' => ['target_user_id', 'created_at'],
        'idx_auth_audit_event_date' => ['event_type', 'created_at'],
    ],
    'auth_password_reset_tokens' => [
        'idx_auth_reset_user_expiry' => ['user_id', 'expires_at'],
    ],
    'auth_email_verification_tokens' => [
        'idx_auth_verify_user_expiry' => ['user_id', 'expires_at'],
    ],
    'auth_otps' => [
        'idx_auth_otp_user_purpose' => ['user_id', 'purpose', 'expires_at'],
    ],
    'auth_rate_limits' => [
        'idx_auth_rate_limits_locked' => ['locked_until'],
    ],
];

$indexTestsPassed = 0;
$indexTestsFailed = 0;

foreach ($expectedIndexes as $tableName => $indexes) {
    echo PHP_EOL . "Checking indexes for table: {$tableName}" . PHP_EOL;
    
    // Get actual indexes
    $stmt = $db->prepare("
        SELECT 
            INDEX_NAME as index_name,
            COLUMN_NAME as column_name,
            SEQ_IN_INDEX as seq
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = :table
        AND INDEX_NAME != 'PRIMARY'
        ORDER BY INDEX_NAME, SEQ_IN_INDEX
    ");
    $stmt->execute([':table' => $tableName]);
    $actualIndexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group by index name
    $indexMap = [];
    foreach ($actualIndexes as $idx) {
        $indexMap[$idx['index_name']][] = $idx['column_name'];
    }
    
    foreach ($indexes as $indexName => $expectedColumns) {
        if (isset($indexMap[$indexName])) {
            $actualColumns = $indexMap[$indexName];
            
            if ($actualColumns === $expectedColumns) {
                echo "  ✓ Index '{$indexName}' on (" . implode(', ', $expectedColumns) . ")" . PHP_EOL;
                $indexTestsPassed++;
            } else {
                echo "  ✗ Index '{$indexName}' has wrong columns (expected: " . implode(', ', $expectedColumns) . ", got: " . implode(', ', $actualColumns) . ")" . PHP_EOL;
                $indexTestsFailed++;
            }
        } else {
            echo "  ✗ Index '{$indexName}' is MISSING" . PHP_EOL;
            $indexTestsFailed++;
        }
    }
}

echo PHP_EOL;
if ($indexTestsFailed === 0) {
    echo "✓ PASS: All indexes are correctly created" . PHP_EOL;
    $testsPassed++;
} else {
    echo "✗ FAIL: {$indexTestsFailed} index(es) failed verification" . PHP_EOL;
    $testsFailed++;
}

echo PHP_EOL;

/**
 * Test 4: Verify default roles inserted
 */
echo "Test 4: Verify default roles inserted" . PHP_EOL;
echo str_repeat('-', 80) . PHP_EOL;

$expectedRoles = [
    'Super Admin' => 'Full system access',
    'Admin' => 'User and catalogue administration',
    'Manager' => 'Catalogue management',
    'Seller' => 'Seller operations',
    'Customer' => 'Storefront customer',
];

try {
    $stmt = $db->query("SELECT name, description FROM auth_roles ORDER BY name");
    $actualRoles = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $missingRoles = [];
    $roleErrors = [];
    
    foreach ($expectedRoles as $roleName => $expectedDesc) {
        if (isset($actualRoles[$roleName])) {
            if ($actualRoles[$roleName] === $expectedDesc) {
                echo "  ✓ Role '{$roleName}' exists with correct description" . PHP_EOL;
            } else {
                echo "  ⚠ Role '{$roleName}' exists but description differs" . PHP_EOL;
                echo "    Expected: {$expectedDesc}" . PHP_EOL;
                echo "    Actual:   {$actualRoles[$roleName]}" . PHP_EOL;
                $roleErrors[] = $roleName;
            }
        } else {
            echo "  ✗ Role '{$roleName}' is MISSING" . PHP_EOL;
            $missingRoles[] = $roleName;
        }
    }
    
    echo PHP_EOL . "Total roles in database: " . count($actualRoles) . PHP_EOL;
    
    if (empty($missingRoles) && empty($roleErrors)) {
        echo "✓ PASS: All default roles are present with correct descriptions" . PHP_EOL;
        $testsPassed++;
    } else {
        if (!empty($missingRoles)) {
            echo "✗ FAIL: Missing roles: " . implode(', ', $missingRoles) . PHP_EOL;
        }
        if (!empty($roleErrors)) {
            echo "⚠ WARNING: Roles with description mismatches: " . implode(', ', $roleErrors) . PHP_EOL;
        }
        $testsFailed++;
    }
} catch (PDOException $e) {
    echo "✗ FAIL: Error querying roles: " . $e->getMessage() . PHP_EOL;
    $testsFailed++;
}

echo PHP_EOL;

/**
 * Test 5: Test UUID generation uniqueness
 */
echo "Test 5: Test UUID generation uniqueness" . PHP_EOL;
echo str_repeat('-', 80) . PHP_EOL;

// Load UUID generation function
require_once __DIR__ . '/../api/auth/_bootstrap.php';

try {
    // Generate 10,000 UUIDs and check for duplicates
    $numToGenerate = 10000;
    echo "Generating {$numToGenerate} UUIDs..." . PHP_EOL;
    
    $uuids = [];
    for ($i = 0; $i < $numToGenerate; $i++) {
        $uuid = authUuid();
        $uuids[] = $uuid;
    }
    
    // Check for duplicates
    $uniqueUuids = array_unique($uuids);
    $duplicateCount = count($uuids) - count($uniqueUuids);
    
    echo "Generated: {$numToGenerate} UUIDs" . PHP_EOL;
    echo "Unique: " . count($uniqueUuids) . " UUIDs" . PHP_EOL;
    echo "Duplicates: {$duplicateCount}" . PHP_EOL;
    
    // Verify UUID v4 format (8-4-4-4-12 with version 4)
    $invalidFormats = [];
    $uuidPattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';
    
    foreach (array_slice($uuids, 0, 100) as $uuid) {
        if (!preg_match($uuidPattern, $uuid)) {
            $invalidFormats[] = $uuid;
        }
    }
    
    echo PHP_EOL;
    
    if ($duplicateCount === 0 && empty($invalidFormats)) {
        echo "✓ PASS: All UUIDs are unique and properly formatted (UUID v4)" . PHP_EOL;
        echo "  Sample UUID: {$uuids[0]}" . PHP_EOL;
        $testsPassed++;
    } else {
        if ($duplicateCount > 0) {
            echo "✗ FAIL: Found {$duplicateCount} duplicate UUID(s)" . PHP_EOL;
        }
        if (!empty($invalidFormats)) {
            echo "✗ FAIL: Found " . count($invalidFormats) . " UUID(s) with invalid format" . PHP_EOL;
            echo "  Example: {$invalidFormats[0]}" . PHP_EOL;
        }
        $testsFailed++;
    }
} catch (Throwable $e) {
    echo "✗ FAIL: Error testing UUID generation: " . $e->getMessage() . PHP_EOL;
    $testsFailed++;
}

echo PHP_EOL;

/**
 * Summary
 */
echo str_repeat('=', 80) . PHP_EOL;
echo "TEST SUMMARY" . PHP_EOL;
echo str_repeat('=', 80) . PHP_EOL . PHP_EOL;

$totalTests = $testsPassed + $testsFailed;

echo "Total Tests:  {$totalTests}" . PHP_EOL;
echo "✓ Passed:     {$testsPassed}" . PHP_EOL;
echo "✗ Failed:     {$testsFailed}" . PHP_EOL;
echo PHP_EOL;

if ($testsFailed === 0) {
    echo "✓ SUCCESS: All database schema integrity tests passed!" . PHP_EOL;
    echo PHP_EOL;
    echo "The authentication database schema is properly configured with:" . PHP_EOL;
    echo "  • All required tables present" . PHP_EOL;
    echo "  • Foreign key constraints with correct CASCADE/RESTRICT rules" . PHP_EOL;
    echo "  • Performance indexes on frequently queried columns" . PHP_EOL;
    echo "  • Default roles (Super Admin, Admin, Manager, Seller, Customer)" . PHP_EOL;
    echo "  • Unique UUID v4 generation" . PHP_EOL;
    echo PHP_EOL;
    exit(0);
} else {
    echo "✗ FAILURE: Some schema integrity tests failed" . PHP_EOL;
    echo "Please review the errors above and ensure:" . PHP_EOL;
    echo "  1. The auth-schema.sql has been properly migrated" . PHP_EOL;
    echo "  2. All foreign key constraints are defined correctly" . PHP_EOL;
    echo "  3. All indexes are created" . PHP_EOL;
    echo "  4. Default roles have been inserted" . PHP_EOL;
    echo PHP_EOL;
    echo "Run: php backend/migrate-auth-schema.php" . PHP_EOL;
    echo PHP_EOL;
    exit(1);
}
