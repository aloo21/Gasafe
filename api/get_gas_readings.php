<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
session_start();
require_once "../includes/db_connect.php";
require_once "../includes/auth.php";
header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401 );
    echo json_encode(["error" => "Not authenticated"]);
    exit();
}
try {
    $userId = $_SESSION["user_id"];
    $deviceId = null;

    // إذا تم تحديد device_id في الطلب، استخدمه
    if (isset($_GET["device_id"]) && (int)$_GET["device_id"] > 0) {
        $deviceId = (int)$_GET["device_id"];
        // تحقق من أن الجهاز يخص المستخدم الحالي
        $stmt = $pdo->prepare("SELECT device_id FROM devices WHERE device_id = ? AND user_id = ?");
        $stmt->execute([$deviceId, $userId]);
        if (!$stmt->fetch()) {
            http_response_code(403 );
            echo json_encode(["error" => "Device not found or not associated with user"]);
            exit();
        }
    } else {
        // إذا لم يتم تحديد device_id، جلب آخر جهاز نشط للمستخدم
        $stmt = $pdo->prepare("
            SELECT d.device_id
            FROM devices d
            LEFT JOIN sensor_data sd ON d.device_id = sd.device_id
            WHERE d.user_id = ?
            ORDER BY sd.reading_time DESC, d.last_seen DESC
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if ($row) {
            $deviceId = (int)$row["device_id"];
        } }

    if (!$deviceId) {
        echo json_encode(["readings" => []]);
        exit();
    }

    // جلب آخر 20 قراءة للجهاز المحدد خلال آخر 10 دقائق
    $stmt = $pdo->prepare("
        SELECT reading_time, lpg_concentration
        FROM sensor_data
        WHERE device_id = ?
          AND reading_time >= (NOW() - INTERVAL 10 MINUTE)
        ORDER BY reading_time ASC
        LIMIT 20
    ");
    $stmt->execute([$deviceId]);
    $readings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $formattedReadings = [];
    foreach ($readings as $reading) {
        $formattedReadings[] = [
            "timestamp" => $reading["reading_time"],
            "gas_level" => (int)$reading["lpg_concentration"]
        ]; }

    echo json_encode(["readings" => $formattedReadings], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log("Database error in get_gas_readings: " . $e->getMessage());
    http_response_code(500 );
    echo json_encode(["error" => "Database error"]);
}
?>