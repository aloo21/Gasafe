<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/security.php';
$message = '';
$messageType = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = Security::validateEmail($_POST['email']);
    $password = $_POST['password'];
    $clientIP = Security::getClientIP();
    if (empty($email) || empty($password)) {
        $message = 'البريد الإلكتروني وكلمة المرور مطلوبان.';
        $messageType = 'error';
    } elseif (!$email) {
        $message = 'البريد الإلكتروني غير صحيح.';
        $messageType = 'error';
    } elseif (Security::isRateLimited($GLOBALS['pdo'], $email)) {
        $message = 'تم تجاوز عدد محاولات تسجيل الدخول المسموحة. حاول مرة أخرى لاحقاً.';
        $messageType = 'error';
    } else {
        // Check user credentials
        try {
            $stmt = $GLOBALS['pdo']->prepare("SELECT user_id, name, email, password_hash, role_name FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && Security::verifyPassword($password, $user['password_hash'])) {
                // Successful login
                try {
                    // Log login attempt
                    Security::logLoginAttempt($GLOBALS['pdo'], $email, true, $clientIP);
                    // Set all session variables
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role_name'] = $user['role_name'] ?? 'User';
                    $_SESSION['last_activity'] = time();
                    
                    // Make sure session data is written before redirect
                    session_write_close();
                    // توجيه الأدمن حسب البريد أو الدور
                    $isAdmin = (strtolower($user['email']) === 'admin@example.com') ||
                        (strtolower($_SESSION['role_name']) === 'administrator' || strtolower($_SESSION['role_name']) === 'admin');
                    $redirectUrl = $isAdmin ? 'admin.php' : 'user_dashboard.php';
                    header("Location: $redirectUrl");
                    exit();
                } catch (Exception $e) {
                    // Log error but continue with login
                    error_log("Login error: " . $e->getMessage());
                    // Still try to redirect even if logging fails
                    session_write_close();
                    header("Location: user_dashboard.php");
                    exit();
                }
            } else {
                // Failed login
                try {
                    Security::logLoginAttempt($GLOBALS['pdo'], $email, false, $clientIP);
                } catch (Exception $e) {
                    // Log error but don't interrupt the login process
                    error_log("Failed to log login attempt: " . $e->getMessage());
                }
                $message = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
                $messageType = 'error';
            }
        } catch (PDOException $e) {
            die("Database error: " . $e->getMessage());
        } } }

$page_title = 'تسجيل الدخول - GASAFE';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card">
            <div class="card-header text-center">
                <h2 class="card-title">تسجيل الدخول</h2>
                <p class="text-muted">أدخل بياناتك للوصول إلى حسابك</p>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType == 'error' ? 'danger' : 'success'; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>   
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email" class="form-label">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="أدخل بريدك الإلكتروني" required>
                    </div>
                                      <div class="form-group password-toggle-group">
                        <label for="password" class="form-label">كلمة المرور</label>
                        <input type="password" id="password" name="password" class="form-control" placeholder="أدخل كلمة المرور" required>
                        <span class="password-toggle-icon" onclick="togglePasswordVisibility('password')"><i class="fas fa-eye"></i></span>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn auth-form-button btn-block">دخول</button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center">
                <p>ليس لديك حساب؟ <a href="register.php" class="btn btn-outline btn-sm">تسجيل جديد</a></p>
                <p class="mt-2">حساب تجريبي: admin@example.com / password</p>
            </div>
        </div>
    </div>
</div>
<script>
function togglePasswordVisibility(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = field.nextElementSibling.querySelector("i");
    if (field.type === "password") {
        field.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        field.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }}
</script>
<?php include 'includes/footer.php'; ?>