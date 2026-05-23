<?php
include 'api/config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Ambil data perangkat
$devices = $pdo->query("SELECT * FROM devices")->fetchAll();

// Ambil data statistik untuk grafik
$stats = $pdo->query("
    SELECT d.name, 
           COUNT(CASE WHEN dl.action = 'ON' THEN 1 END) as on_count,
           COUNT(CASE WHEN dl.action = 'OFF' THEN 1 END) as off_count
    FROM devices d
    LEFT JOIN device_logs dl ON d.id = dl.device_id
    GROUP BY d.id
")->fetchAll();

// Hitung statistik
$total_devices = count($devices);
$active_devices = 0;
$inactive_devices = 0;

foreach($devices as $device) {
    if($device['status'] == 'ON') $active_devices++;
    else $inactive_devices++;
}

// Ambil aktivitas terbaru - perbaikan query untuk menghindari error kolom
try {
    // Cek struktur tabel device_logs terlebih dahulu
    $columns = $pdo->query("SHOW COLUMNS FROM device_logs")->fetchAll(PDO::FETCH_COLUMN);
    
    // Tentukan kolom timestamp berdasarkan struktur tabel
    $timestamp_column = 'created_at'; // default
    if (in_array('timestamp', $columns)) {
        $timestamp_column = 'timestamp';
    } elseif (in_array('created_date', $columns)) {
        $timestamp_column = 'created_date';
    } elseif (in_array('log_time', $columns)) {
        $timestamp_column = 'log_time';
    }
    
    $recent_activities = $pdo->query("
        SELECT d.name, dl.action, dl.$timestamp_column 
        FROM device_logs dl 
        JOIN devices d ON dl.device_id = d.id 
        ORDER BY dl.$timestamp_column DESC 
        LIMIT 4
    ")->fetchAll();
    
} catch (PDOException $e) {
    // Fallback jika query gagal
    $recent_activities = $pdo->query("
        SELECT d.name, dl.action, NOW() as timestamp 
        FROM device_logs dl 
        JOIN devices d ON dl.device_id = d.id 
        ORDER BY dl.id DESC 
        LIMIT 4
    ")->fetchAll();
}

// Ambil data untuk grafik
$chart_data = $pdo->query("
    SELECT d.name, 
           COUNT(CASE WHEN dl.action = 'ON' THEN 1 END) as on_count,
           COUNT(CASE WHEN dl.action = 'OFF' THEN 1 END) as off_count
    FROM devices d
    LEFT JOIN device_logs dl ON d.id = dl.device_id
    GROUP BY d.id
")->fetchAll();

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
    <title>Dashboard - IoT Control System</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            padding: 25px;
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.8);
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }
        
        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .card-title {
            font-size: 16px;
            color: var(--gray);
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
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        
        .bg-primary { background: linear-gradient(135deg, var(--primary), var(--secondary)); }
        .bg-success { background: linear-gradient(135deg, var(--success), #34d399); }
        .bg-warning { background: linear-gradient(135deg, var(--warning), #fbbf24); }
        .bg-info { background: linear-gradient(135deg, var(--info), #60a5fa); }
        
        .card-value {
            font-size: clamp(28px, 4vw, 36px);
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--dark);
            line-height: 1.2;
        }
        
        .card-footer {
            font-size: 14px;
            color: var(--gray);
            margin-top: auto;
        }
        
        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .chart-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            padding: 25px;
            position: relative;
            overflow: hidden;
        }
        
        .chart-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        
        .chart-title {
            font-size: clamp(18px, 2vw, 22px);
            margin-bottom: 20px;
            color: var(--dark);
            font-weight: 600;
        }
        
        .chart-wrapper {
            position: relative;
            width: 100%;
            height: 300px;
        }
        
        /* Activity Section */
        .activity-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            padding: 25px;
            position: relative;
            overflow: hidden;
        }
        
        .activity-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }
        
        .activity-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 16px;
            flex-shrink: 0;
        }
        
        .activity-on {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .activity-off {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        .activity-info {
            flex: 1;
        }
        
        .activity-info p {
            font-size: 14px;
            margin-bottom: 3px;
            color: var(--dark);
        }
        
        .activity-time {
            font-size: 12px;
            color: var(--gray);
        }
        
        /* Device Status Section */
        .devices-section {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .device-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            padding: 20px;
            text-align: center;
            transition: var(--transition);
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
        
        .device-icon {
            font-size: 32px;
            margin-bottom: 15px;
            color: var(--primary);
        }
        
        .device-name {
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        .device-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .status-on {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }
        
        .status-off {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .charts-section {
                grid-template-columns: 1fr;
            }
        }
        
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
            
            .dashboard-grid {
                grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
                gap: 15px;
            }
            
            .chart-container, .activity-container {
                padding: 20px;
            }
            
            .chart-wrapper {
                height: 250px;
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
            
            .dashboard-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .main-content {
                padding: 15px 10px;
            }
            
            .chart-container, .activity-container {
                padding: 20px 15px;
            }
            
            .chart-wrapper {
                height: 200px;
            }
            
            .card-icon {
                width: 45px;
                height: 45px;
                font-size: 18px;
            }
        }
        
        @media (max-width: 480px) {
            .header h1 {
                font-size: 20px;
            }
            
            .user-info span {
                font-size: 13px;
            }
            
            .btn-logout {
                padding: 6px 12px;
                font-size: 13px;
            }
            
            .card-value {
                font-size: 24px;
            }
            
            .card-title {
                font-size: 14px;
            }
            
            .card-footer {
                font-size: 12px;
            }
            
            .main-content {
                padding: 10px;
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
        
        /* Scrollbar styling */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 3px;
        }
        
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }
        
        /* Ensure content doesn't get cut off */
        .main-content-container {
            max-width: 100%;
            overflow-x: hidden;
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
                <li><a href="#" class="active"><i class="fas fa-home"></i> <span>Beranda</span></a></li>
                <li><a href="perangkat.php"><i class="fas fa-plug"></i> <span>Kontrol Perangkat</span></a></li>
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
                        <h1>Dashboard IoT Control System</h1>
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
                
                <!-- Stats Cards -->
                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Total Perangkat</div>
                            <div class="card-icon bg-primary">
                                <i class="fas fa-microchip"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo $total_devices; ?></div>
                        <div class="card-footer">Semua perangkat IoT terdaftar</div>
                    </div>
                    
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Perangkat Aktif</div>
                            <div class="card-icon bg-success">
                                <i class="fas fa-power-off"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo $active_devices; ?></div>
                        <div class="card-footer">Sedang menyala</div>
                    </div>
                    
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Perangkat Nonaktif</div>
                            <div class="card-icon bg-warning">
                                <i class="fas fa-plug"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo $inactive_devices; ?></div>
                        <div class="card-footer">Dalam keadaan mati</div>
                    </div>
                </div>
                
                <!-- Charts and Activity -->
                <div class="charts-section">
                    <div class="chart-container">
                        <div class="chart-title">Statistik Aktivitas Perangkat</div>
                        <div class="chart-wrapper">
                            <canvas id="deviceChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="activity-container">
                        <div class="chart-title">Aktivitas Terbaru</div>
                        <ul class="activity-list">
                            <?php if(!empty($recent_activities)): ?>
                                <?php foreach($recent_activities as $activity): ?>
                                <li class="activity-item">
                                    <div class="activity-icon <?php echo $activity['action'] == 'ON' ? 'activity-on' : 'activity-off'; ?>">
                                        <i class="fas fa-<?php echo $activity['action'] == 'ON' ? 'play' : 'stop'; ?>"></i>
                                    </div>
                                    <div class="activity-info">
                                        <p><?php echo $activity['name']; ?> <?php echo $activity['action'] == 'ON' ? 'dihidupkan' : 'dimatikan'; ?></p>
                                        <div class="activity-time">
                                            <?php 
                                            if (isset($activity['created_at'])) {
                                                echo date('H:i', strtotime($activity['created_at']));
                                            } elseif (isset($activity['timestamp'])) {
                                                echo date('H:i', strtotime($activity['timestamp']));
                                            } else {
                                                echo 'Baru saja';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="activity-item">
                                    <div class="activity-info">
                                        <p>Tidak ada aktivitas terbaru</p>
                                    </div>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                
                <!-- Quick Stats
                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Status Sistem</div>
                            <div class="card-icon bg-success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                        <div class="card-value">Online</div>
                        <div class="card-footer">Semua sistem berjalan normal</div>
                    </div>
                    
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Response Time</div>
                            <div class="card-icon bg-info">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                        <div class="card-value">&lt; 1s</div>
                        <div class="card-footer">Waktu respons optimal</div>
                    </div>
                    
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-title">Energi Digunakan</div>
                            <div class="card-icon bg-warning">
                                <i class="fas fa-bolt"></i>
                            </div>
                        </div>
                        <div class="card-value">245 kWh</div>
                        <div class="card-footer">Hari ini</div>
                    </div>
                </div> -->
                

                <!-- Device Status -->
                <div class="chart-title" style="margin-bottom: 20px;">Status Perangkat</div>
                <div class="devices-section">
                    <?php if(!empty($devices)): ?>
                        <?php foreach($devices as $device): ?>
                        <div class="device-card">
                            <div class="device-icon">
                                <?php 
                                // Tentukan ikon berdasarkan nama perangkat
                                $icon = 'fa-plug'; // default
                                $device_name_lower = strtolower($device['name']);
                                if (strpos($device_name_lower, 'kipas') !== false) $icon = 'fa-fan';
                                elseif (strpos($device_name_lower, 'pompa') !== false) $icon = 'fa-tint';
                                elseif (strpos($device_name_lower, 'kran') !== false) $icon = 'fa-faucet';
                                elseif (strpos($device_name_lower, 'lampu') !== false) $icon = 'fa-lightbulb';
                                elseif (strpos($device_name_lower, 'ac') !== false) $icon = 'fa-wind';
                                elseif (strpos($device_name_lower, 'tv') !== false) $icon = 'fa-tv';
                                elseif (strpos($device_name_lower, 'pemanas') !== false) $icon = 'fa-temperature-high';
                                ?>
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <div class="device-name"><?php echo htmlspecialchars($device['name']); ?></div>
                            <div class="device-status <?php echo $device['status'] == 'ON' ? 'status-on' : 'status-off'; ?>">
                                <?php echo $device['status']; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="device-card">
                            <div class="device-icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="device-name">Tidak Ada Perangkat</div>
                            <div class="device-status status-off">OFF</div>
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
                // Check if user previously collapsed sidebar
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
        
        // Chart
        const ctx = document.getElementById('deviceChart').getContext('2d');
        const deviceChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [<?php 
                    $labels = [];
                    foreach($chart_data as $data) {
                        $labels[] = "'" . addslashes($data['name']) . "'";
                    }
                    echo implode(',', $labels);
                ?>],
                datasets: [
                    {
                        label: 'ON Count',
                        data: [<?php 
                            $on_data = [];
                            foreach($chart_data as $data) {
                                $on_data[] = $data['on_count'];
                            }
                            echo implode(',', $on_data);
                        ?>],
                        backgroundColor: '#10b981',
                        borderColor: '#059669',
                        borderWidth: 1,
                        borderRadius: 5,
                        barPercentage: 0.6,
                    },
                    {
                        label: 'OFF Count',
                        data: [<?php 
                            $off_data = [];
                            foreach($chart_data as $data) {
                                $off_data[] = $data['off_count'];
                            }
                            echo implode(',', $off_data);
                        ?>],
                        backgroundColor: '#ef4444',
                        borderColor: '#dc2626',
                        borderWidth: 1,
                        borderRadius: 5,
                        barPercentage: 0.6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            padding: 15,
                            usePointStyle: true,
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            precision: 0
                        },
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });
        
        // Initialize on load
        document.addEventListener('DOMContentLoaded', function() {
            initSidebar();
        });
    </script>
</body>
</html>