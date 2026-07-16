<?php
declare(strict_types=1);

/**
 * Test Database Setup Script
 * 
 * Creates the test database and imports the authentication schema.
 */

echo "=== Test Database Setup ===" . PHP_EOL;
echo PHP_EOL;

// Database configuration
$host = getenv('TEST_DB_HOST') ?: 'localhost';
$dbName = getenv('TEST_DB_NAME') ?: 'react-bootstrap-form-backend-test';
$user = getenv('TEST_DB_USER') ?: 'root';
$password = getenv('TEST_DB_PASSWORD') ?: '';

echo "Database: {$dbName}" . PHP_EOL;
echo "Host: {$host}" . PHP_EOL;
echo "User: {$user}" . PHP_EOL;
echo PHP_EOL;

try {
    // Connect without database to create it
    $pdo = new PDO(
        "mysql:host={$host};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    
    echo "✓ Connected to MySQL server" . PHP_EOL;
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Test database created/verified" . PHP_EOL;
    
    // Select the database
    $pdo->exec("USE `{$dbName}`");
    echo "✓ Using test database" . PHP_EOL;
    echo PHP_EOL;
    
    // Load and execute schema
    $schemaFile = __DIR__ . '/../database/auth-schema.sql';
    if (!file_exists($schemaFile)) {
        echo "✗ Schema file not found: {$schemaFile}" . PHP_EOL;
        exit(1);
    }
    
    $schema = file_get_contents($schemaFile);
    $statements = array_filter(array_map('trim', explode(';', $schema)));
    
    $executed = 0;
    $failed = 0;
    
    foreach ($statements as $statement) {
        if (empty($statement)) continue;
        
        try {
            $pdo->exec($statement);
            $executed++;
            
            // Show table creation messages
            if (preg_match('/CREATE TABLE(?:\\s+IF\\s+NOT\\s+EXISTS)?\\s+`?([a-z_]+)`?/i', $statement, $matches)) {
                echo "✓ Created table: {$matches[1]}" . PHP_EOL;
            } elseif (preg_match('/INSERT INTO\\s+`?([a-z_]+)`?/i', $statement, $matches)) {
                echo "✓ Inserted data into: {$matches[1]}" . PHP_EOL;
            }
        } catch (PDOException $e) {
            $failed++;
            $shortStmt = substr($statement, 0, 60) . '...';
            echo "✗ Failed: {$shortStmt}" . PHP_EOL;
            echo "  Error: " . $e->getMessage() . PHP_EOL;
        }
    }
    
    echo PHP_EOL;
    echo "=== Summary ===" . PHP_EOL;
    echo "  Executed: {$executed}" . PHP_EOL;
    echo "  Failed: {$failed}" . PHP_EOL;
    echo PHP_EOL;
    
    if ($failed === 0) {
        echo "✓ Test database setup completed successfully!" . PHP_EOL;
        exit(0);
    } else {
        echo "✗ Test database setup completed with errors." . PHP_EOL;
        exit(1);
    }
    
} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
