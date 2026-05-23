<?php
include 'api/config.php';

// API untuk ESP32 - Mengembalikan data perangkat dalam format JSON
header('Content-Type: application/json');

$devices = $pdo->query("SELECT * FROM devices")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['devices' => $devices]);
?>