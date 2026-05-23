<?php
include 'api/config.php';

// Validasi sesi pengguna
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Cek apakah user adalah admin
$is_admin = ($_SESSION['role'] ?? '') === 'admin';

// Ambil data pengguna
$users = $pdo->query("SELECT * FROM users")->fetchAll();

// Hitung statistik pengguna
$admin_count = 0;
$user_count = 0;
foreach($users as $user) {
    if($user['role'] == 'admin') {
        $admin_count++;
    } else if($user['role'] == 'user') {
        $user_count++;
    }
}

// PROSES HAPUS PENGGUNA
if(isset($_POST['delete_user'])) {
    if(!$is_admin) {
        $_SESSION['error'] = "Anda tidak memiliki akses untuk menghapus pengguna!";
        header("Location: pengguna.php");
        exit;
    }
    
    $user_id = $_POST['user_id'];
    
    // Cek apakah user mencoba menghapus dirinya sendiri
    if($user_id == $_SESSION['user_id']) {
        $_SESSION['error'] = "Anda tidak dapat menghapus akun sendiri!";
        header("Location: pengguna.php");
        exit;
    }
    
    try {
        // Mulai transaction
        $pdo->beginTransaction();
        
        // 1. Hapus data log login terlebih dahulu
        $sql_delete_logs = "DELETE FROM login_logs WHERE user_id = ?";
        $stmt_logs = $pdo->prepare($sql_delete_logs);
        $stmt_logs->execute([$user_id]);
        
        // 2. Baru hapus user
        $sql_delete_user = "DELETE FROM users WHERE id = ?";
        $stmt_user = $pdo->prepare($sql_delete_user);
        $stmt_user->execute([$user_id]);
        
        // Commit transaction
        $pdo->commit();
        
        $_SESSION['success'] = "User berhasil dihapus!";
        header("Location: pengguna.php");
        exit;
        
    } catch (PDOException $e) {
        // Rollback transaction jika error
        $pdo->rollBack();
        $_SESSION['error'] = "Gagal menghapus user: " . $e->getMessage();
        header("Location: pengguna.php");
        exit;
    }
}

