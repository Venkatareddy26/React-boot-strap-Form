<?php
declare(strict_types=1);
require_once '../config/database.php';
require_once '../config/auth.php';

function respond(bool $success, mixed $data = null, string $message = '', int $status = 200, array $extra = []): never {
    http_response_code($status);
    $payload = ['success' => $success];
    if ($data !== null) $payload['data'] = $data;
    if ($message !== '') $payload['message'] = $message;
    echo json_encode(array_merge($payload, $extra), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit();
}

function body(): array {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) respond(false, null, 'Request body must be valid JSON.', 400);
    return $payload;
}

function optionalNumber(string $key, ?float $minimum = null, ?float $maximum = null): ?float {
    if (!isset($_GET[$key]) || $_GET[$key] === '') return null;
    if (!is_numeric($_GET[$key])) respond(false, null, "{$key} must be numeric.", 422);
    $value = (float) $_GET[$key];
    if (($minimum !== null && $value < $minimum) || ($maximum !== null && $value > $maximum)) respond(false, null, "{$key} is outside the allowed range.", 422);
    return $value;
}

function booleanQuery(string $key): bool {
    return isset($_GET[$key]) && filter_var($_GET[$key], FILTER_VALIDATE_BOOLEAN);
}

function productById(PDO $db, int $id): ?array {
    $statement = $db->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = :id LIMIT 1');
    $statement->execute([':id' => $id]);
    return $statement->fetch() ?: null;
}

function productColumns(PDO $db): array {
    $columns = [];
    foreach ($db->query('SHOW COLUMNS FROM products') as $column) $columns[$column['Field']] = true;
    return $columns;
}

