<?php
include 'api/config.php';

// Cek jika user sudah login
if(isset($_SESSION['user_id'])) {
    // Catat logout jika ada login log ID
    if(isset($_SESSION['login_log_id'])) {
        logLogout($_SESSION['login_log_id']);
    }
    
    // Simpan info user untuk pesan
    $username = $_SESSION['username'];
    
    // Hapus semua data session
    session_unset();
    session_destroy();
    
    // Hapus cookie session jika ada
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Redirect ke halaman login dengan pesan sukses
    header("Location: index.php?logout=success&user=" . urlencode($username));
    exit;
} else {
    // Jika tidak ada session, langsung redirect ke login
    header("Location: index.php");
    exit;
}
?>