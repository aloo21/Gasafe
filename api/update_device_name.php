<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

// Get JSON data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Validate input
if (!isset($data['device_id']) || !isset($data['device_name']) || empty($data['device_name'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid input']);
    exit();
}
$device_id = intval($data['device_id']);
$device_name = trim($data['device_name']);
try {
    // Check if device belongs to user
    $stmt = $pdo->prepare("SELECT user_id FROM devices WHERE device_id = ?");
    $stmt->execute([$device_id]);
    $device = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$device || $device['user_id'] != $_SESSION['user_id']) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Device not found or access denied']);
        exit();
    }
    
    // Update device name
    $stmt = $pdo->prepare("UPDATE devices SET device_name = ? WHERE device_id = ?");
    $stmt->execute([$device_name, $device_id]);
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>