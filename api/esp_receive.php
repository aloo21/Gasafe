<?php
// api/esp_receive.php

ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

// Allow only GET for simple ESP32 requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Only GET method allowed']);
    exit(); }
require_once __DIR__ . '/../includes/db_connect.php'; // provides $pdo (PDO)
// Resolve device: prefer device_uid (string), fallback to device_id (int)
$deviceId = null;
if (isset($_GET['device_uid']) && $_GET['device_uid'] !== '') {
    $uid = trim($_GET['device_uid']);
    $stmt = $pdo->prepare('SELECT device_id FROM devices WHERE device_uid = ? LIMIT 1');
    $stmt->execute([$uid]);
    $row = $stmt->fetch();
    if ($row) {
        $deviceId = (int)$row['device_id'];
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Device not found by device_uid']);
        exit();
    }
} elseif (isset($_GET['device_id'])) {
    $deviceId = (int)$_GET['device_id'];
    $stmt = $pdo->prepare('SELECT device_id FROM devices WHERE device_id = ? LIMIT 1');
    $stmt->execute([$deviceId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Device not found by device_id']);
        exit();
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Missing device_uid or device_id']);
    exit();}
if (!isset($_GET['value'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing value']);
    exit();}

$value = (int)$_GET['value'];
$value = max(0, min(100, $value));
try {
    // Insert reading
    $ins = $pdo->prepare('INSERT INTO sensor_data (device_id, lpg_concentration, reading_time) VALUES (?, ?, NOW())');
    $ins->execute([$deviceId, $value]);

    // Fetch per-device threshold (fallback to 20)
    $thrStmt = $pdo->prepare('SELECT COALESCE(danger_threshold, 20) AS thr FROM devices WHERE device_id = ?');
    $thrStmt->execute([$deviceId]);
    $thrRow = $thrStmt->fetch();
    $threshold = $thrRow ? (int)$thrRow['thr'] : 20;

    // Update device status using device-specific threshold
    $status = ($value > $threshold) ? 'alert' : 'online';
    $upd = $pdo->prepare('UPDATE devices SET status = ?, last_seen = NOW() WHERE device_id = ?');
    $upd->execute([$status, $deviceId]);
    echo json_encode(['success' => true, 'device_id' => $deviceId, 'status' => $status, 'value' => $value, 'threshold' => $threshold], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Database error in esp_receive: ' . $e->getMessage());
    echo json_encode(['error' => 'Database error']);
}
?>