function productList(PDO $db): never {
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) respond(false, null, 'A valid product id is required.', 422);
        $product = productById($db, $id);
        if (!$product) respond(false, null, 'Product not found.', 404);
        respond(true, $product);
    }

    $columns = productColumns($db);
    $hasColumn = static fn (string $column): bool => isset($columns[$column]);
    $page = max(1, min((int) ($_GET['page'] ?? 1), 100000));
    $limit = max(1, min((int) ($_GET['limit'] ?? 12), 48));
    $where = [];
    $params = [];

    if (isset($_GET['category_id']) && $_GET['category_id'] !== '') {
        $categoryId = filter_var($_GET['category_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$categoryId) respond(false, null, 'category_id must be a positive integer.', 422);
        $where[] = 'p.category_id = :category_id'; $params[':category_id'] = $categoryId;
    }
    $brand = trim((string) ($_GET['brand'] ?? ''));
    if ($brand !== '') {
        if (!$hasColumn('brand')) $where[] = '1 = 0';
        else { $where[] = 'p.brand = :brand'; $params[':brand'] = mb_substr($brand, 0, 100); }
    }
    $minPrice = optionalNumber('min_price', 0); if ($minPrice !== null) { $where[] = 'p.price >= :min_price'; $params[':min_price'] = $minPrice; }
    $maxPrice = optionalNumber('max_price', 0); if ($maxPrice !== null) { $where[] = 'p.price <= :max_price'; $params[':max_price'] = $maxPrice; }
    if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) respond(false, null, 'min_price cannot exceed max_price.', 422);
    $minRating = optionalNumber('min_rating', 0, 5);
    if ($minRating !== null) {
        if (!$hasColumn('rating')) $where[] = '1 = 0';
        else { $where[] = 'p.rating >= :min_rating'; $params[':min_rating'] = $minRating; }
    }
    $minDiscount = optionalNumber('min_discount', 0, 100);
    if ($minDiscount !== null) {
        if (!$hasColumn('discount_percentage')) $where[] = '1 = 0';
        else { $where[] = 'COALESCE(p.discount_percentage, 0) >= :min_discount'; $params[':min_discount'] = $minDiscount; }
    }
    if (booleanQuery('in_stock')) $where[] = 'p.stock > 0';
    foreach (['is_featured', 'is_bestseller'] as $key) {
        if (booleanQuery($key)) $where[] = $hasColumn($key) ? "p.{$key} = 1" : '1 = 0';
    }
    if (booleanQuery('is_new_arrival')) $where[] = 'p.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
    $search = trim((string) ($_GET['search'] ?? ''));
    if ($search !== '') {
        $searchFields = ['p.name', 'p.description'];
        if ($hasColumn('brand')) $searchFields[] = 'p.brand';
        if ($hasColumn('sku')) $searchFields[] = 'p.sku';
        $where[] = '(' . implode(' LIKE :search OR ', $searchFields) . ' LIKE :search)';
        $params[':search'] = '%' . mb_substr($search, 0, 100) . '%';
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $sortFields = array_values(array_filter(['id', 'name', 'price', 'rating', 'created_at', 'stock', 'reviews_count', 'discount_percentage', 'is_featured'], $hasColumn));
    $sortBy = (string) ($_GET['sort_by'] ?? 'id');
    $sortBy = in_array($sortBy, $sortFields, true) ? $sortBy : 'id';
    $sortOrder = strtoupper((string) ($_GET['sort_order'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

    try {
        $count = $db->prepare('SELECT COUNT(*) FROM products p' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $limit));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $limit;
        $query = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id{$whereSql} ORDER BY p.{$sortBy} {$sortOrder}, p.id DESC LIMIT :limit OFFSET :offset";
        $statement = $db->prepare($query);
        foreach ($params as $key => $value) $statement->bindValue($key, $value);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        respond(true, $statement->fetchAll(), '', 200, ['pagination' => ['current_page' => $page, 'total_pages' => $totalPages, 'total_items' => $total, 'items_per_page' => $limit, 'has_next' => $page < $totalPages, 'has_prev' => $page > 1]]);
    } catch (Throwable $exception) {
        error_log('Product listing failed: ' . $exception->getMessage());
        respond(false, null, 'Unable to fetch products at this time.', 500);
    }
}

function validProductPayload(array $data, bool $requireId = false): array {
    if ($requireId && (!isset($data['id']) || filter_var($data['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false)) respond(false, null, 'A valid product id is required.', 422);
    $name = trim((string) ($data['name'] ?? ''));
    $categoryId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (mb_strlen($name) < 2 || mb_strlen($name) > 200 || !$categoryId) respond(false, null, 'Name and a valid category_id are required.', 422);
    if (!isset($data['price']) || !is_numeric($data['price']) || (float) $data['price'] < 0) respond(false, null, 'price must be a non-negative number.', 422);
    $stock = $data['stock'] ?? 0;
    if (filter_var($stock, FILTER_VALIDATE_INT) === false || (int) $stock < 0) respond(false, null, 'stock must be a non-negative integer.', 422);
    return ['id' => $requireId ? (int) $data['id'] : null, 'category_id' => (int) $categoryId, 'name' => $name, 'description' => mb_substr(trim((string) ($data['description'] ?? '')), 0, 5000), 'price' => (float) $data['price'], 'stock' => (int) $stock, 'image_url' => mb_substr(trim((string) ($data['image_url'] ?? '')), 0, 500) ?: null];
}

function createProduct(PDO $db): never {
    $product = validProductPayload(body());
    try {
        $statement = $db->prepare('INSERT INTO products (category_id, name, description, price, stock, image_url) VALUES (:category_id, :name, :description, :price, :stock, :image_url)');
        $statement->execute(array_diff_key($product, ['id' => true]));
        $created = productById($db, (int) $db->lastInsertId());
        respond(true, $created, 'Product created successfully.', 201);
    } catch (Throwable $exception) { error_log('Product create failed: ' . $exception->getMessage()); respond(false, null, 'Unable to create product.', 500); }
}

function updateProduct(PDO $db): never {
    $product = validProductPayload(body(), true);
    try {
        $statement = $db->prepare('UPDATE products SET category_id = :category_id, name = :name, description = :description, price = :price, stock = :stock, image_url = :image_url WHERE id = :id');
        $statement->execute($product);
        if ($statement->rowCount() === 0 && !productById($db, $product['id'])) respond(false, null, 'Product not found.', 404);
        respond(true, productById($db, $product['id']), 'Product updated successfully.');
    } catch (Throwable $exception) { error_log('Product update failed: ' . $exception->getMessage()); respond(false, null, 'Unable to update product.', 500); }
}

function deleteProduct(PDO $db): never {
    $data = body(); $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) respond(false, null, 'A valid product id is required.', 422);
    try { $statement = $db->prepare('DELETE FROM products WHERE id = :id'); $statement->execute([':id' => $id]); if ($statement->rowCount() === 0) respond(false, null, 'Product not found.', 404); respond(true, null, 'Product deleted successfully.'); }
    catch (Throwable $exception) { error_log('Product delete failed: ' . $exception->getMessage()); respond(false, null, 'Unable to delete product.', 500); }
}

$db = (new Database())->getConnection();
if (!$db) respond(false, null, 'Database connection is unavailable.', 503);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
    requireCsrf();
    requireAuthenticated($db, ['Super Admin', 'Admin', 'Manager']);
}
match ($method) {
    'GET' => productList($db), 'POST' => createProduct($db), 'PUT' => updateProduct($db), 'DELETE' => deleteProduct($db), default => respond(false, null, 'Method not allowed.', 405),
};
