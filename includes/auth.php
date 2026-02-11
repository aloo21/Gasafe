<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Sanitize input data
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}
function requireLogin() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
    // تأكد من وجود متغيرات الجلسة الأساسية
    if (!isset($_SESSION['name']) || !isset($_SESSION['email'])) {
        // إذا لم تكن موجودة، حاول إعادة تحميلها من قاعدة البيانات
        try {
            // Check if db_connect.php is already included
            if (!class_exists('PDO')) {
                require_once 'db_connect.php'; 
            }
            // Check if users table exists
            $stmt = $GLOBALS['pdo']->query("SHOW TABLES LIKE 'users'");
            if ($stmt->rowCount() == 0) {
                // الجدول غير موجود، قم بتسجيل الخروج
                session_destroy();
                header("Location: login.php");
                exit();
            }    
            $stmt = $GLOBALS['pdo']->prepare("SELECT name, email, role_name FROM users WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);  
            if ($user) {
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role_name'] = $user['role_name'] ?? 'User';
            } else {
                // إذا لم يتم العثور على المستخدم، قم بتسجيل الخروج
                session_destroy();
                header("Location: login.php");
                exit();
            }
        } catch (PDOException $e) {
            // في حالة وجود خطأ في قاعدة البيانات، قم بتسجيل الخروج
            error_log("Auth error: " . $e->getMessage());
            session_destroy();
            header("Location: login.php");
            exit();
        } } }

// دالة للحصول على بيانات المستخدم الحالي
function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    try {
        // Check if db_connect.php is already included
        if (!class_exists('PDO')) {
            require_once 'db_connect.php';
        }
        // Check if users table exists
        $stmt = $GLOBALS['pdo']->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() == 0) {
            return null;
        }
        $stmt = $GLOBALS['pdo']->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get current user error: " . $e->getMessage());
        return null;
    } }
?>