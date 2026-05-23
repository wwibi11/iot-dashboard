<?php
include 'api/onfig.php';

// Cek login
if(!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari POST
    $device_id = isset($_POST['device_id']) ? intval($_POST['device_id']) : 0;
    $action = isset($_POST['action']) ? ($_POST['action'] === 'ON' ? 'ON' : 'OFF') : 'OFF';
    
    if($device_id <= 0) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid device ID']);
        exit;
    }
    
    try {
        // Update status perangkat
        $stmt = $pdo->prepare("UPDATE devices SET status = ? WHERE id = ?");
        $result = $stmt->execute([$action, $device_id]);
        
        if($result) {
            // Catat log aktivitas
            $stmt = $pdo->prepare("INSERT INTO device_logs (device_id, action) VALUES (?, ?)");
            $stmt->execute([$device_id, $action]);
            
            // Ambil nama perangkat untuk response
            $stmt = $pdo->prepare("SELECT name FROM devices WHERE id = ?");
            $stmt->execute([$device_id]);
            $device = $stmt->fetch();
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => "Perangkat {$device['name']} berhasil di{$action}",
                'device_id' => $device_id,
                'action' => $action
            ]);
        } else {
            throw new Exception('Gagal update database');
        }
        
    } catch(Exception $e) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Method not allowed']);
}
?>