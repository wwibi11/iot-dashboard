<?php
include 'api/config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Ambil data perangkat dari database dengan JOIN ke tabel esp_pins
$query = "SELECT d.id, d.name, d.status, e.pin_number, d.type, d.active 
          FROM devices d 
          LEFT JOIN esp_pins e ON d.pin = e.id 
          WHERE d.active = 1 
          ORDER BY d.id";
    
$stmt = $pdo->prepare($query);
$stmt->execute();
$devices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Update device status jika ada request AJAX
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['device_id']) && isset($_POST['action'])) {
    $device_id = intval($_POST['device_id']);
    $action = $_POST['action'] === 'ON' ? 'ON' : 'OFF';
    
    try {
        // Update status perangkat
        $stmt = $pdo->prepare("UPDATE devices SET status = ? WHERE id = ?");
        $stmt->execute([$action, $device_id]);
        
        // Catat log aktivitas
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
        $stmt = $pdo->prepare("UPDATE devices SET status = ? WHERE active = 1");
        $stmt->execute([$action]);
        
        // Catat log untuk semua perangkat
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
foreach($devices as $device) {
    if($device['status'] == 'ON') $active_devices++;
}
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
            --primary: #2563eb;
            --primary-light: #3b82f6;
            --primary-dark: #1d4ed8;
            --success: #059669;
            --success-light: #10b981;
            --success-dark: #047857;
            --danger: #dc2626;
            --danger-light: #ef4444;
            --danger-dark: #b91c1c;
            --warning: #d97706;
            --info: #0891b2;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            --white: #ffffff;
            --shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            min-height: 100vh;
            color: var(--gray-800);
            line-height: 1.5;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 16px;
        }
        
        /* Header - lebih kompak */
        .header {
            background: var(--white);
            border-radius: 12px;
            padding: 20px 24px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-200);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 4px;
        }
        
        .page-title p {
            color: var(--gray-600);
            font-size: 0.95rem;
        }
        
        .user-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .btn {
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            box-shadow: var(--shadow);
        }
        
        .btn-dashboard {
            background: var(--white);
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }
        
        .btn-dashboard:hover {
            background: var(--gray-50);
            border-color: var(--primary);
            transform: translateY(-1px);
        }
        
        .btn-logout {
            background: var(--danger);
            color: var(--white);
        }
        
        .btn-logout:hover {
            background: var(--danger-light);
            transform: translateY(-1px);
        }
        
        /* Main Layout */
        .main-content {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }
        
        /* Stats Section - lebih kompak */
        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
        }
        
        .stat-card {
            background: var(--white);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-200);
            text-align: center;
            transition: all 0.2s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 20px;
            color: var(--white);
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
        }
        
        .stat-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, var(--success), var(--success-light));
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--gray-900);
            margin-bottom: 4px;
        }
        
        .stat-label {
            color: var(--gray-600);
            font-size: 13px;
            font-weight: 500;
        }
        
        /* Quick Actions - Layout yang diperbaiki */
        .quick-actions {
            background: var(--white);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-200);
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: var(--gray-900);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i {
            color: var(--primary);
            font-size: 1.1em;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .bulk-form {
            margin: 0;
            display: block;
        }

        .btn-action {
            padding: 14px 16px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 48px;
        }

        .btn-action.all-on {
            background: var(--success);
            color: var(--white);
        }

        .btn-action.all-on:hover {
            background: var(--success-light);
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }

        .btn-action.all-off {
            background: var(--danger);
            color: var(--white);
        }

        .btn-action.all-off:hover {
            background: var(--danger-light);
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }

        .btn-action:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .btn-action i {
            font-size: 16px;
        }
        
        /* Devices Grid - LEBIH KOMPAK */
        .devices-section {
            background: var(--white);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            border: 1px solid var(--gray-200);
        }
        
        .devices-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 16px;
        }
        
        .device-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: 12px;
            padding: 16px;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .device-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        
        .device-card:hover {
            border-color: var(--gray-300);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .device-card:hover::before {
            opacity: 1;
        }
        
        .device-card.active {
            border-color: var(--success-light);
        }
        
        .device-card.active::before {
            background: linear-gradient(135deg, var(--success), var(--success-light));
            opacity: 1;
        }
        
        /* Device header yang lebih kompak */
        .device-header {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 16px;
        }
        
        .device-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            font-size: 20px;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }
        
        .device-card:hover .device-icon {
            transform: scale(1.05);
        }
        
        .device-card.active .device-icon {
            background: linear-gradient(135deg, var(--success), var(--success-light));
        }
        
        .device-info {
            flex: 1;
            padding-top: 4px;
        }
        
        .device-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 8px;
            line-height: 1.3;
        }
        
        .device-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .status-on {
            background: var(--success);
            color: var(--white);
        }
        
        .status-off {
            background: var(--gray-400);
            color: var(--white);
        }
        
        .device-details {
            margin-top: auto;
            padding-top: 14px;
            border-top: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .device-pin {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--gray-700);
            font-size: 13px;
            font-weight: 500;
            padding: 6px 10px;
            background: var(--gray-100);
            border-radius: 8px;
        }
        
        .device-pin i {
            color: var(--primary);
            font-size: 12px;
        }
        
        /* Switch Toggle yang lebih kecil */
        .switch-container {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .switch-label {
            font-size: 12px;
            color: var(--gray-700);
            font-weight: 500;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gray-300);
            transition: all 0.3s ease;
            border-radius: 24px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background: var(--white);
            transition: all 0.3s ease;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background: var(--success);
        }
        
        input:checked + .slider:before {
            transform: translateX(20px);
        }
        
        input:disabled + .slider {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Empty State - lebih kompak */
        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 40px 20px;
            background: var(--gray-50);
            border-radius: 12px;
            border: 2px dashed var(--gray-300);
        }
        
        .empty-state i {
            font-size: 3rem;
            color: var(--gray-400);
            margin-bottom: 12px;
            opacity: 0.7;
        }
        
        .empty-state h3 {
            color: var(--gray-700);
            margin-bottom: 8px;
            font-size: 1.2rem;
            font-weight: 600;
        }
        
        .empty-state p {
            color: var(--gray-500);
            font-size: 0.95rem;
            max-width: 400px;
            margin: 0 auto;
        }
        
        /* Notifications - lebih kecil */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 16px;
            border-radius: 8px;
            color: var(--white);
            font-weight: 600;
            z-index: 10000;
            animation: slideInRight 0.3s ease-out;
            box-shadow: var(--shadow-lg);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        
        .notification.success {
            background: var(--success);
        }
        
        .notification.error {
            background: var(--danger);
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
            width: 14px;
            height: 14px;
            border: 2px solid var(--white);
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s ease-in-out infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .devices-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 12px;
            }
            
            .header {
                padding: 16px;
            }
            
            .header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            
            .user-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .stats-section {
                grid-template-columns: 1fr;
            }
            
            .devices-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .page-title h1 {
                font-size: 1.5rem;
            }
            
            .device-header {
                gap: 12px;
            }
            
            .device-icon {
                width: 45px;
                height: 45px;
                font-size: 18px;
            }
            
            .btn-action {
                padding: 12px 14px;
                font-size: 13px;
                min-height: 44px;
            }
        }
        
        @media (max-width: 480px) {
            .btn {
                padding: 8px 12px;
                font-size: 12px;
            }
            
            .stat-card, .quick-actions, .devices-section, .header {
                padding: 16px;
            }
            
            .stat-value {
                font-size: 1.8rem;
            }
            
            .device-header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .device-icon {
                width: 40px;
                height: 40px;
                font-size: 16px;
                margin: 0 auto;
            }
            
            .device-info {
                padding-top: 0;
            }
            
            .device-details {
                flex-direction: column;
                gap: 12px;
                align-items: stretch;
            }
            
            .switch-container {
                justify-content: space-between;
            }
            
            .btn-action {
                padding: 10px 12px;
                min-height: 40px;
            }
            
            .btn-action i {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div class="page-title">
                    <h1>Kontrol Perangkat IoT</h1>
                    <p>Kelola semua perangkat Anda dengan mudah dan cepat</p>
                </div>
                <div class="user-actions">
                    <a href="dashboard.php" class="btn btn-dashboard">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                    <a href="logout.php" class="btn btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Stats Section -->
            <div class="stats-section">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-microchip"></i>
                    </div>
                    <div class="stat-value"><?php echo $total_devices; ?></div>
                    <div class="stat-label">Total Perangkat Terhubung</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-power-off"></i>
                    </div>
                    <div class="stat-value"><?php echo $active_devices; ?></div>
                    <div class="stat-label">Perangkat Aktif Saat Ini</div>
                </div>
            </div>
            
            <!-- Quick Actions dengan layout yang diperbaiki -->
            <div class="quick-actions">
                <div class="section-title">
                    <i class="fas fa-bolt"></i>
                    Kontrol Cepat
                </div>
                
                <div class="action-buttons">
                    <form method="POST" id="bulkOnForm" class="bulk-form">
                        <input type="hidden" name="bulk_action" value="all_on">
                        <button type="submit" class="btn-action all-on" id="bulkOnBtn">
                            <i class="fas fa-play"></i> Hidupkan Semua
                        </button>
                    </form>
                    <form method="POST" id="bulkOffForm" class="bulk-form">
                        <input type="hidden" name="bulk_action" value="all_off">
                        <button type="submit" class="btn-action all-off" id="bulkOffBtn">
                            <i class="fas fa-stop"></i> Matikan Semua
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Devices Section -->
            <div class="devices-section">
                <div class="section-title">
                    <i class="fas fa-plug"></i>
                    Daftar Perangkat IoT
                </div>
                <div class="devices-grid">
                    <?php foreach($devices as $device): 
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
                        elseif (strpos($device_name_lower, 'motor') !== false) $icon = 'fa-cog';
                        elseif (strpos($device_name_lower, 'sensor') !== false) $icon = 'fa-sensor';
                        elseif (strpos($device_name_lower, 'led') !== false) $icon = 'fa-lightbulb';
                        
                        // Tentukan class aktif berdasarkan status
                        $card_class = $device['status'] == 'ON' ? 'device-card active' : 'device-card';
                    ?>
                    <div class="<?php echo $card_class; ?>">
                        <div class="device-header">
                            <div class="device-icon">
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <div class="device-info">
                                <div class="device-name"><?php echo htmlspecialchars($device['name']); ?></div>
                                <div class="device-status status-<?php echo strtolower($device['status']); ?>">
                                    <i class="fas fa-circle" style="font-size: 6px;"></i>
                                    <?php echo $device['status'] == 'ON' ? 'AKTIF' : 'NON-AKTIF'; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="device-details">
                            <div class="device-pin">
                                <i class="fas fa-microchip"></i>
                                <span>PIN: <?php echo !empty($device['pin_number']) ? htmlspecialchars($device['pin_number']) : 'N/A'; ?></span>
                            </div>
                            
                            <div class="switch-container">
                                <span class="switch-label">KONTROL:</span>
                                <label class="switch">
                                    <input type="checkbox" id="device-<?php echo $device['id']; ?>" 
                                        <?php echo $device['status'] == 'ON' ? 'checked' : ''; ?>
                                        onchange="toggleDevice(<?php echo $device['id']; ?>, this.checked)">
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if(empty($devices)): ?>
                    <div class="empty-state">
                        <i class="fas fa-plug"></i>
                        <h3>Belum Ada Perangkat</h3>
                        <p>Mulai dengan menambahkan perangkat IoT pertama Anda ke sistem</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Device control function dengan switch yang ditingkatkan
        function toggleDevice(deviceId, isOn) {
            const action = isOn ? 'ON' : 'OFF';
            const switchElement = document.getElementById('device-' + deviceId);
            const deviceCard = switchElement.closest('.device-card');
            
            // Disable switch selama request
            switchElement.disabled = true;
            
            // Animasi loading pada card
            deviceCard.style.opacity = '0.7';
            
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
                    showNotification('✅ ' + data.message, 'success');
                    // Update status indicator
                    updateDeviceStatus(deviceId, action);
                    
                    // Update card appearance
                    if (action === 'ON') {
                        deviceCard.classList.add('active');
                    } else {
                        deviceCard.classList.remove('active');
                    }
                } else {
                    throw new Error(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('❌ Gagal mengontrol perangkat!', 'error');
                // Reset switch ke posisi semula
                switchElement.checked = !isOn;
            })
            .finally(() => {
                // Enable switch kembali dan restore opacity
                switchElement.disabled = false;
                deviceCard.style.opacity = '1';
            });
        }
        
        // Update status indicator setelah perubahan
        function updateDeviceStatus(deviceId, status) {
            // Cari card perangkat
            const deviceCard = document.querySelector(`#device-${deviceId}`).closest('.device-card');
            const statusElement = deviceCard.querySelector('.device-status');
            
            // Update class dan teks status
            statusElement.className = `device-status status-${status.toLowerCase()}`;
            const statusText = status === 'ON' ? 'AKTIF' : 'NON-AKTIF';
            statusElement.innerHTML = `<i class="fas fa-circle" style="font-size: 6px;"></i> ${statusText}`;
        }
        
        // Bulk actions dengan konfirmasi yang diperbaiki
        document.getElementById('bulkOnForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const action = 'menghidupkan';
            const button = document.getElementById('bulkOnBtn');
            
            if (confirm(`Apakah Anda yakin ingin ${action} SEMUA perangkat?`)) {
                // Tambah loading state
                const originalHTML = button.innerHTML;
                button.innerHTML = '<div class="loading"></div> Memproses...';
                button.disabled = true;
                
                // Submit form setelah konfirmasi
                this.submit();
            }
        });
        
        document.getElementById('bulkOffForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const action = 'mematikan';
            const button = document.getElementById('bulkOffBtn');
            
            if (confirm(`Apakah Anda yakin ingin ${action} SEMUA perangkat?`)) {
                // Tambah loading state
                const originalHTML = button.innerHTML;
                button.innerHTML = '<div class="loading"></div> Memproses...';
                button.disabled = true;
                
                // Submit form setelah konfirmasi
                this.submit();
            }
        });
        
        // Enhanced notification function
        function showNotification(message, type) {
            // Remove existing notification
            const existingNotification = document.querySelector('.notification');
            if (existingNotification) {
                existingNotification.style.animation = 'slideOutRight 0.3s ease-in';
                setTimeout(() => existingNotification.remove(), 300);
            }
            
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = message;
            
            document.body.appendChild(notification);
            
            // Auto remove after 4 seconds
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease-in';
                setTimeout(() => notification.remove(), 300);
            }, 4000);
        }
        
        // Show success/error message from URL parameters
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('success') === 'bulk') {
                showNotification('🎉 Semua perangkat berhasil dikontrol!', 'success');
            } else if (urlParams.get('error') === 'bulk') {
                showNotification('❌ Gagal mengontrol semua perangkat!', 'error');
            }
        });
    </script>
</body>
</html>