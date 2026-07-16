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

if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
    requireCsrf();
    requireAuthenticated($db, ['Super Admin', 'Admin', 'Manager']);
}

switch ($method) {
    case 'GET':
        getCategories($db);
        break;
    case 'POST':
        createCategory($db);
        break;
    case 'PUT':
        updateCategory($db);
        break;
    case 'DELETE':
        deleteCategory($db);
        break;
    default:
        http_response_code(405);
        echo json_encode([
            "success" => false,
            "message" => "Method not allowed"
        ]);
        break;
}

function getCategories($db) {
    try {
        $query = "SELECT * FROM categories ORDER BY id DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();

        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "success" => true,
            "data" => $categories
        ]);
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to fetch categories at this time."
        ]);
    }
}

function createCategory($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);

        if (empty($data['name'])) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Category name is required"
            ]);
            return;
        }

        $query = "INSERT INTO categories (name, description) VALUES (:name, :description)";
        $stmt = $db->prepare($query);

        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':description', $data['description']);

        if ($stmt->execute()) {
            $lastId = $db->lastInsertId();
            
            $query = "SELECT * FROM categories WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $lastId);
            $stmt->execute();
            $category = $stmt->fetch(PDO::FETCH_ASSOC);

            http_response_code(201);
            echo json_encode([
                "success" => true,
                "message" => "Category created successfully",
                "data" => $category
            ]);
        }
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to create category at this time."
        ]);
    }
}

function updateCategory($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);

        if (empty($data['id']) || empty($data['name'])) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "ID and name are required"
            ]);
            return;
        }

        $query = "UPDATE categories SET name = :name, description = :description WHERE id = :id";
        $stmt = $db->prepare($query);

        $stmt->bindParam(':id', $data['id']);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':description', $data['description']);

        if ($stmt->execute()) {
            $query = "SELECT * FROM categories WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $data['id']);
            $stmt->execute();
            $category = $stmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "message" => "Category updated successfully",
                "data" => $category
            ]);
        }
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to update category at this time."
        ]);
    }
}

function deleteCategory($db) {
    try {
        $data = json_decode(file_get_contents("php://input"), true);

        if (empty($data['id'])) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "Category ID is required"
            ]);
            return;
        }

        $query = "DELETE FROM categories WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $data['id']);

        if ($stmt->execute()) {
            echo json_encode([
                "success" => true,
                "message" => "Category deleted successfully"
            ]);
        }
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to delete category at this time."
        ]);
    }
}
?>
