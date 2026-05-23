<?php
include 'config.php';

header('Content-Type: application/json');

// Cek apakah user sudah login
if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Cek apakah user adalah admin untuk operasi tertentu
$is_admin = ($_SESSION['role'] ?? '') === 'admin';

// Cek metode request
if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    // Ambil data dari form
    $id = $_POST['id'] ?? null;
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $password = $_POST['password'] ?? '';

    // Validasi input
    if(empty($nama) || empty($username) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Semua field harus diisi']);
        exit;
    }

    // Validasi email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Format email tidak valid']);
        exit;
    }

    // Non-admin tidak bisa membuat user admin atau mengubah role menjadi admin
    if (!$is_admin && $role === 'admin') {
        echo json_encode(['success' => false, 'message' => 'Hanya admin yang dapat membuat atau mengubah role menjadi admin']);
        exit;
    }

    if(empty($id)) {
        // Tambah pengguna baru
        
        // Cek apakah user adalah admin untuk menambah user baru
        if (!$is_admin) {
            echo json_encode(['success' => false, 'message' => 'Hanya admin yang dapat menambah pengguna baru']);
            exit;
        }

        // Cek apakah username sudah ada
        $check_username = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check_username->execute([$username]);
        if($check_username->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Username sudah digunakan']);
            exit;
        }

        // Cek apakah email sudah ada
        $check_email = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->execute([$email]);
        if($check_email->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email sudah digunakan']);
            exit;
        }

        // Validasi password untuk user baru
        if(empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Password harus diisi untuk pengguna baru']);
            exit;
        }

        if(strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password harus minimal 6 karakter']);
            exit;
        }

        // Hash password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (nama, username, password, email, role) VALUES (?, ?, ?, ?, ?)");
        $result = $stmt->execute([$nama, $username, $password_hash, $email, $role]);
        
        if($result) {
            echo json_encode(['success' => true, 'message' => 'Pengguna berhasil ditambahkan']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menambahkan pengguna']);
        }
    } else {
        // Update pengguna yang sudah ada
        
        // Cek apakah user ada
        $check_user = $pdo->prepare("SELECT id, role FROM users WHERE id = ?");
        $check_user->execute([$id]);
        $existing_user = $check_user->fetch();
        
        if(!$existing_user) {
            echo json_encode(['success' => false, 'message' => 'Pengguna tidak ditemukan']);
            exit;
        }

        // Non-admin hanya bisa mengedit profil sendiri
        if (!$is_admin && $id != $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'Anda hanya dapat mengedit profil sendiri']);
            exit;
        }

        // Cek apakah username sudah digunakan oleh user lain
        $check_username = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check_username->execute([$username, $id]);
        if($check_username->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Username sudah digunakan']);
            exit;
        }

        // Cek apakah email sudah digunakan oleh user lain
        $check_email = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_email->execute([$email, $id]);
        if($check_email->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email sudah digunakan']);
            exit;
        }

        // Non-admin tidak bisa mengubah role user lain
        if (!$is_admin && $existing_user['role'] != $role) {
            echo json_encode(['success' => false, 'message' => 'Anda tidak dapat mengubah role']);
            exit;
        }

        if(!empty($password)) {
            // Update dengan password baru
            if(strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password harus minimal 6 karakter']);
                exit;
            }
            
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET nama = ?, username = ?, password = ?, email = ?, role = ? WHERE id = ?");
            $result = $stmt->execute([$nama, $username, $password_hash, $email, $role, $id]);
        } else {
            // Update tanpa mengubah password
            $stmt = $pdo->prepare("UPDATE users SET nama = ?, username = ?, email = ?, role = ? WHERE id = ?");
            $result = $stmt->execute([$nama, $username, $email, $role, $id]);
        }
        
        if($result) {
            echo json_encode(['success' => true, 'message' => 'Pengguna berhasil diperbarui']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui pengguna']);
        }
    }

} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>