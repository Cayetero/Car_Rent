<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        if ($id) {
            getItem($id);
        } else {
            getAllItems();
        }
        break;
    case 'POST':
        createItem();
        break;
    case 'PUT':
        updateItem();
        break;
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

function getAllItems() {
    try {
        $pdo = getDBConnection();
        
        $category = $_GET['category'] ?? null;
        $status = $_GET['status'] ?? 'available';
        
        $sql = "SELECT * FROM rental_items WHERE 1=1";
        $params = [];
        
        if ($category) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY name ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();
        
        sendResponse(true, 'Items retrieved successfully', $items);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to retrieve items: ' . $e->getMessage(), null, 500);
    }
}

function getItem($id) {
    try {
        $pdo = getDBConnection();
        
        $stmt = $pdo->prepare("SELECT * FROM rental_items WHERE id = ?");
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        
        if (!$item) {
            sendResponse(false, 'Item not found', null, 404);
        }
        
        sendResponse(true, 'Item retrieved successfully', $item);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to retrieve item: ' . $e->getMessage(), null, 500);
    }
}

function createItem() {
    if (!isAuthenticated() || !hasRole('admin')) {
        sendResponse(false, 'Unauthorized', null, 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $missing = validateRequired($data, ['name', 'category', 'daily_rate', 'hourly_rate', 'quantity_available']);
    if (!empty($missing)) {
        sendResponse(false, 'Missing required fields: ' . implode(', ', $missing), null, 400);
    }
    
    try {
        $pdo = getDBConnection();
        
        $stmt = $pdo->prepare("
            INSERT INTO rental_items (name, description, category, daily_rate, hourly_rate, quantity_available, status, image_url)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $data['name'],
            $data['description'] ?? null,
            $data['category'],
            $data['daily_rate'],
            $data['hourly_rate'],
            $data['quantity_available'],
            $data['status'] ?? 'available',
            $data['image_url'] ?? null
        ]);
        
        $itemId = $pdo->lastInsertId();
        
        sendResponse(true, 'Item created successfully', ['id' => $itemId], 201);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to create item: ' . $e->getMessage(), null, 500);
    }
}

function updateItem() {
    if (!isAuthenticated() || !hasRole('admin')) {
        sendResponse(false, 'Unauthorized', null, 403);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id'])) {
        sendResponse(false, 'Item ID is required', null, 400);
    }
    
    try {
        $pdo = getDBConnection();
        
        $fields = [];
        $params = [];
        
        $allowedFields = ['name', 'description', 'category', 'daily_rate', 'hourly_rate', 'quantity_available', 'status', 'image_url'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            sendResponse(false, 'No fields to update', null, 400);
        }
        
        $params[] = $data['id'];
        
        $sql = "UPDATE rental_items SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        sendResponse(true, 'Item updated successfully');
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to update item: ' . $e->getMessage(), null, 500);
    }
}
?>
