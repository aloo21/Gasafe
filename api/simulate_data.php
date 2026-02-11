<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../includes/db_connect.php';
header('Content-Type: application/json; charset=utf-8');
try {
    // تحديد الجهاز المطلوب: إما عبر device_uid النصي أو device_id الرقمي
    $deviceId = null;
    if (isset($_GET['device_uid']) && $_GET['device_uid'] !== '') {
        $uid = trim($_GET['device_uid']);
        $stmt = $pdo->prepare("SELECT device_id FROM devices WHERE device_uid = ? LIMIT 1");
        $stmt->execute([$uid]);
        $row = $stmt->fetch();
        if ($row) {
            $deviceId = (int)$row['device_id'];
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Unknown device_uid']);
            exit();
        }
    } elseif (isset($_GET['device_id'])) {
        $deviceId = (int)$_GET['device_id'];
        // تحقق أن الجهاز موجود
        $stmt = $pdo->prepare("SELECT device_id FROM devices WHERE device_id = ? LIMIT 1");
        $stmt->execute([$deviceId]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'Unknown device_id']);
            exit();
        }
    } else {
        // لا مُعرّف وارد
        http_response_code(400);
        echo json_encode(['error' => 'Missing device_uid or device_id']);
        exit();
    }
    // قراءة القيمة أو توليد قيمة افتراضية للاختبار
    if (isset($_GET['value'])) {
        $value = (int)$_GET['value'];
        $value = max(0, min(100, $value));
    } else {
        $value = (rand(1, 100) <= 85) ? rand(0, 35) : rand(41, 100);
    }
    // إدخال القراءة
    $ins = $pdo->prepare("INSERT INTO sensor_data (device_id, lpg_concentration, reading_time) VALUES (?, ?, NOW())");
    $ins->execute([$deviceId, $value]);
    // تحديث حالة الجهاز بناءً على القيمة (> 40 خطر)
    $newStatus = ($value > 40) ? 'alert' : 'online';
    $upd = $pdo->prepare("UPDATE devices SET status = ?, last_seen = NOW() WHERE device_id = ?");
    $upd->execute([$newStatus, $deviceId]);
    echo json_encode(['success' => true, 'device_id' => $deviceId, 'value' => $value, 'status' => $newStatus], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    error_log("Database error in simulate_data: " . $e->getMessage());
    echo json_encode(['error' => 'Database error']);
}