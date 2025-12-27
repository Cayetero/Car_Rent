<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;
$transactionId = $_GET['transaction'] ?? null;

switch ($method) {
    case 'GET':
        if ($id) {
            getReceipt($id);
        } elseif ($transactionId) {
            getReceiptByTransaction($transactionId);
        } else {
            sendResponse(false, 'Receipt ID or Transaction ID required', null, 400);
        }
        break;
    case 'POST':
        generateReceipt();
        break;
    default:
        sendResponse(false, 'Method not allowed', null, 405);
}

function generateReceipt() {
    if (!isAuthenticated()) {
        sendResponse(false, 'Unauthorized', null, 401);
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['transaction_id'])) {
        sendResponse(false, 'Transaction ID is required', null, 400);
    }
    
    try {
        $pdo = getDBConnection();
        
        // Check if receipt already exists
        $stmt = $pdo->prepare("SELECT id FROM receipts WHERE transaction_id = ?");
        $stmt->execute([$data['transaction_id']]);
        
        if ($stmt->fetch()) {
            sendResponse(false, 'Receipt already exists for this transaction', null, 409);
        }
        
        // Generate unique receipt number
        $receiptNumber = 'RCP' . date('Ymd') . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        
        // Insert receipt
        $stmt = $pdo->prepare("
            INSERT INTO receipts (transaction_id, receipt_number)
            VALUES (?, ?)
        ");
        $stmt->execute([$data['transaction_id'], $receiptNumber]);
        
        $receiptId = $pdo->lastInsertId();
        
        sendResponse(true, 'Receipt generated successfully', [
            'id' => $receiptId,
            'receipt_number' => $receiptNumber
        ], 201);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to generate receipt: ' . $e->getMessage(), null, 500);
    }
}

function getReceipt($id) {
    if (!isAuthenticated()) {
        sendResponse(false, 'Unauthorized', null, 401);
    }
    
    try {
        $pdo = getDBConnection();
        
        $stmt = $pdo->prepare("
            SELECT r.*, t.transaction_code, t.total_amount, t.payment_method,
                   t.rental_start, t.rental_end, t.created_at as transaction_date,
                   u1.username as customer_name, u1.email as customer_email,
                   u2.username as staff_name
            FROM receipts r
            JOIN transactions t ON r.transaction_id = t.id
            JOIN users u1 ON t.customer_id = u1.id
            JOIN users u2 ON t.staff_id = u2.id
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $receipt = $stmt->fetch();
        
        if (!$receipt) {
            sendResponse(false, 'Receipt not found', null, 404);
        }
        
        // Get transaction items
        $stmt = $pdo->prepare("
            SELECT ti.*, ri.name as item_name, ri.category
            FROM transaction_items ti
            JOIN rental_items ri ON ti.item_id = ri.id
            WHERE ti.transaction_id = ?
        ");
        $stmt->execute([$receipt['transaction_id']]);
        $receipt['items'] = $stmt->fetchAll();
        
        sendResponse(true, 'Receipt retrieved successfully', $receipt);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to retrieve receipt: ' . $e->getMessage(), null, 500);
    }
}

function getReceiptByTransaction($transactionId) {
    if (!isAuthenticated()) {
        sendResponse(false, 'Unauthorized', null, 401);
    }
    
    try {
        $pdo = getDBConnection();
        
        $stmt = $pdo->prepare("
            SELECT r.*, t.transaction_code, t.total_amount, t.payment_method,
                   t.rental_start, t.rental_end, t.created_at as transaction_date,
                   u1.username as customer_name, u1.email as customer_email,
                   u2.username as staff_name
            FROM receipts r
            JOIN transactions t ON r.transaction_id = t.id
            JOIN users u1 ON t.customer_id = u1.id
            JOIN users u2 ON t.staff_id = u2.id
            WHERE r.transaction_id = ?
        ");
        $stmt->execute([$transactionId]);
        $receipt = $stmt->fetch();
        
        if (!$receipt) {
            sendResponse(false, 'Receipt not found', null, 404);
        }
        
        // Get transaction items
        $stmt = $pdo->prepare("
            SELECT ti.*, ri.name as item_name, ri.category
            FROM transaction_items ti
            JOIN rental_items ri ON ti.item_id = ri.id
            WHERE ti.transaction_id = ?
        ");
        $stmt->execute([$transactionId]);
        $receipt['items'] = $stmt->fetchAll();
        
        sendResponse(true, 'Receipt retrieved successfully', $receipt);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to retrieve receipt: ' . $e->getMessage(), null, 500);
    }
}
?>
