<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $isLoggedIn ? ($_SESSION['name'] ?? 'مستخدم') : '';
$userRole = $isLoggedIn ? ($_SESSION['role_name'] ?? 'User') : '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'GASAFE'; ?></title>
    <link rel="stylesheet" href="assets/css/gasafe-theme.css">
    <!-- Additional page-specific styles can be added here -->
    <?php if (isset($additional_css)): ?>
        <?php echo $additional_css; ?>
    <?php endif; ?>
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <div class="logo-container">
                <img src="assets/images/1.jpg" alt="GASAFE Logo" class="header-logo">
                <div>
                    <div class="logo-text">GASAFE</div>
                    <div class="logo-subtitle">SMART SAFETY & INNOVATION</div>
                </div>
            </div> 
            <nav class="nav-links">
                <?php if ($isLoggedIn): ?>
                    <?php if ($userRole == 'Administrator'): ?>
                        <a href="admin.php" <?php echo basename($_SERVER['PHP_SELF']) == 'admin.php' ? 'class="active"' : ''; ?>>الإدارة</a>
                    <?php endif; ?>
                    <a href="settings.php" <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'class="active"' : ''; ?>>الإعدادات</a>
                    <a href="logout.php">تسجيل الخروج</a>
                <?php else: ?>
                    <a href="index.php" <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : ''; ?>>الرئيسية</a>
                    <a href="login.php" <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'class="active"' : ''; ?>>تسجيل الدخول</a>
                    <a href="register.php" <?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'class="active"' : ''; ?>>تسجيل جديد</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- نافذة الشات بوت (API) -->
    <div id="gasbath-chatbot-box" 
    style="display:none;position:fixed;bottom:110px;right:32px;width:350px;max-width:95vw;height:500px;
    background:linear-gradient(135deg,#005a8d 0%,#2a5298 50%,#005a8d 100%);box-shadow:0 8px 32px rgba(0,0,0,0.18);
    border-radius:18px;z-index:3100;overflow:hidden;border:2px solid #1e3c72;direction:rtl;flex-direction:column;">

        <div id="gasbath-chatbot-header" style="background:#1e3c72;color:#fff;padding:12px 18px;font-weight:bold;display:flex;align-items:center;justify-content:space-between;">
            <span style="color:#fff;">مساعد GASBATH</span>
            <button id="gasbath-chatbot-close" style="background:none;border:none;color:#fff;font-size:1.3em;cursor:pointer;">&times;</button>
        </div>
        <div id="gasbath-chatbot-body" style="flex:1;width:100%;padding:10px;overflow-y:auto;background:rgba(255, 255, 255, 1);
        backdrop-filter:blur(2px);display:flex;flex-direction:column;gap:8px;scrollbar-width:auto;">
        </div>

        <form id="gasbath-chatbot-form" style="display:flex;padding:10px;background:transparent;border-top:1px solid #eee;gap:5px;">
            <input id="gasbath-chatbot-input" type="text" placeholder="اكتب رسالتك..." autocomplete="off" style="flex:1;padding:8px 12px;border-radius:8px;border:1px solid #ddd;outline:none;">
            <button type="submit" style="background:linear-gradient(135deg,#00D4FF,#2a5298);color:#fff;border:none;border-radius:8px;padding:8px 16px;font-weight:bold;">إرسال</button>
        </form>
    </div>
    <!-- زر الشات بوت العائم -->
    <button id="gasbath-chatbot-fab" title="مساعد GASBATH" 
    style="position:fixed;bottom:32px;right:32px;z-index:3000;width:64px;height:64px;border-radius:50%;
    background:linear-gradient(135deg,#00D4FF,#2a5298);box-shadow:0 6px 24px rgba(0,0,0,0.18);
    border:none;display:flex;align-items:center;justify-content:center;transition:background 0.3s,box-shadow 0.3s;cursor:pointer;">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="12" cy="12" r="12" fill="#fff"/>
            <path d="M7 17V7a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H8l-3 3z" fill="#00D4FF"/>
            <circle cx="10" cy="11" r="1" fill="#fff"/>
            <circle cx="14" cy="11" r="1" fill="#fff"/>
        </svg>
    </button>
    <!-- نافذة الشات بوت -->
    <div id="gasbath-chatbot-box" 
    style="display:none;position:fixed;bottom:110px;left:32px;width:350px;max-width:95vw;height:500px;
    background:#fff;box-shadow:0 8px 32px rgba(0,0,0,0.18);border-radius:18px;z-index:3100;overflow:hidden;border:2px solid #00D4FF;direction:rtl;flex-direction:column;">
        <div id="gasbath-chatbot-header" style="background:#00D4FF;color:#fff;padding:12px 18px;font-weight:bold;display:flex;align-items:center;justify-content:space-between;">
            <span>مساعد GASBATH</span>
            <button id="gasbath-chatbot-close" style="background:none;border:none;color:#fff;font-size:1.3em;cursor:pointer;">&times;</button>
        </div>
        <div id="gasbath-chatbot-body" style="flex:1;width:100%;padding:10px;overflow-y:auto;background:#f8f9fa;"></div>
        <form id="gasbath-chatbot-form" style="display:flex;padding:10px;background:#fff;border-top:1px solid #eee;gap:5px;">
            <input id="gasbath-chatbot-input" type="text" placeholder="اكتب رسالتك..." autocomplete="off" 
            style="flex:1;padding:8px 12px;border-radius:8px;border:1px solid #ddd;outline:none;">
            <button type="submit" style="background:#1e3c72;color:#1e3c72;border:none;border-radius:8px;padding:8px 16px;font-weight:bold;">إرسال</button>
        </form>
    </div>
    <script src="assets/js/gasbath-chatbot.js"></script>
    <main class="main-content">
        <div class="container">