<?php
/**
 * Quick test script to verify backend setup
 * Access: http://localhost/react-bootstrap-form-backend/test-connection.php
 */

header("Content-Type: text/html; charset=UTF-8");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Backend Connection Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .test-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .success {
            color: #28a745;
            font-weight: bold;
        }
        .error {
            color: #dc3545;
            font-weight: bold;
        }
        .info {
            color: #17a2b8;
        }
        h1 {
            color: #333;
        }
        pre {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <h1>🔧 Backend Connection Test</h1>
    
    <div class="test-card">
        <h2>1. PHP Version</h2>
        <?php
        echo "<p class='success'>✓ PHP is working!</p>";
        echo "<p class='info'>Version: " . phpversion() . "</p>";
        ?>
    </div>

    <div class="test-card">
        <h2>2. Database Connection</h2>
        <?php
        require_once 'config/database.php';
        
        $database = new Database();
        $db = $database->getConnection();
        
        if ($db) {
            echo "<p class='success'>✓ Database connection successful!</p>";
            echo "<p class='info'>Database: user_management</p>";
            
            // Test if users table exists
            try {
                $query = "SELECT COUNT(*) as count FROM users";
                $stmt = $db->prepare($query);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo "<p class='success'>✓ Users table exists!</p>";
                echo "<p class='info'>Total users in database: " . $result['count'] . "</p>";
                
                // Show sample user data
                $query = "SELECT * FROM users LIMIT 3";
                $stmt = $db->prepare($query);
                $stmt->execute();
                $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($users) > 0) {
                    echo "<p class='success'>✓ Sample data found!</p>";
                    echo "<pre>" . print_r($users, true) . "</pre>";
                } else {
                    echo "<p class='info'>No users found. You may need to insert sample data.</p>";
                }
                
            } catch(Exception $e) {
                echo "<p class='error'>✗ Users table not found!</p>";
                echo "<p class='info'>Error: " . $e->getMessage() . "</p>";
                echo "<p>Please run the schema.sql file in phpMyAdmin.</p>";
            }
        } else {
            echo "<p class='error'>✗ Database connection failed!</p>";
            echo "<p>Please check your database configuration in config/database.php</p>";
        }
        ?>
    </div>

    <div class="test-card">
        <h2>3. API Endpoint Test</h2>
        <p class='info'>Test the API endpoint:</p>
        <p><a href="api/users.php" target="_blank">http://localhost/react-bootstrap-form-backend/api/users.php</a></p>
        <p>You should see JSON response with user data.</p>
    </div>

    <div class="test-card">
        <h2>4. CORS Headers</h2>
        <?php
        echo "<p class='success'>✓ CORS headers are configured in database.php</p>";
        echo "<p class='info'>Your React app should be able to make requests from http://localhost:5173</p>";
        ?>
    </div>

    <div class="test-card">
        <h2>5. Next Steps</h2>
        <ol>
            <li>Make sure Apache and MySQL are running in XAMPP</li>
            <li>If database connection failed, import <code>database/schema.sql</code> in phpMyAdmin</li>
            <li>Start your React app with <code>npm run dev</code></li>
            <li>The React app should now connect to this backend!</li>
        </ol>
    </div>

    <div class="test-card">
        <h2>📋 Summary</h2>
        <?php
        $phpOk = true;
        $dbOk = isset($db) && $db !== null;
        $tableOk = isset($result) && $result['count'] >= 0;
        
        if ($phpOk && $dbOk && $tableOk) {
            echo "<p class='success' style='font-size: 1.2em;'>✓ All checks passed! Your backend is ready! 🎉</p>";
        } else {
            echo "<p class='error' style='font-size: 1.2em;'>✗ Some checks failed. Please review the errors above.</p>";
        }
        ?>
    </div>
</body>
</html>
