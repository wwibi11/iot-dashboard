<?php
include 'config.php';

// Start session untuk akses user_id
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Cek apakah user sudah login
if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

try {
    $id = $_GET['id'] ?? null;

    if(empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID pengguna tidak valid']);
        exit;
    }

    // Debug: log the request
    error_log("Fetching user data for ID: " . $id);

    $stmt = $pdo->prepare("SELECT id, nama, username, email, role FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if($user) {
        echo json_encode([
            'success' => true, 
            'data' => $user
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Pengguna tidak ditemukan'
        ]);
    }

} catch(PDOException $e) {
    error_log("Database error in get_pengguna.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch(Exception $e) {
    error_log("General error in get_pengguna.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>