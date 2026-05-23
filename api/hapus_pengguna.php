<?php
include 'config.php';

header('Content-Type: application/json');

// Cek apakah user sudah login
if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Cek apakah user adalah admin
$is_admin = ($_SESSION['role'] ?? '') === 'admin';

// Cek metode request
if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $id = $_POST['id'] ?? null;

    if(empty($id)) {
        echo json_encode(['success' => false, 'message' => 'ID pengguna tidak valid']);
        exit;
    }

    // Hanya admin yang bisa menghapus user
    if (!$is_admin) {
        echo json_encode(['success' => false, 'message' => 'Hanya admin yang dapat menghapus pengguna']);
        exit;
    }

    // Cek apakah user ada
    $check_user = $pdo->prepare("SELECT nama FROM users WHERE id = ?");
    $check_user->execute([$id]);
    $user = $check_user->fetch();

    if(!$user) {
        echo json_encode(['success' => false, 'message' => 'Pengguna tidak ditemukan']);
        exit;
    }

    // Cek apakah user mencoba menghapus dirinya sendiri
    if($id == $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Tidak dapat menghapus akun sendiri']);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $result = $stmt->execute([$id]);

    if($result) {
        echo json_encode(['success' => true, 'message' => 'Pengguna ' . $user['nama'] . ' berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus pengguna']);
    }

} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>