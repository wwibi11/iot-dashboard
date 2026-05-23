<?php
include 'api/config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Ambil data perangkat dari database
$devices = $pdo->query("SELECT * FROM devices ORDER BY id")->fetchAll();

// Update device status jika ada request AJAX
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['device_id']) && isset($_POST['action'])) {
    $device_id = intval($_POST['device_id']);
    $action = $_POST['action'] === 'ON' ? 'ON' : 'OFF';
    
    try {
        // Update status perangkat
        $stmt = $pdo->prepare("UPDATE devices SET status = ? WHERE id = ?");
        $stmt->execute([$action, $device_id]);
        
        // Catat log aktivitas DENGAN DURASI
        logDeviceAction($device_id, $action, $_SESSION['user_id']);
        
        // Response JSON untuk AJAX
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Perangkat berhasil dikontrol']);
        exit;
        
    } catch(Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Gagal mengontrol perangkat']);
        exit;
    }
}

// Kontrol massal
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action'])) {
    $bulk_action = $_POST['bulk_action'];
    $action = ($bulk_action == 'all_on') ? 'ON' : 'OFF';
    
    try {
        // Update semua perangkat
        $stmt = $pdo->prepare("UPDATE devices SET status = ?");
        $stmt->execute([$action]);
        
        // Catat log untuk semua perangkat DENGAN USER ID
        foreach($devices as $device) {
            logDeviceAction($device['id'], $action, $_SESSION['user_id']);
        }
        
        header("Location: perangkat.php?success=bulk");
        exit;
        
    } catch(Exception $e) {
        header("Location: perangkat.php?error=bulk");
        exit;
    }
}

// Hitung statistik
$total_devices = count($devices);
$active_devices = 0;
$inactive_devices = 0;

foreach($devices as $device) {
    if($device['status'] == 'ON') $active_devices++;
    else $inactive_devices++;
}

