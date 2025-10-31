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

// POST - Upload file
if ($method === 'POST') {
    if (!isset($_FILES['file']) || !isset($_POST['job_id'])) {
        sendResponse(['error' => 'File and job_id required'], 400);
    }
    
    $file = $_FILES['file'];
    $jobId = $_POST['job_id'];
    
    // Check if file was uploaded successfully
    if ($file['error'] !== UPLOAD_ERR_OK) {
        sendResponse(['error' => 'File upload failed'], 400);
    }
    
    // Read file data
    $fileData = file_get_contents($file['tmp_name']);
    
    try {
        $stmt = $conn->prepare("
            INSERT INTO job_files (job_id, filename, file_data, file_type, file_size)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $jobId,
            $file['name'],
            $fileData,
            $file['type'],
            $file['size']
        ]);
        
        $fileId = $conn->lastInsertId();
        
        sendResponse([
            'success' => true,
            'file' => [
                'id' => $fileId,
                'name' => $file['name'],
                'type' => $file['type'],
                'size' => $file['size']
            ]
        ], 201);
    } catch(PDOException $e) {
        sendResponse(['error' => 'Failed to save file: ' . $e->getMessage()], 500);
    }
}

// GET - Get file or list files
if ($method === 'GET') {
    $jobId = isset($_GET['job_id']) ? $_GET['job_id'] : null;
    $fileId = isset($_GET['file_id']) ? intval($_GET['file_id']) : null;
    
    if ($fileId) {
        // Download specific file
        try {
            $stmt = $conn->prepare("SELECT filename, file_data, file_type FROM job_files WHERE id = ?");
            $stmt->execute([$fileId]);
            $file = $stmt->fetch();
            
            if (!$file) {
                sendResponse(['error' => 'File not found'], 404);
            }
            
            // Set headers for file download
            header('Content-Type: ' . $file['file_type']);
            header('Content-Disposition: attachment; filename="' . $file['filename'] . '"');
            header('Content-Length: ' . strlen($file['file_data']));
            
            echo $file['file_data'];
            exit();
        } catch(PDOException $e) {
            sendResponse(['error' => 'Failed to retrieve file: ' . $e->getMessage()], 500);
        }
    } elseif ($jobId) {
        // List files for job
        try {
            $stmt = $conn->prepare("
                SELECT id, filename, file_type, file_size, created_at 
                FROM job_files 
                WHERE job_id = ?
                ORDER BY created_at DESC
            ");
            $stmt->execute([$jobId]);
            $files = $stmt->fetchAll();
            
            sendResponse(['files' => $files]);
        } catch(PDOException $e) {
            sendResponse(['error' => 'Failed to list files: ' . $e->getMessage()], 500);
        }
    } else {
        sendResponse(['error' => 'Job ID or File ID required'], 400);
    }
}

// DELETE - Delete file (also handle via POST with action=delete for InfinityFree compatibility)
if ($method === 'DELETE' || ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'delete')) {
    $fileId = isset($_GET['file_id']) ? intval($_GET['file_id']) : null;
    
    if (!$fileId) {
        sendResponse(['error' => 'File ID required'], 400);
    }
    
    try {
        $stmt = $conn->prepare("DELETE FROM job_files WHERE id = ?");
        $stmt->execute([$fileId]);
        
        sendResponse(['success' => true]);
    } catch(PDOException $e) {
        sendResponse(['error' => 'Failed to delete file: ' . $e->getMessage()], 500);
    }
}

sendResponse(['error' => 'Invalid request method'], 405);
?>

