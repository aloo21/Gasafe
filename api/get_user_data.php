<?php
require_once '../includes/auth.php';
header('Content-Type: application/json');
$user_id = $_SESSION['user_id'];

// Get user's devices
$stmt = $pdo->prepare("SELECT * FROM devices WHERE user_id = ?");
$stmt->execute([$user_id]);
$devices = $stmt->fetchAll(PDO::FETCH_ASSOC);
$response = [
    'devices' => [],
    'chart_data' => []
];
foreach ($devices as $device) {
    // Get latest sensor data for each device
    $data_stmt = $pdo->prepare("SELECT * FROM sensor_data WHERE device_id = ? ORDER BY reading_time DESC LIMIT 1");
    $data_stmt->execute([$device['device_id']]);
    $latest_data = $data_stmt->fetch(PDO::FETCH_ASSOC);
    
    $device['latest_data'] = $latest_data;
    $response['devices'][] = $device;
}
// For simplicity, chart shows data from the first device if available
if (!empty($devices)) {
    $chart_stmt = $pdo->prepare("SELECT lpg_concentration, reading_time FROM sensor_data WHERE device_id = ? ORDER BY reading_time DESC LIMIT 20");
    $chart_stmt->execute([$devices[0]['device_id']]);
    // Fetch and reverse to show oldest to newest
    $response['chart_data'] = array_reverse($chart_stmt->fetchAll(PDO::FETCH_ASSOC));
}
echo json_encode($response);