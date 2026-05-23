<?php
include 'api/config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Ambil data devices dengan join ke esp_pins
$devices = $pdo->query("
    SELECT d.*, ep.pin_number, ep.pin_type, ep.description as pin_description 
    FROM devices d 
    LEFT JOIN esp_pins ep ON d.pin = ep.id 
    ORDER BY d.created_at DESC
")->fetchAll();

// Ambil pin yang tersedia dari tabel esp_pins
$available_pins = $pdo->query("
    SELECT * FROM esp_pins 
    WHERE id NOT IN (SELECT pin FROM devices WHERE pin IS NOT NULL)
    ORDER BY pin_number
")->fetchAll();

// Handle form actions
if($_POST) {
    if(isset($_POST['add_device'])) {
        $name = $_POST['name'];
        $pin = $_POST['pin'];
        $type = $_POST['type'];
        
        try {
            // Cek apakah pin sudah digunakan
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM devices WHERE pin = ?");
            $check_stmt->execute([$pin]);
            $pin_used = $check_stmt->fetchColumn();
            
            if($pin_used > 0) {
                $_SESSION['error'] = "Pin sudah digunakan! Silakan pilih pin lain.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO devices (name, pin, type, status, created_at) VALUES (?, ?, ?, 'OFF', NOW())");
                $stmt->execute([$name, $pin, $type]);
                
                $_SESSION['success'] = "Device berhasil ditambahkan!";
            }
        } catch(Exception $e) {
            $_SESSION['error'] = "Gagal menambahkan device: " . $e->getMessage();
        }
        
        header("Location: output.php");
        exit;
    }
    
    if(isset($_POST['delete_device'])) {
        $device_id = $_POST['device_id'];
        
        try {
            // Mulai transaction untuk keamanan data
            $pdo->beginTransaction();
            
            // 1. Hapus data log device terlebih dahulu
            $sql_delete_logs = "DELETE FROM device_logs WHERE device_id = ?";
            $stmt_logs = $pdo->prepare($sql_delete_logs);
            $stmt_logs->execute([$device_id]);
            
            // 2. Baru hapus device
            $sql_delete_device = "DELETE FROM devices WHERE id = ?";
            $stmt_device = $pdo->prepare($sql_delete_device);
            $stmt_device->execute([$device_id]);
            
            // Commit transaction
            $pdo->commit();
            
            $_SESSION['success'] = "Device berhasil dihapus!";
        } catch(Exception $e) {
            // Rollback transaction jika error
            $pdo->rollBack();
            $_SESSION['error'] = "Gagal menghapus device: " . $e->getMessage();
        }
        
        header("Location: output.php");
        exit;
    }
    
    if(isset($_POST['toggle_device'])) {
        $device_id = $_POST['device_id'];
        $action = $_POST['action'];
        
        $new_status = $action == 'enable' ? 'ON' : 'OFF';
        
        try {
            $stmt = $pdo->prepare("UPDATE devices SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $device_id]);
            
            $_SESSION['success'] = "Device berhasil " . ($action == 'enable' ? 'diaktifkan' : 'dinonaktifkan') . "!";
        } catch(Exception $e) {
            $_SESSION['error'] = "Gagal mengubah status device: " . $e->getMessage();
        }
        
        header("Location: output.php");
        exit;
    }

    if(isset($_POST['update_device'])) {
        $device_id = $_POST['device_id'];
        $name = $_POST['name'];
        $type = $_POST['type'];
        $active = isset($_POST['active']) ? 1 : 0;
        
        try {
            // Untuk update, pin tidak bisa diubah (sesuai permintaan)
            $stmt = $pdo->prepare("UPDATE devices SET name = ?, type = ?, active = ? WHERE id = ?");
            $stmt->execute([$name, $type, $active, $device_id]);
            
            $_SESSION['success'] = "Device berhasil diupdate!";
        } catch(Exception $e) {
            $_SESSION['error'] = "Gagal mengupdate device: " . $e->getMessage();
        }
        
        header("Location: output.php");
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
    <title>Manajemen Devices - IoT Control System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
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
        
        /* Sidebar Styles */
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
        
        /* Device Grid */
        .devices-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .device-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            padding: 25px;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.8);
            position: relative;
            overflow: hidden;
        }
        
        .device-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        
        .device-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .device-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .device-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .device-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-on {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .status-off {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .device-info {
            margin-bottom: 20px;
        }
        
        .device-info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .device-info-label {
            color: var(--gray);
        }
        
        .device-info-value {
            color: var(--dark);
            font-weight: 500;
        }
        
        .type-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }
        
        .type-input {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        
        .type-output {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .pin-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        
        .device-actions {
            display: flex;
            gap: 8px;
        }
        
        .btn-control {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 12px;
        }
        
        .btn-enable {
            background: var(--success);
            color: white;
        }
        
        .btn-disable {
            background: var(--danger);
            color: white;
        }
        
        .btn-edit {
            background: var(--info);
            color: white;
        }
        
        .btn-delete {
            background: var(--warning);
            color: white;
        }
        
        .btn-control:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            backdrop-filter: blur(4px);
        }
        
        .modal-overlay.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal {
            background: white;
            border-radius: 16px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            position: relative;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: var(--gray);
            padding: 5px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .form-input, .form-select {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: var(--transition);
        }
        
        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            margin-top: 25px;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            font-size: 14px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-secondary {
            background: var(--gray);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        /* Alert Messages */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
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
            
            .devices-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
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
            
            .devices-grid {
                grid-template-columns: 1fr;
            }
            
            .device-actions {
                flex-wrap: wrap;
            }
            
            .btn-control {
                min-width: calc(50% - 4px);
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
                <li><a href="pengguna.php"><i class="fas fa-users"></i> <span>Pengguna</span></a></li>
                <li><a href="output.php" class="active"><i class="fas fa-sliders-h"></i> <span>Devices</span></a></li>
                <li><a href="pengaturan.php"><i class="fas fa-cog"></i> <span>Pengaturan</span></a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="main-content-container">
                <div class="header">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <button class="mobile-menu-btn" id="mobileMenuBtn">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h1>Manajemen Devices</h1>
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

                <!-- Alert Messages -->
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($_SESSION['error'])): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">Total Devices</div>
                            <div class="stat-icon bg-primary">
                                <i class="fas fa-sliders-h"></i>
                            </div>
                        </div>
                        <div class="stat-value"><?php echo count($devices); ?></div>
                        <div class="stat-footer">Semua devices terdaftar</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">Devices Aktif</div>
                            <div class="stat-icon bg-success">
                                <i class="fas fa-play-circle"></i>
                            </div>
                        </div>

                        <div class="stat-value">
                            <?php 
                                $active_count = 0;
                                foreach($devices as $device) {
                                    if($device['status'] == 'ON') $active_count++;
                                }
                                echo $active_count;
                            ?>
                        </div>                        
                        <div class="stat-footer">Devices yang sedang aktif</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">Pin Tersedia</div>
                            <div class="stat-icon bg-info">
                                <i class="fas fa-microchip"></i>
                            </div>
                        </div>
                        <div class="stat-value"><?php echo count($available_pins); ?></div>
                        <div class="stat-footer">Pin yang belum digunakan</div>
                    </div>
                </div>

                <!-- Add Device Button -->
                <div style="margin-bottom: 20px;">
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Tambah Device Baru
                    </button>
                </div>

                <!-- Device Cards -->
                <div class="devices-grid">
                    <?php if(!empty($devices)): ?>
                        <?php foreach($devices as $device): ?>
                        <div class="device-card">
                            <div class="device-header">
                                <div class="device-name"><?php echo htmlspecialchars($device['name']); ?></div>
                                <span class="device-status <?php echo $device['status'] == 'ON' ? 'status-on' : 'status-off'; ?>">
                                    <i class="fas fa-<?php echo $device['status'] == 'ON' ? 'play' : 'stop'; ?>"></i>
                                    <?php echo $device['status'] == 'ON' ? 'ON' : 'OFF'; ?>
                                </span>
                            </div>
                            
                            <div class="device-info">
                                <div class="device-info-item">
                                    <span class="device-info-label">Pin:</span>
                                    <span class="device-info-value">
                                        <span class="pin-badge">
                                            <i class="fas fa-microchip"></i>
                                            <?php echo $device['pin_number'] ? $device['pin_number'] : $device['pin']; ?>
                                            <?php if($device['pin_type']): ?>
                                                (<?php echo $device['pin_type']; ?>)
                                            <?php endif; ?>
                                        </span>
                                    </span>
                                </div>
                                <div class="device-info-item">
                                    <span class="device-info-label">Tipe:</span>
                                    <span class="device-info-value">
                                        <span class="type-badge <?php echo 'type-' . strtolower($device['type']); ?>">
                                            <i class="fas fa-<?php echo $device['type'] == 'input' ? 'sign-in-alt' : 'sign-out-alt'; ?>"></i>
                                            <?php echo ucfirst($device['type']); ?>
                                        </span>
                                    </span>
                                </div>
                               
                                <div class="device-info-item">
                                    <span class="device-info-label">Aktif:</span>
                                    <span class="device-info-value"><?php echo $device['active'] ? 'Ya' : 'Tidak'; ?></span>
                                </div>
                                <div class="device-info-item">
                                    <span class="device-info-label">Dibuat:</span>
                                    <span class="device-info-value"><?php echo date('d/m/Y H:i', strtotime($device['created_at'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="device-actions">
                                <button type="button" class="btn-control btn-edit" onclick="editDevice(<?php echo htmlspecialchars(json_encode($device)); ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                
                                <form method="POST" style="display: inline; flex: 1;">
                                    <input type="hidden" name="device_id" value="<?php echo $device['id']; ?>">
                                    <button type="submit" name="delete_device" class="btn-control btn-delete" 
                                            onclick="return confirm('Apakah Anda yakin ingin menghapus device <?php echo htmlspecialchars($device['name']); ?>? Semua data log device juga akan dihapus.')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-sliders-h"></i>
                            <h3>Belum Ada Devices</h3>
                            <p>Tambahkan device pertama Anda untuk memulai</p>
                            <button class="btn btn-primary" onclick="openAddModal()" style="margin-top: 16px;">
                                <i class="fas fa-plus"></i> Tambah Device
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Device Modal -->
    <div class="modal-overlay" id="addModal">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-title">Tambah Device Baru</div>
                <button class="close-modal" onclick="closeAddModal()">&times;</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Nama Device</label>
                    <input type="text" name="name" class="form-input" placeholder="Masukkan nama device" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Pin</label>
                    <select name="pin" class="form-select" required>
                        <option value="">Pilih Pin</option>
                        <?php foreach($available_pins as $pin): ?>
                            <option value="<?php echo $pin['id']; ?>">
                                <?php echo $pin['pin_number']; ?> (<?php echo $pin['pin_type']; ?>)
                                <?php if($pin['description']): ?>
                                    - <?php echo $pin['description']; ?>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color: var(--gray); margin-top: 5px; display: block;">
                        Pilih pin yang tersedia dari ESP
                    </small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tipe Device</label>
                    <select name="type" class="form-select" required>
                        <option value="">Pilih tipe device</option>
                        <option value="input">Input</option>
                        <option value="output">Output</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeAddModal()">Batal</button>
                    <button type="submit" name="add_device" class="btn btn-primary">Simpan Device</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Device Modal -->
    <div class="modal-overlay" id="editModal">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-title">Edit Device</div>
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="device_id" id="edit_device_id">
                <div class="form-group">
                    <label class="form-label">Nama Device</label>
                    <input type="text" name="name" id="edit_name" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Pin</label>
                    <input type="text" id="edit_pin_display" class="form-input" disabled style="background-color: #f8f9fa;">
                    <small style="color: var(--gray); margin-top: 5px; display: block;">
                        Pin tidak dapat diubah setelah device dibuat
                    </small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tipe Device</label>
                    <select name="type" id="edit_type" class="form-select" required>
                        <option value="input">Input</option>
                        <option value="output">Output</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <input type="checkbox" name="active" id="edit_active" value="1"> Device Aktif
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Batal</button>
                    <button type="submit" name="update_device" class="btn btn-primary">Update Device</button>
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
        
        // Modal Functions
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        function editDevice(device) {
            document.getElementById('edit_device_id').value = device.id;
            document.getElementById('edit_name').value = device.name;
            document.getElementById('edit_pin_display').value = device.pin_number ? 
                device.pin_number + ' (' + device.pin_type + ')' : 
                'Pin ' + device.pin;
            document.getElementById('edit_type').value = device.type;
            document.getElementById('edit_active').checked = device.active == 1;
            
            document.getElementById('editModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        // Close modal when clicking outside
        document.getElementById('addModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddModal();
            }
        });
        
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });
        
        // Initialize on load
        document.addEventListener('DOMContentLoaded', function() {
            initSidebar();
        });
    </script>
</body>
</html>