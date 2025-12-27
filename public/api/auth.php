<?php
require_once 'config.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'signup':
        handleSignup();
        break;
    case 'login':
        handleLogin();
        break;
    case 'logout':
        handleLogout();
        break;
    case 'verify':
        handleVerify();
        break;
    default:
        sendResponse(false, 'Invalid action', null, 400);
}

function handleSignup() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $missing = validateRequired($data, ['username', 'email', 'password']);
    if (!empty($missing)) {
        sendResponse(false, 'Missing required fields: ' . implode(', ', $missing), null, 400);
    }
    
    $username = trim($data['username']);
    $email = trim($data['email']);
    $password = $data['password'];
    $role = $data['role'] ?? 'customer';
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(false, 'Invalid email format', null, 400);
    }
    
    // Validate password strength
    if (strlen($password) < 6) {
        sendResponse(false, 'Password must be at least 6 characters', null, 400);
    }
    
    try {
        $pdo = getDBConnection();
        
        // Check if username or email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->fetch()) {
            sendResponse(false, 'Username or email already exists', null, 409);
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $email, $hashedPassword, $role]);
        
        $userId = $pdo->lastInsertId();
        
        sendResponse(true, 'User registered successfully', [
            'id' => $userId,
            'username' => $username,
            'email' => $email,
            'role' => $role
        ], 201);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Registration failed: ' . $e->getMessage(), null, 500);
    }
}

function handleLogin() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $missing = validateRequired($data, ['username', 'password']);
    if (!empty($missing)) {
        sendResponse(false, 'Missing required fields: ' . implode(', ', $missing), null, 400);
    }
    
    $username = trim($data['username']);
    $password = $data['password'];
    
    try {
        $pdo = getDBConnection();
        
        // Find user by username or email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if (!$user || !password_verify($password, $user['password'])) {
            error_log("Login failed for user: $username. User found: " . ($user ? 'Yes' : 'No'));
            sendResponse(false, 'Invalid username or password', null, 401);
        }
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        
        sendResponse(true, 'Login successful', [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role']
        ]);
        
    } catch (PDOException $e) {
        sendResponse(false, 'Login failed: ' . $e->getMessage(), null, 500);
    }
}

function handleLogout() {
    session_destroy();
    sendResponse(true, 'Logout successful');
}

function handleVerify() {
    if (!isAuthenticated()) {
        sendResponse(false, 'Not authenticated', null, 401);
    }
    
    sendResponse(true, 'Authenticated', getCurrentUser());
}
?>
