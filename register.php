<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'includes/db_connect.php';
require_once 'includes/security.php';

$message = '';
$messageType = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = Security::sanitizeInput($_POST['name']);
    $email = Security::validateEmail($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $device_uid = isset($_POST['device_uid']) ? Security::sanitizeInput($_POST['device_uid']) : '';

    if (empty($name) || empty($email) || empty($password) || empty($device_uid)) {
        $message = 'جميع الحقول مطلوبة.';
        $messageType = 'error';
    } elseif (!$email) {
        $message = 'البريد الإلكتروني غير صحيح.';
        $messageType = 'error';
    } elseif ($password !== $confirm_password) {
        $message = 'كلمات المرور غير متطابقة.';
        $messageType = 'error';
    } else {
        // Check password strength
        $passwordErrors = Security::validatePasswordStrength($password);
        if (!empty($passwordErrors)) {
            $message = implode('<br>', $passwordErrors);
            $messageType = 'error';
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->rowCount() > 0) {
                $message = 'البريد الإلكتروني مستخدم بالفعل.';
                $messageType = 'error';
            } else {
                // Create new user
                $hashedPassword = Security::hashPassword($password);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
                
                if ($stmt->execute([$name, $email, $hashedPassword])) {
                    // Link device to this user by device_uid
                    $newUserId = $pdo->lastInsertId();
                    try {
                        // Try to find unclaimed device by UID
                        $dstmt = $pdo->prepare("SELECT device_id FROM devices WHERE device_uid = ? AND (status = 'unclaimed' OR user_id IS NULL)");
                        $dstmt->execute([$device_uid]);
                        $device = $dstmt->fetch(PDO::FETCH_ASSOC);
                        if ($device) {
                            $ustmt = $pdo->prepare("UPDATE devices SET user_id = ?, status = 'offline', claimed_at = NOW() WHERE device_id = ?");
                            // If claimed_at doesn't exist, fall back update without it
                            try {
                                $ustmt->execute([$newUserId, $device['device_id']]);
                            } catch (PDOException $e) {
                                $ustmt = $pdo->prepare("UPDATE devices SET user_id = ?, status = 'offline' WHERE device_id = ?");
                                $ustmt->execute([$newUserId, $device['device_id']]);
                            }
                            // تسجيل دخول المستخدم الجديد تلقائياً
                            $_SESSION['user_id'] = $newUserId;
                            $_SESSION['name'] = $name;
                            $_SESSION['email'] = $email;
                            $message = 'تم التسجيل وربط الجهاز بنجاح! يتم توجيهك للوحة التحكم...';
                            $messageType = 'success';
                            header('Refresh:2; url=user_dashboard.php');
                        } else {
                            $message = 'تم إنشاء الحساب لكن لم يتم العثور على جهاز بهذا الكود أو أنه مستخدم.';
                            $messageType = 'error';
                        }
                    } catch (PDOException $e) {
                        $message = 'تم إنشاء الحساب لكن حدث خطأ أثناء ربط الجهاز.';
                        $messageType = 'error';
                    }
                } else {
                    $message = 'حدث خطأ أثناء التسجيل.';
                    $messageType = 'error';
                } } } } }

$page_title = 'تسجيل جديد - GASAFE';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card">
            <div class="card-header text-center">
                <h2 class="card-title">تسجيل جديد</h2>
                <p class="text-muted">أنشئ حسابك الجديد في GASAFE</p>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType == 'error' ? 'danger' : 'success'; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="name" class="form-label">الاسم الكامل</label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="أدخل اسمك الكامل" required>
                    </div>
                    <div class="form-group">
                        <label for="email" class="form-label">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="أدخل بريدك الإلكتروني" required>
                    </div>
                        <div class="form-group">
                        <label for="password" class="form-label">كلمة المرور</label>
                        <div class="password-input-container">
                            <input type="password" id="password" name="password" class="form-control" placeholder="أدخل كلمة المرور" required>
                            <span class="password-toggle-icon" onclick="togglePasswordVisibility('password')"><i class="fas fa-eye"></i></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">تأكيد كلمة المرور</label>
                        <div class="password-input-container">
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="أعد إدخال كلمة المرور" required>
                            <span class="password-toggle-icon" onclick="togglePasswordVisibility('confirm_password')"><i class="fas fa-eye"></i></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="device_uid" class="form-label">كود الجهاز (UID)</label>
						<input type="text" id="device_uid" name="device_uid" class="form-control" placeholder="أدخل كود الجهاز" required>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn auth-form-button btn-block">تسجيل</button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center">
                <p>لديك حساب بالفعل؟ <a href="login.php" class="btn btn-outline btn-sm">تسجيل الدخول</a></p>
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
    }
}
</script>
</div>

<?php include 'includes/footer.php'; ?>