// Logout
if(isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - IoT Control System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Kode CSS yang sudah ada sebelumnya */
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --sidebar-width: 250px;
            --sidebar-collapsed: 70px;
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        html, body {
            height: 100%;
            background: linear-gradient(135deg, #f5f7fb 0%, #e4e8f0 100%);
            color: #333;
            overflow-x: hidden;
        }
        
        .dashboard {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }
        
        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: var(--transition);
            z-index: 1000;
            left: 0;
            top: 0;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar.collapsed {
            width: var(--sidebar-collapsed);
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 60px;
        }
        
        .sidebar-header h2 {
            font-size: 22px;
            display: flex;
            align-items: center;
            white-space: nowrap;
            overflow: hidden;
        }
        
        .sidebar.collapsed .sidebar-header h2 span {
            display: none;
        }
        
        .toggle-sidebar {
            background: none;
            border: none;
            color: white;
            font-size: 18px;
            cursor: pointer;
            padding: 5px;
            border-radius: 5px;
            transition: var(--transition);
            min-width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .toggle-sidebar:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: var(--transition);
            white-space: nowrap;
            overflow: hidden;
            position: relative;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 4px solid white;
        }
        
        .sidebar.collapsed .sidebar-menu a span {
            display: none;
        }
        
        .sidebar-menu i {
            margin-right: 15px;
            width: 20px;
            text-align: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        
        .sidebar.collapsed .sidebar-menu i {
            margin-right: 0;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: var(--transition);
            min-height: 100vh;
            width: calc(100% - var(--sidebar-width));
        }
        
        .sidebar.collapsed ~ .main-content {
            margin-left: var(--sidebar-collapsed);
            width: calc(100% - var(--sidebar-collapsed));
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 15px 0;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .header h1 {
            color: var(--dark);
            font-size: clamp(24px, 3vw, 32px);
            font-weight: 700;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .user-info span {
            color: var(--gray);
            font-size: 14px;
        }
        
        .btn-logout {
            background: var(--danger);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            box-shadow: 0 4px 6px rgba(239, 68, 68, 0.2);
        }
        
        .btn-logout:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(239, 68, 68, 0.3);
        }
        
        .mobile-menu-btn {
            display: none;
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
            transition: var(--transition);
            box-shadow: 0 4px 6px rgba(102, 126, 234, 0.2);
        }
        
        .mobile-menu-btn:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }
        
        /* User Role Indicator */
        .user-role-indicator {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(59, 130, 246, 0.2));
            color: var(--info);
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }

        .user-role-indicator.admin {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.2));
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .user-role-indicator.user {
            background: linear-gradient(135deg, rgba(107, 114, 128, 0.1), rgba(107, 114, 128, 0.2));
            color: var(--gray);
            border: 1px solid rgba(107, 114, 128, 0.3);
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            padding: 25px;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.8);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .stat-title {
            font-size: 16px;
            color: var(--gray);
            font-weight: 500;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        
        .bg-primary { background: linear-gradient(135deg, var(--primary), var(--secondary)); }
        .bg-success { background: linear-gradient(135deg, var(--success), #34d399); }
        .bg-warning { background: linear-gradient(135deg, var(--warning), #fbbf24); }
        .bg-info { background: linear-gradient(135deg, var(--info), #60a5fa); }
        
        .stat-value {
            font-size: clamp(28px, 4vw, 36px);
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--dark);
            line-height: 1.2;
        }
        
        .stat-footer {
            font-size: 14px;
            color: var(--gray);
        }
        
        /* Table Container */
        .table-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            padding: 25px;
            position: relative;
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .table-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .table-title {
            font-size: clamp(18px, 2vw, 22px);
            color: var(--dark);
            font-weight: 600;
        }
        
        .table-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 14px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 6px rgba(102, 126, 234, 0.2);
        }
        
        .btn-success {
            background: var(--success);
            color: white;
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 8px rgba(0, 0, 0, 0.15);
        }
        
        /* Modern Table */
        .modern-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 15px;
        }
        
        .modern-table th {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 16px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            font-size: 14px;
            border-bottom: 2px solid #e2e8f0;
            position: sticky;
            top: 0;
        }
        
        .modern-table td {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
            transition: var(--transition);
            vertical-align: middle;
        }
        
        .modern-table tr {
            transition: var(--transition);
        }
        
        .modern-table tr:hover {
            background: #f8fafc;
            transform: scale(1.01);
        }
        
        .modern-table tr:last-child td {
            border-bottom: none;
        }
        
        /* User Avatar */
        .user-avatar {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
            flex-shrink: 0;
        }
        
        .user-info-small {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--dark);
            font-size: 14px;
        }
        
        .user-email {
            font-size: 12px;
            color: var(--gray);
            margin-top: 2px;
        }
        
        /* Role Badge */
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .role-admin {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(59, 130, 246, 0.2));
            color: var(--info);
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        
        .role-user {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.2));
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }
        
        .btn-action {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-edit {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(59, 130, 246, 0.2));
            color: var(--info);
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        
        .btn-delete {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(239, 68, 68, 0.2));
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .btn-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        /* Status Indicator */
        .status-indicator {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }
        
        .status-active {
            background: var(--success);
        }
        
        .status-inactive {
            background: var(--gray);
        }
        
        /* Search and Filter */
        .table-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .search-box {
            position: relative;
            flex: 1;
            max-width: 300px;
        }
        
        .search-input {
            width: 100%;
            padding: 12px 40px 12px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: var(--transition);
            background: white;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .search-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }
        
        .filter-select {
            padding: 12px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            background: white;
            cursor: pointer;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1100;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(2px);
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            animation: modalSlideIn 0.3s ease-out;
        }
        
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .modal-header {
            padding: 25px 30px 15px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-title {
            font-size: 22px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--gray);
            cursor: pointer;
            transition: var(--transition);
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .close-modal:hover {
            background-color: #f1f5f9;
            color: var(--dark);
        }
        
        .modal-body {
            padding: 25px 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: var(--transition);
            background: white;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            background: white;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-row {
            display: flex;
            gap: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .modal-footer {
            padding: 15px 30px 25px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }
        
        .btn-secondary {
            background: #f1f5f9;
            color: var(--dark);
            border: 1px solid #e2e8f0;
        }
        
        .btn-secondary:hover {
            background: #e2e8f0;
        }
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
        }
        
        .password-container {
            position: relative;
        }
        
        /* Notification Styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            z-index: 9999;
            animation: slideInRight 0.3s ease;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 300px;
        }
        
        .notification.success {
            background: var(--success);
        }
        
        .notification.error {
            background: var(--danger);
        }
        
        .notification .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 18px;
            cursor: pointer;
            margin-left: auto;
        }
        
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
                box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
            }
            
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 15px;
            }
            
            .mobile-menu-btn {
                display: block;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                gap: 15px;
            }
            
            .table-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .table-actions {
                width: 100%;
                justify-content: flex-start;
            }
            
            .modal-content {
                width: 95%;
                margin: 20px;
            }
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .user-info {
                width: 100%;
                justify-content: space-between;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .modern-table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
            
            .table-controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box {
                max-width: 100%;
            }
            
            .user-avatar {
                min-width: 150px;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 5px;
            }
            
            .btn-action {
                font-size: 11px;
                padding: 6px 10px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .modal-header, .modal-body, .modal-footer {
                padding: 20px;
            }
        }
        
        /* Overlay untuk mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            backdrop-filter: blur(2px);
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        /* Header Title */
        .header-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar Overlay untuk Mobile -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>
        
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>
                    <i class="fas fa-bolt"></i>
                    <span>IoT Dashboard</span>
                </h2>
                <button class="toggle-sidebar" id="toggleSidebar">
                    <i class="fas fa-chevron-left"></i>
                </button>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-home"></i> <span>Beranda</span></a></li>
                <li><a href="perangkat.php"><i class="fas fa-plug"></i> <span>Kontrol Perangkat</span></a></li>                
                <li><a href="riwayat.php"><i class="fas fa-chart-bar"></i> <span>Riwayat</span></a></li>
                <li><a href="pengguna.php" class="active"><i class="fas fa-users"></i> <span>Pengguna</span></a></li>
                <li><a href="output.php"><i class="fas fa-sliders-h"></i> <span>Devices</span></a></li>
                <li><a href="pengaturan.php"><i class="fas fa-cog"></i> <span>Pengaturan</span></a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="main-content-container">
                <div class="header">
                    <div class="header-title">
                        <button class="mobile-menu-btn" id="mobileMenuBtn">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h1>Manajemen Pengguna</h1>
                    </div>
                    <div class="user-info">
                        <span>Halo, <strong><?php echo htmlspecialchars($_SESSION['nama']); ?></strong></span>
                        <span class="user-role-indicator <?php echo $_SESSION['role'] ?? 'user'; ?>">
                            <i class="fas fa-<?php echo ($_SESSION['role'] ?? 'user') === 'admin' ? 'shield-alt' : 'user'; ?>"></i>
                            <?php echo ucfirst($_SESSION['role'] ?? 'user'); ?>
                        </span>
                        <a href="?logout=1" class="btn-logout">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>

                <!-- Notifications -->
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="notification success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $_SESSION['success']; ?>
                        <button class="close-btn">&times;</button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if(isset($_SESSION['error'])): ?>
                    <div class="notification error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $_SESSION['error']; ?>
                        <button class="close-btn">&times;</button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">Total Pengguna</div>
                            <div class="stat-icon bg-primary">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                        <div class="stat-value"><?php echo count($users); ?></div>
                        <div class="stat-footer">Semua pengguna terdaftar</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">Admin</div>
                            <div class="stat-icon bg-success">
                                <i class="fas fa-user-shield"></i>
                            </div>
                        </div>
                        <div class="stat-value"><?php echo $admin_count; ?></div>
                        <div class="stat-footer">Pengguna dengan akses penuh</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">User Biasa</div>
                            <div class="stat-icon bg-info">
                                <i class="fas fa-user"></i>
                            </div>
                        </div>
                        <div class="stat-value"><?php echo $user_count; ?></div>
                        <div class="stat-footer">Pengguna dengan akses terbatas</div>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="table-container">
                    <div class="table-header">
                        <div class="table-title">Daftar Pengguna Sistem</div>
                        <div class="table-actions">
                            <?php if($is_admin): ?>
                            <button class="btn btn-primary" id="btnTambahPengguna">
                                <i class="fas fa-plus"></i> Tambah Pengguna
                            </button>
                            <?php endif; ?>
                            <button class="btn btn-success">
                                <i class="fas fa-file-export"></i> Export
                            </button>
                        </div>
                    </div>
                    
                    <!-- Table Controls -->
                    <div class="table-controls">
                        <div class="search-box">
                            <input type="text" class="search-input" placeholder="Cari pengguna...">
                            <i class="fas fa-search search-icon"></i>
                        </div>
                        <select class="filter-select">
                            <option value="">Semua Role</option>
                            <option value="admin">Admin</option>
                            <option value="user">User</option>
                        </select>
                    </div>
                    
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>Nama Lengkap</th>
                                <th>Pengguna</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Tanggal Bergabung</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(!empty($users)): ?>
                                <?php foreach($users as $user): ?>
                                <tr>
                                    <td>
                                        <div class="user-avatar">
                                            <div class="avatar">
                                                <?php echo strtoupper(substr($user['nama'], 0, 1)); ?>
                                            </div>
                                            <div class="user-info-small">
                                                <div class="user-name"><?php echo htmlspecialchars(ucfirst($user['nama'])); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="user-info-small">
                                            <div class="user-name"><?php echo htmlspecialchars($user['username']); ?></div>
                                            <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="role-badge <?php echo $user['role'] == 'admin' ? 'role-admin' : 'role-user'; ?>">
                                            <i class="fas fa-<?php echo $user['role'] == 'admin' ? 'shield-alt' : 'user'; ?>"></i>
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="status-indicator">
                                            <div class="status-dot status-active"></div>
                                            <span>Aktif</span>
                                        </div>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-edit" data-id="<?php echo $user['id']; ?>">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <?php if($is_admin && $user['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna <?php echo htmlspecialchars($user['nama']); ?>? Semua data log loginnya juga akan dihapus.')">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="delete_user" class="btn-action btn-delete">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px;">
                                        <div style="color: var(--gray); font-size: 16px;">
                                            <i class="fas fa-users" style="font-size: 48px; margin-bottom: 16px; opacity: 0.5;"></i>
                                            <br>
                                            Tidak ada data pengguna
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah/Edit Pengguna -->
    <div class="modal" id="userModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Tambah Pengguna Baru</h3>
                <button class="close-modal" id="closeModal">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="userForm" method="post" action="api/simpan_pengguna.php">
                <div class="modal-body">
                    <input type="hidden" name="id" id="userId">
                    <div class="form-group">
                        <label for="nama" class="form-label">Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" class="form-control" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" id="username" name="username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="role" class="form-label">Role</label>
                        <select id="role" name="role" class="form-select" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="password-container">
                            <input type="password" id="password" name="password" class="form-control">
                            <button type="button" class="password-toggle" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                        <div class="password-container">
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                            <button type="button" class="password-toggle" id="toggleConfirmPassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="cancelModal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="saveUser">Simpan</button>
                </div>
            </form>
        </div>
    </div>

   <script>
    // Sidebar Toggle
    const sidebar = document.getElementById('sidebar');
    const toggleSidebar = document.getElementById('toggleSidebar');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    
    // Initialize sidebar state
    function initSidebar() {
        const isMobile = window.innerWidth <= 1024;
        if (isMobile) {
            sidebar.classList.remove('collapsed');
            sidebar.classList.remove('mobile-open');
        } else {
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed) {
                sidebar.classList.add('collapsed');
                toggleSidebar.querySelector('i').className = 'fas fa-chevron-right';
            }
        }
    }
    
    // Toggle sidebar desktop
    toggleSidebar.addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        const icon = this.querySelector('i');
        if(sidebar.classList.contains('collapsed')) {
            icon.className = 'fas fa-chevron-right';
            localStorage.setItem('sidebarCollapsed', 'true');
        } else {
            icon.className = 'fas fa-chevron-left';
            localStorage.setItem('sidebarCollapsed', 'false');
        }
    });
    
    // Toggle sidebar mobile
    mobileMenuBtn.addEventListener('click', function() {
        sidebar.classList.add('mobile-open');
        sidebarOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    });
    
    // Close sidebar when overlay is clicked
    sidebarOverlay.addEventListener('click', function() {
        sidebar.classList.remove('mobile-open');
        this.classList.remove('active');
        document.body.style.overflow = 'auto';
    });
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        if (window.innerWidth <= 1024 && 
            !sidebar.contains(event.target) && 
            !mobileMenuBtn.contains(event.target) &&
            sidebar.classList.contains('mobile-open')) {
            sidebar.classList.remove('mobile-open');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
    });
    
    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 1024) {
            sidebar.classList.remove('mobile-open');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        initSidebar();
    });
    
    // Modal functionality
    const userModal = document.getElementById('userModal');
    const btnTambahPengguna = document.getElementById('btnTambahPengguna');
    const closeModal = document.getElementById('closeModal');
    const cancelModal = document.getElementById('cancelModal');
    const modalTitle = document.getElementById('modalTitle');
    const userForm = document.getElementById('userForm');
    const togglePassword = document.getElementById('togglePassword');
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    // Initialize on load
    document.addEventListener('DOMContentLoaded', function() {
        initSidebar();
        initTableFunctionality();
        
        // Auto-hide notifications after 5 seconds
        const notifications = document.querySelectorAll('.notification');
        notifications.forEach(notification => {
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => notification.remove(), 300);
                }
            }, 5000);
        });
        
        // Close notification buttons
        document.querySelectorAll('.notification .close-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const notification = this.closest('.notification');
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            });
        });
    });

    // Cek jika tombol tambah pengguna tidak ada (user bukan admin)
    if (!btnTambahPengguna) {
        console.log('User is not admin, tambah pengguna button hidden');
    } else {
        // Reset form when opening modal for new user
        btnTambahPengguna.addEventListener('click', function() {
            console.log('Tambah pengguna clicked');
            modalTitle.textContent = 'Tambah Pengguna Baru';
            userForm.reset();
            document.getElementById('userId').value = '';
            
            // Make password fields required for new users
            document.getElementById('password').setAttribute('required', 'required');
            document.getElementById('confirm_password').setAttribute('required', 'required');
            
            // Remove password note if exists
            removePasswordNote();
            
            userModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    }
    
    // Close modal
    function closeUserModal() {
        userModal.classList.remove('active');
        document.body.style.overflow = 'auto';
        
        // Reset password requirements
        document.getElementById('password').removeAttribute('required');
        document.getElementById('confirm_password').removeAttribute('required');
        
        // Remove password note
        removePasswordNote();
        
        // Enable role select
        const roleSelect = document.getElementById('role');
        roleSelect.disabled = false;
        roleSelect.title = '';
    }
    
    closeModal.addEventListener('click', closeUserModal);
    cancelModal.addEventListener('click', closeUserModal);
    
    // Close modal when clicking outside
    userModal.addEventListener('click', function(event) {
        if (event.target === userModal) {
            closeUserModal();
        }
    });
    
    // Toggle password visibility
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        this.querySelector('i').classList.toggle('fa-eye');
        this.querySelector('i').classList.toggle('fa-eye-slash');
    });
    
    toggleConfirmPassword.addEventListener('click', function() {
        const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        confirmPasswordInput.setAttribute('type', type);
        this.querySelector('i').classList.toggle('fa-eye');
        this.querySelector('i').classList.toggle('fa-eye-slash');
    });
    
    // Form validation and submission
    userForm.addEventListener('submit', function(event) {
        event.preventDefault();
        
        const userId = document.getElementById('userId').value;
        const isNewUser = !userId;
        
        // Validate required fields
        const nama = document.getElementById('nama').value.trim();
        const username = document.getElementById('username').value.trim();
        const email = document.getElementById('email').value.trim();
        
        if (!nama || !username || !email) {
            showAlert('error', 'Semua field harus diisi!');
            return;
        }
        
        // Validate email format
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            showAlert('error', 'Format email tidak valid!');
            return;
        }
        
        // Validate password for new users
        if (isNewUser) {
            if (!passwordInput.value) {
                showAlert('error', 'Password harus diisi untuk pengguna baru!');
                return;
            }
            if (passwordInput.value.length < 6) {
                showAlert('error', 'Password harus minimal 6 karakter!');
                return;
            }
        }
        
        // Validate password match if password is provided
        if (passwordInput.value && passwordInput.value !== confirmPasswordInput.value) {
            showAlert('error', 'Password dan Konfirmasi Password tidak cocok!');
            return;
        }
        
        // Show loading state
        const saveButton = document.getElementById('saveUser');
        const originalText = saveButton.innerHTML;
        saveButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
        saveButton.disabled = true;
        
        // Prepare form data
        const formData = new FormData(this);
        
        // Send AJAX request
        fetch('api/simpan_pengguna.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success) {
                showAlert('success', data.message);
                closeUserModal();
                // Reload page to show updated data
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showAlert('error', data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('error', 'Terjadi kesalahan saat menyimpan data: ' + error.message);
        })
        .finally(() => {
            // Restore button state
            saveButton.innerHTML = originalText;
            saveButton.disabled = false;
        });
    });
    
    // Edit user functionality
    function initEditUserButtons() {
        const editButtons = document.querySelectorAll('.btn-edit');
        console.log('Found edit buttons:', editButtons.length);
        
        editButtons.forEach(button => {
            // Remove existing event listeners
            button.replaceWith(button.cloneNode(true));
        });

        // Re-select buttons after cloning
        const newEditButtons = document.querySelectorAll('.btn-edit');
        
        newEditButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const userId = this.getAttribute('data-id');
                console.log('Edit button clicked for user ID:', userId);
                
                if (!userId) {
                    showAlert('error', 'User ID tidak valid');
                    return;
                }
                
                // Show loading state
                modalTitle.textContent = 'Memuat Data...';
                userModal.classList.add('active');
                document.body.style.overflow = 'hidden';
                
                // Fetch user data
                fetch(`api/get_pengguna.php?id=${encodeURIComponent(userId)}`)
                    .then(response => {
                        console.log('Fetch response status:', response.status);
                        if (!response.ok) {
                            throw new Error('Network response was not ok: ' + response.status);
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log('User data response:', data);
                        if (data.success && data.data) {
                            modalTitle.textContent = 'Edit Pengguna';
                            document.getElementById('userId').value = data.data.id;
                            document.getElementById('nama').value = data.data.nama || '';
                            document.getElementById('username').value = data.data.username || '';
                            document.getElementById('email').value = data.data.email || '';
                            document.getElementById('role').value = data.data.role || 'user';
                            
                            // Non-admin tidak bisa mengubah role
                            const roleSelect = document.getElementById('role');
                            const isAdmin = <?php echo $is_admin ? 'true' : 'false'; ?>;
                            if (!isAdmin) {
                                roleSelect.disabled = true;
                                roleSelect.title = 'Hanya admin yang dapat mengubah role';
                            } else {
                                roleSelect.disabled = false;
                                roleSelect.title = '';
                            }
                            
                            // Clear password fields for editing
                            document.getElementById('password').value = '';
                            document.getElementById('confirm_password').value = '';
                            
                            // Make password fields optional for editing
                            document.getElementById('password').removeAttribute('required');
                            document.getElementById('confirm_password').removeAttribute('required');
                            
                            // Add note about password
                            addPasswordNote();
                        } else {
                            showAlert('error', data.message || 'Gagal memuat data pengguna');
                            closeUserModal();
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching user data:', error);
                        showAlert('error', 'Terjadi kesalahan saat memuat data: ' + error.message);
                        closeUserModal();
                    });
            });
        });
    }
    
    // Add password note for edit mode
    function addPasswordNote() {
        // Remove existing note
        removePasswordNote();
        
        // Add note below password field
        const passwordGroup = document.querySelector('.form-group:nth-last-child(2)');
        if (passwordGroup) {
            const note = document.createElement('div');
            note.className = 'password-note';
            note.style.cssText = `
                font-size: 12px;
                color: #64748b;
                margin-top: 5px;
                font-style: italic;
            `;
            note.textContent = 'Kosongkan password jika tidak ingin mengubahnya';
            passwordGroup.appendChild(note);
        }
    }
    
    // Remove password note
    function removePasswordNote() {
        const existingNote = document.querySelector('.password-note');
        if (existingNote) {
            existingNote.remove();
        }
    }
    
    // Initialize table functionality
    function initTableFunctionality() {
        console.log('Initializing table functionality...');
        initEditUserButtons();
        initSearchFunctionality();
        initFilterFunctionality();
    }
    
    // Search functionality
    function initSearchFunctionality() {
        const searchInput = document.querySelector('.search-input');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = document.querySelectorAll('.modern-table tbody tr');
                
                rows.forEach(row => {
                    const userName = row.querySelector('.user-name').textContent.toLowerCase();
                    const userEmail = row.querySelector('.user-email').textContent.toLowerCase();
                    const userUsername = row.cells[1].querySelector('.user-name').textContent.toLowerCase();
                    
                    if (userName.includes(searchTerm) || userEmail.includes(searchTerm) || userUsername.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
    }
    
    // Filter functionality
    function initFilterFunctionality() {
        const filterSelect = document.querySelector('.filter-select');
        if (filterSelect) {
            filterSelect.addEventListener('change', function() {
                const selectedRole = this.value;
                const rows = document.querySelectorAll('.modern-table tbody tr');
                
                rows.forEach(row => {
                    const userRole = row.querySelector('.role-badge').textContent.toLowerCase().trim();
                    
                    if (!selectedRole || userRole === selectedRole) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
    }
    
    // Custom alert function
    function showAlert(type, message) {
        // Remove existing alerts
        const existingAlert = document.querySelector('.custom-alert');
        if (existingAlert) {
            existingAlert.remove();
        }
        
        // Create alert element
        const alert = document.createElement('div');
        alert.className = `custom-alert alert-${type}`;
        alert.innerHTML = `
            <div class="alert-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
                <button class="alert-close">&times;</button>
            </div>
        `;
        
        // Add styles
        alert.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            background: ${type === 'success' ? '#10b981' : '#ef4444'};
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            animation: slideInRight 0.3s ease;
        `;
        
        alert.querySelector('.alert-content').style.cssText = `
            display: flex;
            align-items: center;
            gap: 10px;
        `;
        
        alert.querySelector('.alert-close').style.cssText = `
            background: none;
            border: none;
            color: white;
            font-size: 18px;
            cursor: pointer;
            margin-left: auto;
        `;
        
        // Add to document
        document.body.appendChild(alert);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (alert.parentNode) {
                alert.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
        
        // Close button event
        alert.querySelector('.alert-close').addEventListener('click', () => {
            alert.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => alert.remove(), 300);
        });
        
        // Add keyframes for animation
        if (!document.querySelector('#alert-styles')) {
            const style = document.createElement('style');
            style.id = 'alert-styles';
            style.textContent = `
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                @keyframes slideOutRight {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
            `;
            document.head.appendChild(style);
        }
    }
    
    // Handle Escape key to close modal
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && userModal.classList.contains('active')) {
            closeUserModal();
        }
    });
</script>
</body>
</html>