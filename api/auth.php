<?php
// CORS Headers - MUST come first!
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

// Get all users
if ($method === 'GET') {
    try {
        $stmt = $conn->prepare("SELECT id, username, email, created_at FROM users ORDER BY username ASC");
        $stmt->execute();
        $users = $stmt->fetchAll();
        sendResponse(['users' => $users]);
    } catch(PDOException $e) {
        sendResponse(['error' => 'Failed to fetch users: ' . $e->getMessage()], 500);
    }
}

// Create new user or login
if ($method === 'POST') {
    $data = getJsonInput();
    
    if (!isset($data['action'])) {
        sendResponse(['error' => 'Action not specified'], 400);
    }
    
    // Login existing user
    if ($data['action'] === 'login') {
        validateRequired($data, ['username', 'pin']);
        
        try {
            $stmt = $conn->prepare("SELECT id, username, email, pin, created_at FROM users WHERE username = ?");
            $stmt->execute([$data['username']]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Verify PIN
                if ($user['pin'] === $data['pin']) {
                    // Remove PIN from response for security
                    unset($user['pin']);
                    sendResponse(['success' => true, 'user' => $user]);
                } else {
                    sendResponse(['error' => 'Invalid PIN'], 401);
                }
            } else {
                sendResponse(['error' => 'User not found'], 404);
            }
        } catch(PDOException $e) {
            sendResponse(['error' => 'Login failed: ' . $e->getMessage()], 500);
        }
    }
    
    // Create new user
    if ($data['action'] === 'register') {
        validateRequired($data, ['username', 'email', 'pin']);
        
        // Validate PIN format (4 digits)
        if (!preg_match('/^\d{4}$/', $data['pin'])) {
            sendResponse(['error' => 'PIN must be exactly 4 digits'], 400);
        }
        
        try {
            // Check if username already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$data['username']]);
            
            if ($stmt->fetch()) {
                sendResponse(['error' => 'Username already exists'], 409);
            }
            
            // Create new user
            $stmt = $conn->prepare("INSERT INTO users (username, email, pin) VALUES (?, ?, ?)");
            $stmt->execute([$data['username'], $data['email'], $data['pin']]);
            
            // Get the created user
            $userId = $conn->lastInsertId();
            $stmt = $conn->prepare("SELECT id, username, email, created_at FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            sendResponse(['success' => true, 'user' => $user], 201);
        } catch(PDOException $e) {
            sendResponse(['error' => 'Registration failed: ' . $e->getMessage()], 500);
        }
    }
}

sendResponse(['error' => 'Invalid request method'], 405);
?>

