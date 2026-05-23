<?php
include 'config.php';

header('Content-Type: application/json');

try {
    // Ambil data devices dengan JOIN ke esp_pins untuk mendapatkan pin_number yang benar
    $query = "SELECT d.id, d.name, d.status, e.pin_number, d.type, d.active 
              FROM devices d 
              LEFT JOIN esp_pins e ON d.pin = e.id 
              WHERE d.active = 1 
              ORDER BY d.id";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $devices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($devices);
    
} catch(Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>