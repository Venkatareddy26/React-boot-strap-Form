<?php
require_once '../config/database.php';
require_once '../config/auth.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database connection failed"
    ]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
requireAuthenticated($db, ['Super Admin', 'Admin']);
if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) requireCsrf();

switch ($method) {
    case 'GET':
        getUsers($db);
        break;
    case 'POST':
        createUser($db);
        break;
    case 'PUT':
        updateUser($db);
        break;
    case 'DELETE':
        deleteUser($db);
        break;
    default:
        http_response_code(405);
        echo json_encode([
            "success" => false,
            "message" => "Method not allowed"
        ]);
        break;
}

function getUsers($db) {
    try {
        $query = "SELECT * FROM users ORDER BY id DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();

        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "success" => true,
            "data" => $users
        ]);
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to fetch users at this time."
        ]);
    }
}

function createUser($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);

        // Validate required fields
        if (empty($data['name']) || empty($data['mobile']) || empty($data['age']) || empty($data['address'])) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "All fields are required"
            ]);
            return;
        }

        // Validate phone number format
        $normalizedMobile = preg_replace('/[\s()-]/', '', $data['mobile']);
        if (!preg_match('/^\+[1-9]\d{7,14}$/', $normalizedMobile)) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Invalid phone number format. Use international format with country code (e.g., +91 9876543210)"
            ]);
            return;
        }

        // Validate age
        if (!is_numeric($data['age']) || $data['age'] < 18 || $data['age'] > 150) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Age must be between 18 and 150"
            ]);
            return;
        }

        $query = "INSERT INTO users (name, mobile, age, address) VALUES (:name, :mobile, :age, :address)";
        $stmt = $db->prepare($query);

        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':mobile', $normalizedMobile);
        $stmt->bindParam(':age', $data['age']);
        $stmt->bindParam(':address', $data['address']);

        if ($stmt->execute()) {
            $lastId = $db->lastInsertId();
            
            // Fetch the newly created user
            $query = "SELECT * FROM users WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $lastId);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            http_response_code(201);
            echo json_encode([
                "success" => true,
                "message" => "User created successfully",
                "data" => $user
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Unable to create user"
            ]);
        }
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to create user at this time."
        ]);
    }
}

function updateUser($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);

        // Validate required fields
        if (empty($data['id']) || empty($data['name']) || empty($data['mobile']) || empty($data['age']) || empty($data['address'])) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "All fields are required"
            ]);
            return;
        }

        // Validate phone number format
        $normalizedMobile = preg_replace('/[\s()-]/', '', $data['mobile']);
        if (!preg_match('/^\+[1-9]\d{7,14}$/', $normalizedMobile)) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Invalid phone number format. Use international format with country code (e.g., +91 9876543210)"
            ]);
            return;
        }

        // Validate age
        if (!is_numeric($data['age']) || $data['age'] < 18 || $data['age'] > 150) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Age must be between 18 and 150"
            ]);
            return;
        }

        $query = "UPDATE users SET name = :name, mobile = :mobile, age = :age, address = :address WHERE id = :id";
        $stmt = $db->prepare($query);

        $stmt->bindParam(':id', $data['id']);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':mobile', $normalizedMobile);
        $stmt->bindParam(':age', $data['age']);
        $stmt->bindParam(':address', $data['address']);

        if ($stmt->execute()) {
            // Fetch the updated user
            $query = "SELECT * FROM users WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $data['id']);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "message" => "User updated successfully",
                "data" => $user
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Unable to update user"
            ]);
        }
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to update user at this time."
        ]);
    }
}

function deleteUser($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);

        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "User ID is required"
            ]);
            return;
        }

        $query = "DELETE FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $data['id']);

        if ($stmt->execute()) {
            echo json_encode([
                "success" => true,
                "message" => "User deleted successfully"
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Unable to delete user"
            ]);
        }
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to delete user at this time."
        ]);
    }
}
?>
