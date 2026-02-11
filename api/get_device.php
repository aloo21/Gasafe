<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}
try {
    $stmt = $pdo->prepare("
        SELECT device_id, device_uid, device_name, status, last_seen, created_at
        FROM devices
        WHERE user_id = ?
        ORDER BY device_id ASC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $devices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $offlineThresholdSeconds = 120; // يعتبر الجهاز غير متصل إذا لم يبلّغ خلال دقيقتين
    $nowTs = time();
    foreach ($devices as &$d) {
        $s = $pdo->prepare("
            SELECT reading_time, lpg_concentration
            FROM sensor_data
            WHERE device_id = ?
            ORDER BY reading_time DESC
            LIMIT 1
        ");
        $s->execute([$d['device_id']]);
        $last = $s->fetch(PDO::FETCH_ASSOC);
        $d['last_reading_time'] = $last ? $last['reading_time'] : null;
        if ($last && isset($last['lpg_concentration'])) {
            $raw = floatval($last['lpg_concentration']);
            // طبيع القيم إلى نسبة مئوية (0-100)
            $percent = $raw > 100 ? min(100, round($raw / 10)) : max(0, min(100, round($raw)));
            $d['last_gas_level'] = $percent;
        } else {
            $d['last_gas_level'] = null;
        }
        // جلب عتبة الجهاز (افتراضي 40)
        $thr = $pdo->prepare("SELECT COALESCE(danger_threshold, 20) AS thr FROM devices WHERE device_id = ?");
        $thr->execute([$d['device_id']]);
        $thrRow = $thr->fetch(PDO::FETCH_ASSOC);
        $deviceThreshold = $thrRow ? intval($thrRow['thr']) : 20;
        $d['danger_threshold'] = $deviceThreshold;
        // تحديد قدم آخر ظهور/قراءة
        $lastSeenTs = !empty($d['last_seen']) ? strtotime($d['last_seen']) : null;
        $lastReadingTs = !empty($d['last_reading_time']) ? strtotime($d['last_reading_time']) : null;
        $freshTs = max($lastSeenTs ?? 0, $lastReadingTs ?? 0);
        $isStale = ($freshTs === 0) || (($nowTs - $freshTs) > $offlineThresholdSeconds);
        if ($isStale) {
            $d['status'] = ($d['status'] === 'unclaimed') ? 'unclaimed' : 'offline';
        } else {
            // تحديث حالة الجهاز حسب القراءة الأخيرة (>threshold خطر)
            if ($d["last_gas_level"] !== null && $d["last_gas_level"] > $deviceThreshold) {
                $d["status"] = 'alert';
            } else {
                // إذا لم يكن في حالة خطر، فإنه متصل (ما لم يكن غير مطالب به)
                $d["status"] = ($d["status"] === 'unclaimed') ? 'unclaimed' : 'online';
            } } }

    // تحديد حالة النظام العامة مع تجاهل الأجهزة القديمة/غير المتصلة
    $system_status = 'normal';
    foreach ($devices as $dev) {
        $lastSeenTs = !empty($dev['last_seen']) ? strtotime($dev['last_seen']) : null;
        $lastReadingTs = !empty($dev['last_reading_time']) ? strtotime($dev['last_reading_time']) : null;
        $freshTs = max($lastSeenTs ?? 0, $lastReadingTs ?? 0);
        $isStale = ($freshTs === 0) || (($nowTs - $freshTs) > $offlineThresholdSeconds);
        if (!$isStale && $dev['last_gas_level'] !== null && $dev['last_gas_level'] > ($dev['danger_threshold'] ?? 20)) {
            $system_status = 'danger';
            break;
        } }

    echo json_encode(['devices' => $devices, 'system_status' => $system_status], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log("Database error in get_device: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}