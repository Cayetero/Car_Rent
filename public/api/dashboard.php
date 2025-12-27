<?php
require_once 'config.php';

if (!isAuthenticated()) {
    sendResponse(false, 'Unauthorized', null, 401);
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'stats':
        getStatistics();
        break;
    case 'recent':
        getRecentTransactions();
        break;
    case 'revenue':
        getRevenueData();
        break;
    default:
        sendResponse(false, 'Invalid action', null, 400);
}

function getStatistics() {
    try {
        $pdo = getDBConnection();
        
        // Total revenue
        $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total_revenue FROM transactions WHERE status != 'cancelled'");
        $totalRevenue = $stmt->fetch()['total_revenue'];
        
        // Active rentals
        $stmt = $pdo->query("SELECT COUNT(*) as active_rentals FROM transactions WHERE status = 'active'");
        $activeRentals = $stmt->fetch()['active_rentals'];
        
        // Available items
        $stmt = $pdo->query("SELECT COALESCE(SUM(quantity_available), 0) as available_items FROM rental_items WHERE status = 'available'");
        $availableItems = $stmt->fetch()['available_items'];
        
        // Total customers
        $stmt = $pdo->query("SELECT COUNT(*) as total_customers FROM users WHERE role = 'customer'");
        $totalCustomers = $stmt->fetch()['total_customers'];
        
        // Today's revenue
        $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as today_revenue FROM transactions WHERE DATE(created_at) = CURDATE() AND status != 'cancelled'");
        $todayRevenue = $stmt->fetch()['today_revenue'];
        
        // Today's transactions
        $stmt = $pdo->query("SELECT COUNT(*) as today_transactions FROM transactions WHERE DATE(created_at) = CURDATE()");
        $todayTransactions = $stmt->fetch()['today_transactions'];
        
        sendResponse(true, 'Statistics retrieved successfully', [
            'total_revenue' => floatval($totalRevenue),
            'active_rentals' => intval($activeRentals),
            'available_items' => intval($availableItems),
            'total_customers' => intval($totalCustomers),
            'today_revenue' => floatval($todayRevenue),
            'today_transactions' => intval($todayTransactions)
        ]);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to retrieve statistics: ' . $e->getMessage(), null, 500);
    }
}

function getRecentTransactions() {
    try {
        $pdo = getDBConnection();
        
        $limit = $_GET['limit'] ?? 10;
        
        $stmt = $pdo->prepare("
            SELECT t.id, t.transaction_code, t.total_amount, t.status, t.created_at,
                   u.username as customer_name
            FROM transactions t
            JOIN users u ON t.customer_id = u.id
            ORDER BY t.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $transactions = $stmt->fetchAll();
        
        sendResponse(true, 'Recent transactions retrieved successfully', $transactions);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to retrieve recent transactions: ' . $e->getMessage(), null, 500);
    }
}

function getRevenueData() {
    try {
        $pdo = getDBConnection();
        
        $period = $_GET['period'] ?? 'week'; // week, month, year
        
        $sql = "";
        switch ($period) {
            case 'week':
                $sql = "
                    SELECT DATE(created_at) as date, COALESCE(SUM(total_amount), 0) as revenue
                    FROM transactions
                    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                    AND status != 'cancelled'
                    GROUP BY DATE(created_at)
                    ORDER BY date ASC
                ";
                break;
            case 'month':
                $sql = "
                    SELECT DATE(created_at) as date, COALESCE(SUM(total_amount), 0) as revenue
                    FROM transactions
                    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                    AND status != 'cancelled'
                    GROUP BY DATE(created_at)
                    ORDER BY date ASC
                ";
                break;
            case 'year':
                $sql = "
                    SELECT DATE_FORMAT(created_at, '%Y-%m') as date, COALESCE(SUM(total_amount), 0) as revenue
                    FROM transactions
                    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                    AND status != 'cancelled'
                    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                    ORDER BY date ASC
                ";
                break;
        }
        
        $stmt = $pdo->query($sql);
        $revenueData = $stmt->fetchAll();
        
        sendResponse(true, 'Revenue data retrieved successfully', $revenueData);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Failed to retrieve revenue data: ' . $e->getMessage(), null, 500);
    }
}
?>
