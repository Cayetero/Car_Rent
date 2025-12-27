<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        if ($id) {
            getTransaction($id);
        } else {
            getAllTransactions();
        }
        break;
    case 'POST':
        createTransaction();
        break;
    case 'PUT':
        updateTransaction();
        break;
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

function getAllTransactions() {
    if (!isAuthenticated()) {
        sendResponse(false, 'Unauthorized', null, 401);
    }
    
    try {
        $pdo = getDBConnection();
        
        $user = getCurrentUser();
        $sql = "SELECT t.*, u1.username as customer_name, u2.username as staff_name 
                FROM transactions t
                JOIN users u1 ON t.customer_id = u1.id
                JOIN users u2 ON t.staff_id = u2.id
                WHERE 1=1";
        
        $params = [];
        
        // If customer, only show their transactions
        if ($user['role'] === 'customer') {
            $sql .= " AND t.customer_id = ?";
            $params[] = $user['id'];
        }
        
        $sql .= " ORDER BY t.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $transactions = $stmt->fetchAll();
        
        sendResponse(true, 'Transactions retrieved successfully', $transactions);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to retrieve transactions: ' . $e->getMessage(), null, 500);
    }
}

function getTransaction($id) {
    if (!isAuthenticated()) {
        sendResponse(false, 'Unauthorized', null, 401);
    }
    
    try {
        $pdo = getDBConnection();
        
        $stmt = $pdo->prepare("
            SELECT t.*, u1.username as customer_name, u1.email as customer_email,
                   u2.username as staff_name
            FROM transactions t
            JOIN users u1 ON t.customer_id = u1.id
            JOIN users u2 ON t.staff_id = u2.id
            WHERE t.id = ?
        ");
        $stmt->execute([$id]);
        $transaction = $stmt->fetch();
        
        if (!$transaction) {
            sendResponse(false, 'Transaction not found', null, 404);
        }
        
        // Get transaction items
        $stmt = $pdo->prepare("
            SELECT ti.*, ri.name as item_name, ri.category
            FROM transaction_items ti
            JOIN rental_items ri ON ti.item_id = ri.id
            WHERE ti.transaction_id = ?
        ");
        $stmt->execute([$id]);
        $transaction['items'] = $stmt->fetchAll();
        
        sendResponse(true, 'Transaction retrieved successfully', $transaction);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to retrieve transaction: ' . $e->getMessage(), null, 500);
    }
}

function createTransaction() {
    if (!isAuthenticated()) {
        sendResponse(false, 'Unauthorized', null, 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $missing = validateRequired($data, ['customer_id', 'rental_start', 'rental_end', 'payment_method', 'items']);
    if (!empty($missing)) {
        sendResponse(false, 'Missing required fields: ' . implode(', ', $missing), null, 400);
    }
    
    if (empty($data['items']) || !is_array($data['items'])) {
        sendResponse(false, 'At least one item is required', null, 400);
    }
    
    try {
        $pdo = getDBConnection();
        $pdo->beginTransaction();
        
        $user = getCurrentUser();
        
        // Generate unique transaction code
        $transactionCode = 'TXN' . date('Ymd') . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        // Calculate total amount
        $totalAmount = 0;
        foreach ($data['items'] as $item) {
            $totalAmount += $item['subtotal'];
        }
        
        // Insert transaction
        $stmt = $pdo->prepare("
            INSERT INTO transactions (transaction_code, customer_id, staff_id, rental_start, rental_end, total_amount, payment_method, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        
        $stmt->execute([
            $transactionCode,
            $data['customer_id'],
            $user['id'], // Current user as staff
            $data['rental_start'],
            $data['rental_end'],
            $totalAmount,
            $data['payment_method']
        ]);
        
        $transactionId = $pdo->lastInsertId();
        
        // Insert transaction items and update inventory
        foreach ($data['items'] as $item) {
            // Insert transaction item
            $stmt = $pdo->prepare("
                INSERT INTO transaction_items (transaction_id, item_id, quantity, rate, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $transactionId,
                $item['item_id'],
                $item['quantity'],
                $item['rate'],
                $item['subtotal']
            ]);
            
            // Update item quantity
            $stmt = $pdo->prepare("
                UPDATE rental_items 
                SET quantity_available = quantity_available - ?
                WHERE id = ?
            ");
            $stmt->execute([$item['quantity'], $item['item_id']]);
        }
        
        $pdo->commit();
        
        sendResponse(true, 'Transaction created successfully', [
            'id' => $transactionId,
            'transaction_code' => $transactionCode
        ], 201);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        sendResponse(false, 'Failed to create transaction: ' . $e->getMessage(), null, 500);
    }
}

function updateTransaction() {
    if (!isAuthenticated()) {
        sendResponse(false, 'Unauthorized', null, 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id'])) {
        sendResponse(false, 'Transaction ID is required', null, 400);
    }
    
    try {
        $pdo = getDBConnection();
        
        // Only allow status updates
        if (isset($data['status'])) {
            $stmt = $pdo->prepare("UPDATE transactions SET status = ? WHERE id = ?");
            $stmt->execute([$data['status'], $data['id']]);
            
            // If completing transaction, return items to inventory
            if ($data['status'] === 'completed' || $data['status'] === 'cancelled') {
                $stmt = $pdo->prepare("
                    SELECT item_id, quantity FROM transaction_items WHERE transaction_id = ?
                ");
                $stmt->execute([$data['id']]);
                $items = $stmt->fetchAll();
                
                foreach ($items as $item) {
                    $stmt = $pdo->prepare("
                        UPDATE rental_items 
                        SET quantity_available = quantity_available + ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$item['quantity'], $item['item_id']]);
                }
            }
        }
        
        sendResponse(true, 'Transaction updated successfully');
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to update transaction: ' . $e->getMessage(), null, 500);
    }
}
?>
