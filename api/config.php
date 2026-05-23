<?php
// Konfigurasi database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'iot_db');

// Koneksi database
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}



// Inisialisasi session
session_start();

// Fungsi untuk mendapatkan IP address user
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

// Fungsi untuk mencatat login
function logLogin($user_id, $username, $status = 'success') {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO login_logs (user_id, username, ip_address, user_agent, status) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $user_id, 
        $username, 
        getClientIP(), 
        $_SERVER['HTTP_USER_AGENT'], 
        $status
    ]);
    
    return $pdo->lastInsertId();
}

// Fungsi untuk mencatat logout
function logLogout($login_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        UPDATE login_logs 
        SET logout_time = CURRENT_TIMESTAMP 
        WHERE id = ?
    ");
    $stmt->execute([$login_id]);
}

// Fungsi untuk mencatat aksi device dengan durasi
function logDeviceAction($device_id, $action, $user_id = null) {
    global $pdo;
    
    // Jika aksi ON, catat start time
    if ($action === 'ON') {
        $stmt = $pdo->prepare("
            INSERT INTO device_logs (device_id, user_id, action, duration) 
            VALUES (?, ?, ?, 0)
        ");
        $stmt->execute([$device_id, $user_id, $action]);
        return $pdo->lastInsertId();
    } 
    // Jika aksi OFF, update log ON terakhir dengan durasi
    else if ($action === 'OFF') {
        // Cari log ON terakhir untuk perangkat ini yang belum ada durasinya
        $stmt = $pdo->prepare("
            SELECT id, timestamp 
            FROM device_logs 
            WHERE device_id = ? AND action = 'ON' AND duration = 0 
            ORDER BY timestamp DESC 
            LIMIT 1
        ");
        $stmt->execute([$device_id]);
        $lastOnLog = $stmt->fetch();
        
        if ($lastOnLog) {
            $start_time = strtotime($lastOnLog['timestamp']);
            $end_time = time();
            $duration = $end_time - $start_time;
            
            // Update durasi pada log ON
            $stmt = $pdo->prepare("
                UPDATE device_logs 
                SET duration = ?, end_time = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->execute([$duration, $lastOnLog['id']]);
            
            return $lastOnLog['id'];
        }
        
        // Jika tidak ada log ON sebelumnya, buat log OFF biasa
        $stmt = $pdo->prepare("
            INSERT INTO device_logs (device_id, user_id, action, duration) 
            VALUES (?, ?, ?, 0)
        ");
        $stmt->execute([$device_id, $user_id, $action]);
        return $pdo->lastInsertId();
    }
}

// Fungsi untuk format durasi
function formatDuration($seconds) {
    if ($seconds == 0) return '-';
    
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $seconds = $seconds % 60;
    
    if ($hours > 0) {
        return sprintf("%dh %dm %ds", $hours, $minutes, $seconds);
    } elseif ($minutes > 0) {
        return sprintf("%dm %ds", $minutes, $seconds);
    } else {
        return sprintf("%ds", $seconds);
    }
}

// Set login log ID di session jika belum ada
if(isset($_SESSION['user_id']) && !isset($_SESSION['login_log_id'])) {
    $_SESSION['login_log_id'] = logLogin($_SESSION['user_id'], $_SESSION['username']);
}
?>