// Hitung total durasi ON hari ini
$totalDurationToday = $pdo->query("
    SELECT SUM(duration) as total_duration 
    FROM device_logs 
    WHERE action = 'ON' AND DATE(timestamp) = CURDATE()
")->fetch()['total_duration'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontrol Perangkat - IoT System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
            --light: #f8f9fa;
            --dark: #343a40;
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
            background-color: #f5f7fb;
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
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: var(--transition);
            z-index: 1000;
            left: 0;
            top: 0;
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
            background: #f5f7fb;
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
            border-bottom: 1px solid #eaeaea;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .header h1 {
            color: var(--dark);
            font-size: clamp(24px, 3vw, 32px);
            font-weight: 600;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .user-info span {
            color: #666;
            font-size: 14px;
        }
        
        .btn-logout {
            background: var(--danger);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }
        
        .btn-logout:hover {
            background: #c82333;
            transform: translateY(-1px);
        }
        
        .mobile-menu-btn {
            display: none;
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 12px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 18px;
            transition: var(--transition);
        }
        
        .mobile-menu-btn:hover {
            background: var(--secondary);
        }
        
        /* Cards */
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
            width: 100%;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            padding: 25px;
            transition: var(--transition);
            border: 1px solid #f0f0f0;
            height: 100%;
            min-height: 180px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .card-title {
            font-size: 16px;
            color: #666;
            font-weight: 500;
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            flex-shrink: 0;
        }
        
        .bg-primary { background: linear-gradient(135deg, var(--primary), var(--secondary)); }
        .bg-success { background: linear-gradient(135deg, var(--success), #20c997); }
        .bg-warning { background: linear-gradient(135deg, var(--warning), #fd7e14); }
        
        .card-value {
            font-size: clamp(28px, 4vw, 36px);
            font-weight: 700;
            margin-bottom: 10px;
            color: #333;
            line-height: 1.2;
        }
        
        .card-footer {
            font-size: 14px;
            color: #888;
            margin-top: auto;
        }
        
        .duration-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .duration-card .card-value {
            color: white;
        }
        
        .duration-card .card-footer {
            color: rgba(255, 255, 255, 0.8);
        }
        
        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title i {
            color: var(--primary);
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            flex: 1;
            padding: 15px 25px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-width: 200px;
        }
        
        .btn-action-all-on {
            background: linear-gradient(135deg, var(--success), #20c997);
            color: white;
        }
        
        .btn-action-all-off {
            background: linear-gradient(135deg, var(--danger), #e83e8c);
            color: white;
        }
        
        .btn-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }
        
        /* Devices Grid */
        .devices-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .device-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            padding: 25px;
            transition: var(--transition);
            border: 1px solid #f0f0f0;
        }
        
        .device-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }
        
        .device-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .device-info {
            flex: 1;
        }
        
        .device-name {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .device-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-on {
            background: #e8f5e9;
            color: var(--success);
            border: 1px solid #c8e6c9;
        }
        
        .status-off {
            background: #ffebee;
            color: var(--danger);
            border: 1px solid #ffcdd2;
        }
        
        .device-controls {
            display: flex;
            gap: 10px;
        }
        
        .btn-control {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-on {
            background: linear-gradient(135deg, var(--success), #20c997);
            color: white;
        }
        
        .btn-off {
            background: linear-gradient(135deg, var(--danger), #e83e8c);
            color: white;
        }
        
        .btn-on:hover:not(:disabled) {
            background: linear-gradient(135deg, #218838, #1e7e34);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        
        .btn-off:hover:not(:disabled) {
            background: linear-gradient(135deg, #c82333, #dc3545);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }
        
        .btn-control:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
        }
        
        /* Notifications */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 10000;
            animation: slideInRight 0.3s ease-out;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .notification.success {
            background: linear-gradient(135deg, var(--success), #20c997);
        }
        
        .notification.error {
            background: linear-gradient(135deg, var(--danger), #e83e8c);
        }
        
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        
        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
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
            
            .cards {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 15px;
            }
            
            .devices-grid {
                grid-template-columns: 1fr;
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
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-action {
                min-width: auto;
            }
            
            .device-controls {
                flex-direction: column;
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
                <li><a href="perangkat.php" class="active"><i class="fas fa-plug"></i> <span>Kontrol Perangkat</span></a></li>
                <li><a href="riwayat.php"><i class="fas fa-chart-bar"></i> <span>Riwayat</span></a></li>
                <li><a href="pengguna.php"><i class="fas fa-users"></i> <span>Pengguna</span></a></li>
                <li><a href="output.php"><i class="fas fa-sliders-h"></i> <span>Devices</span></a></li>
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
                        <h1>Kontrol Perangkat IoT</h1>
                    </div>
                    <div class="user-info">
                        <span>Halo, <strong><?php echo $_SESSION['username']; ?></strong></span>
                        <a href="logout.php" class="btn-logout">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="cards">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Total Perangkat</div>
                            <div class="card-icon bg-primary">
                                <i class="fas fa-microchip"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo $total_devices; ?></div>
                        <div class="card-footer">Semua perangkat terdaftar</div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Perangkat Aktif</div>
                            <div class="card-icon bg-success">
                                <i class="fas fa-power-off"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo $active_devices; ?></div>
                        <div class="card-footer">Sedang menyala</div>
                    </div>
                    
                    <div class="card duration-card">
                        <div class="card-header">
                            <div class="card-title">Total Durasi ON</div>
                            <div class="card-icon" style="background: rgba(255,255,255,0.2);">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo formatDuration($totalDurationToday); ?></div>
                        <div class="card-footer">Hari ini</div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="quick-actions">
                    <div class="section-title">
                        <i class="fas fa-bolt"></i>
                        Kontrol Cepat
                    </div>
                    <div class="action-buttons">
                        <form method="POST" style="flex: 1;">
                            <input type="hidden" name="bulk_action" value="all_on">
                            <button type="submit" class="btn-action btn-action-all-on">
                                <i class="fas fa-play"></i> Hidupkan Semua
                            </button>
                        </form>
                        <form method="POST" style="flex: 1;">
                            <input type="hidden" name="bulk_action" value="all_off">
                            <button type="submit" class="btn-action btn-action-all-off">
                                <i class="fas fa-stop"></i> Matikan Semua
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Devices Grid -->
                <div class="devices-grid">
                    <?php foreach($devices as $device): ?>
                    <div class="device-card">
                        <div class="device-header">
                            <div class="device-info">
                                <div class="device-name"><?php echo htmlspecialchars($device['name']); ?></div>
                                <div class="device-status status-<?php echo strtolower($device['status']); ?>">
                                    <?php echo $device['status']; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="device-controls">
                            <button type="button" onclick="controlDevice(<?php echo $device['id']; ?>, 'ON')" 
                                class="btn-control btn-on" 
                                <?php echo $device['status'] == 'ON' ? 'disabled' : ''; ?>>
                                <i class="fas fa-power-off"></i> HIDUP
                            </button>
                            <button type="button" onclick="controlDevice(<?php echo $device['id']; ?>, 'OFF')" 
                                class="btn-control btn-off"
                                <?php echo $device['status'] == 'OFF' ? 'disabled' : ''; ?>>
                                <i class="fas fa-times"></i> MATI
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if(empty($devices)): ?>
                    <div class="device-card" style="grid-column: 1 / -1; text-align: center; padding: 60px 20px;">
                        <i class="fas fa-plug" style="font-size: 64px; color: #ccc; margin-bottom: 20px;"></i>
                        <h3 style="color: #666; margin-bottom: 10px;">Tidak Ada Perangkat</h3>
                        <p style="color: #888;">Belum ada perangkat yang terdaftar dalam sistem.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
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
        
        // Device control function
        function controlDevice(deviceId, action) {
            const button = event.target;
            const originalText = button.innerHTML;
            
            // Show loading state
            button.innerHTML = '<div class="loading"></div>';
            button.disabled = true;
            
            // Send AJAX request
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `device_id=${deviceId}&action=${action}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message, 'success');
                    // Reload page after short delay to show updated status
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    throw new Error(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Gagal mengontrol perangkat!', 'error');
                // Reset button
                button.innerHTML = originalText;
                button.disabled = false;
            });
        }
        
        // Bulk actions with confirmation
        document.querySelectorAll('.btn-action').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const form = this.closest('form');
                const action = this.classList.contains('btn-action-all-on') ? 'menghidupkan' : 'mematikan';
                
                if (!confirm(`Apakah Anda yakin ingin ${action} SEMUA perangkat?`)) {
                    e.preventDefault();
                }
            });
        });
        
        // Notification function
        function showNotification(message, type) {
            // Remove existing notification
            const existingNotification = document.querySelector('.notification');
            if (existingNotification) {
                existingNotification.remove();
            }
            
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}"></i>
                ${message}
            `;
            
            document.body.appendChild(notification);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease-in';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
        
        // Initialize on load
        document.addEventListener('DOMContentLoaded', function() {
            initSidebar();
            
            // Show success/error message from URL parameters
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('success') === 'bulk') {
                showNotification('Semua perangkat berhasil dikontrol!', 'success');
            } else if (urlParams.get('error') === 'bulk') {
                showNotification('Gagal mengontrol semua perangkat!', 'error');
            }
        });
    </script>
</body>
</html>