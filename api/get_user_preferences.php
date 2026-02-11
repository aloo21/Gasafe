<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/security.php';
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'غير مسموح']);
    exit;
}
$user_id = $_SESSION['user_id'];

try {
    // Get user preferences
    $stmt = $pdo->prepare("SELECT alert_tone FROM user_preferences WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $preferences = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$preferences) {
        // Return default preferences if none exist
        $preferences = ['alert_tone' => 'default'];
    }
    echo json_encode([
        'success' => true,
        'preferences' => $preferences
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()
    ]);
}
?>