<?php
include 'api/config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Build query dengan filter
$whereConditions = [];
$params = [];

// Filter device
if(isset($_GET['device']) && !empty($_GET['device'])) {
    $whereConditions[] = "dl.device_id = ?";
    $params[] = $_GET['device'];
}

// Filter action
if(isset($_GET['action']) && !empty($_GET['action'])) {
    $whereConditions[] = "dl.action = ?";
    $params[] = $_GET['action'];
}

// Filter tanggal
if(isset($_GET['start_date']) && !empty($_GET['start_date'])) {
    $whereConditions[] = "DATE(dl.timestamp) >= ?";
    $params[] = $_GET['start_date'];
}

if(isset($_GET['end_date']) && !empty($_GET['end_date'])) {
    $whereConditions[] = "DATE(dl.timestamp) <= ?";
    $params[] = $_GET['end_date'];
}

$whereClause = "";
if(!empty($whereConditions)) {
    $whereClause = "WHERE " . implode(" AND ", $whereConditions);
}

// Ambil data riwayat dengan join ke tabel devices dan users
$query = "
    SELECT 
        dl.*,
        d.name as device_name,
        d.pin as device_pin,
        u.username as user_name,
        u.id as user_id,
        dl.end_time
    FROM device_logs dl
    JOIN devices d ON dl.device_id = d.id
    LEFT JOIN users u ON dl.user_id = u.id
    {$whereClause}
    ORDER BY dl.timestamp DESC
    LIMIT 100
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Hitung statistik dengan durasi
$total_logs = count($logs);

