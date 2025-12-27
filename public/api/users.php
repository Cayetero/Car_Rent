<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(false, 'Method not allowed', null, 405);
}

if (!isAuthenticated()) {
    sendResponse(false, 'Unauthorized', null, 401);
}

$currentUser = getCurrentUser();

// Only Admin and Staff can list all customers
if ($currentUser['role'] !== 'admin' && $currentUser['role'] !== 'staff') {
    sendResponse(false, 'Forbidden', null, 403);
}

try {
    $pdo = getDBConnection();
    
    // Fetch all users with role 'customer'
    // Also include the current user if they want to rent to themselves? 
    // Usually POS is for checking out *other* people, but let's stick to customers for now.
    $stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE role = 'customer' ORDER BY username ASC");
    $stmt->execute();
    $customers = $stmt->fetchAll();
    
    sendResponse(true, 'Customers retrieved successfully', $customers);
    
} catch (PDOException $e) {
    sendResponse(false, 'Failed to retrieve customers: ' . $e->getMessage(), null, 500);
}
?>