// Total durasi ON hari ini
$totalDurationToday = $pdo->query("
    SELECT SUM(duration) as total_duration 
    FROM device_logs 
    WHERE action = 'ON' AND DATE(timestamp) = CURDATE()
")->fetch()['total_duration'] ?? 0;

// Rata-rata durasi ON
$avgDuration = $pdo->query("
    SELECT AVG(duration) as avg_duration 
    FROM device_logs 
    WHERE action = 'ON' AND duration > 0
")->fetch()['avg_duration'] ?? 0;

// Query untuk statistik hari ini
$todayQuery = "SELECT COUNT(*) as count FROM device_logs WHERE DATE(timestamp) = CURDATE()";
$today_logs = $pdo->query($todayQuery)->fetch()['count'];

$onQuery = "SELECT COUNT(*) as count FROM device_logs WHERE action = 'ON' AND DATE(timestamp) = CURDATE()";
$on_count = $pdo->query($onQuery)->fetch()['count'];

$offQuery = "SELECT COUNT(*) as count FROM device_logs WHERE action = 'OFF' AND DATE(timestamp) = CURDATE()";
$off_count = $pdo->query($offQuery)->fetch()['count'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Aktivitas - IoT System</title>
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
        .bg-info { background: linear-gradient(135deg, var(--info), #0dcaf0); }
        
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
            font-size: clamp(20px, 3vw, 28px);
        }
        
        .duration-card .card-footer {
            color: rgba(255, 255, 255, 0.8);
        }
        
        /* Filters */
        .filters {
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
        
        .filter-controls {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .filter-label {
            font-size: 14px;
            font-weight: 500;
            color: #555;
        }
        
        .filter-select, .filter-input {
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: var(--transition);
        }
        
        .filter-select:focus, .filter-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-filter {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-filter:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }
        
        /* Table */
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            padding: 25px;
            overflow: hidden;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .table-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
        }
        
        .table-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .btn-action {
            background: var(--primary);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-action:hover {
            background: var(--secondary);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        .table th {
            background: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 1px solid #eaeaea;
        }
        
        .table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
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
        }
        
        .status-off {
            background: #ffebee;
            color: var(--danger);
        }
        
        .device-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .device-name {
            font-weight: 500;
            color: #333;
        }
        
        .device-pin {
            font-size: 12px;
            color: #666;
        }
        
        .timestamp {
            color: #666;
            font-size: 13px;
        }
        
        .duration-badge {
            display: inline-block;
            padding: 4px 8px;
            background: #e3f2fd;
            color: #1976d2;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        
        .duration-long {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .duration-short {
            background: #fff3e0;
            color: #ef6c00;
        }
        
        .user-info-small {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .user-name {
            font-weight: 500;
            color: #333;
        }
        
        .user-id {
            font-size: 11px;
            color: #888;
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 10px;
            display: inline-block;
        }
        
        .unknown-user {
            color: #999;
            font-style: italic;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
        }
        
        .page-btn {
            padding: 8px 12px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .page-btn:hover {
            background: #f8f9fa;
        }
        
        .page-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .page-info {
            color: #666;
            font-size: 14px;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 64px;
            color: #ccc;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #555;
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
            
            .filter-controls {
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
            
            .table-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .table-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .table {
                font-size: 12px;
            }
            
            .table th, .table td {
                padding: 8px 10px;
            }
        }
        
        @media (max-width: 480px) {
            .header h1 {
                font-size: 20px;
            }
            
            .card-value {
                font-size: 24px;
            }
            
            .table-container {
                padding: 15px;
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
                <li><a href="riwayat.php" class="active"><i class="fas fa-chart-bar"></i> <span>Riwayat</span></a></li>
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
                        <h1>Riwayat Aktivitas</h1>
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
                <div class="cards">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Total Riwayat</div>
                            <div class="card-icon bg-primary">
                                <i class="fas fa-history"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo $total_logs; ?></div>
                        <div class="card-footer">100 riwayat terakhir</div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">Hari Ini</div>
                            <div class="card-icon bg-success">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo $today_logs; ?></div>
                        <div class="card-footer">Aktivitas hari ini</div>
                    </div>
                    
                    <div class="card duration-card">
                        <div class="card-header">
                            <div class="card-title">Durasi ON</div>
                            <div class="card-icon" style="background: rgba(255,255,255,0.2);">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                        <div class="card-value"><?php echo formatDuration($totalDurationToday); ?></div>
                        <div class="card-footer">Total hari ini</div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="filters">
                    <div class="section-title">
                        <i class="fas fa-filter"></i>
                        Filter Riwayat
                    </div>
                    <form method="GET" class="filter-controls">
                        <div class="filter-group">
                            <label class="filter-label">Perangkat</label>
                            <select name="device" class="filter-select">
                                <option value="">Semua Perangkat</option>
                                <?php
                                $devices = $pdo->query("SELECT * FROM devices ORDER BY name")->fetchAll();
                                foreach($devices as $device) {
                                    $selected = isset($_GET['device']) && $_GET['device'] == $device['id'] ? 'selected' : '';
                                    echo "<option value='{$device['id']}' $selected>{$device['name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label class="filter-label">Aksi</label>
                            <select name="action" class="filter-select">
                                <option value="">Semua Aksi</option>
                                <option value="ON" <?php echo (isset($_GET['action']) && $_GET['action'] == 'ON') ? 'selected' : ''; ?>>ON</option>
                                <option value="OFF" <?php echo (isset($_GET['action']) && $_GET['action'] == 'OFF') ? 'selected' : ''; ?>>OFF</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label class="filter-label">Tanggal Mulai</label>
                            <input type="date" name="start_date" class="filter-input" 
                                   value="<?php echo isset($_GET['start_date']) ? $_GET['start_date'] : ''; ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label class="filter-label">Tanggal Akhir</label>
                            <input type="date" name="end_date" class="filter-input"
                                   value="<?php echo isset($_GET['end_date']) ? $_GET['end_date'] : ''; ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label class="filter-label">&nbsp;</label>
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-search"></i> Terapkan Filter
                            </button>
                        </div>
                    </form>
                </div>
                




                <!-- Table -->
                <div class="table-container">
                    <div class="table-header">
                        <div class="table-title">Riwayat Aktivitas Perangkat</div>
                        <div class="table-actions">
                            <button class="btn-action" onclick="exportToCSV()">
                                <i class="fas fa-download"></i> Export CSV
                            </button>
                            <button class="btn-action" onclick="window.location.reload()">
                                <i class="fas fa-sync"></i> Refresh
                            </button>
                        </div>
                    </div>
                    
                    <?php if(empty($logs)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Tidak Ada Riwayat</h3>
                        <p>Belum ada aktivitas perangkat yang tercatat.</p>
                    </div>
                    <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Perangkat</th>
                                    <th>Aksi</th>
                                    <th>Dilakukan Oleh</th>
                                    <th>Waktu Mulai</th>
                                    <th>Waktu Selesai</th>
                                    <th>Durasi</th>
                                    <!-- <th>PIN</th> -->
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($logs as $log): 
                                    $durationClass = '';
                                    if ($log['duration'] > 3600) {
                                        $durationClass = 'duration-long';
                                    } elseif ($log['duration'] > 0) {
                                        $durationClass = 'duration-short';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <div class="device-info">
                                            <span class="device-name"><?php echo htmlspecialchars($log['device_name']); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($log['action']); ?>">
                                            <?php echo $log['action']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="user-info-small">
                                            <?php if($log['user_name']): ?>
                                                <span class="user-name"><?php echo htmlspecialchars($log['user_name']); ?></span>
                                                <span class="user-id">ID: <?php echo $log['user_id']; ?></span>
                                            <?php else: ?>
                                                <span class="unknown-user">System / Unknown</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="timestamp">
                                            <?php echo date('d M Y H:i:s', strtotime($log['timestamp'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="timestamp">
                                            <?php 
                                                if ($log['end_time']) {
                                                    echo date('d M Y H:i:s', strtotime($log['end_time']));
                                                } else {
                                                    echo '-';
                                                }
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="duration-badge <?php echo $durationClass; ?>">
                                            <?php echo formatDuration($log['duration']); ?>
                                        </span>
                                    </td>


                                    <!-- <td>
                                        <span class="device-pin">
                                            PIN <?php echo $log['device_pin']; ?>
                                        </span>
                                    </td> -->


                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>




                    
                    
                    <!-- Pagination -->
                    <div class="pagination">
                        <button class="page-btn">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="page-btn active">1</button>
                        <button class="page-btn">2</button>
                        <button class="page-btn">3</button>
                        <span class="page-info">Menampilkan <?php echo count($logs); ?> riwayat</span>
                        <button class="page-btn">
                            <i class="fas fa-chevron-right"></i>
                        </button>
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
        
        // Export to CSV function
        function exportToCSV() {
            // Simple CSV export implementation
            const table = document.querySelector('.table');
            let csv = [];
            const rows = table.querySelectorAll('tr');
            
            for (let i = 0; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll('td, th');
                
                for (let j = 0; j < cols.length; j++) {
                    // Clean text and add to row
                    let text = cols[j].innerText.replace(/,/g, ';');
                    row.push(text);
                }
                
                csv.push(row.join(','));
            }
            
            // Download CSV file
            const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
            const downloadLink = document.createElement('a');
            downloadLink.download = 'riwayat_aktivitas.csv';
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = 'none';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }
        
        // Initialize on load
        document.addEventListener('DOMContentLoaded', function() {
            initSidebar();
        });
    </script>
</body>
</html>