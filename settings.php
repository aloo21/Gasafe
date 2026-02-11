<?php
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';
requireLogin();
$success = '';
$error = '';

// Get current user data
try {
    $user_data = getCurrentUser();
    if (!$user_data) {
        $error = 'حدث خطأ في تحميل بيانات المستخدم';
    }
} catch(Exception $e) {
    $error = 'حدث خطأ في تحميل البيانات: ' . $e->getMessage();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        if (empty($name) || empty($email)) {
            $error = 'يرجى ملء جميع الحقول';
        } else {
            try {
                $stmt = $GLOBALS['pdo']->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
                $stmt->execute([$email, $_SESSION['user_id']]);
                if ($stmt->fetch()) {
                    $error = 'البريد الإلكتروني مستخدم بالفعل';
                } else {
                    $stmt = $GLOBALS['pdo']->prepare("UPDATE users SET name = ?, email = ? WHERE user_id = ?");
                    $stmt->execute([$name, $email, $_SESSION['user_id']]);
                    $_SESSION['name'] = $name;
                    $_SESSION['email'] = $email;
                    $user_data = getCurrentUser();
                    $success = 'تم تحديث الملف الشخصي بنجاح';
                }
            } catch(PDOException $e) {
                $error = 'حدث خطأ في النظام، يرجى المحاولة لاحقاً';
            } } }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'يرجى ملء جميع حقول كلمة المرور';
        } elseif ($new_password !== $confirm_password) {
            $error = 'كلمة المرور الجديدة وتأكيدها غير متطابقتين';
        } elseif (strlen($new_password) < 6) {
            $error = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل';
        } else {
            try {
                $stmt = $GLOBALS['pdo']->prepare("SELECT password_hash FROM users WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
                if ($user && password_verify($current_password, $user['password_hash'])) {
                    $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $GLOBALS['pdo']->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
                    $stmt->execute([$new_password_hash, $_SESSION['user_id']]);
                    $success = 'تم تغيير كلمة المرور بنجاح';
                } else {
                    $error = 'كلمة المرور الحالية غير صحيحة';
                }
            } catch(PDOException $e) {
                $error = 'حدث خطأ في النظام، يرجى المحاولة لاحقاً';
            } } } }

$page_title = 'الإعدادات - GASAFE';
include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">إعدادات الحساب</h2>
                <p class="text-muted">إدارة معلومات حسابك وكلمة المرور</p>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($user_data): ?>
                    <div class="accordion" id="settingsAccordion">
                        <div class="card mb-3">
                            <div class="card-header" id="profileHeading">
                                <h2 class="mb-0">
                                    <button class="btn btn-link btn-block text-right" type="button" data-toggle="collapse" data-target="#profileCollapse" aria-expanded="true" aria-controls="profileCollapse">
                                        معلومات الملف الشخصي
                                    </button>
                                </h2>
                            </div>
                            <div id="profileCollapse" class="collapse show" aria-labelledby="profileHeading" data-parent="#settingsAccordion">
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="form-group">
                                            <label for="name" class="form-label">الاسم الكامل</label>
                                            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($user_data['name'] ?? ''); ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="email" class="form-label">البريد الإلكتروني</label>
                                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" required>
                                        </div>
                                        <button type="submit" name="update_profile" class="btn btn-outline btn-sm">تحديث المعلومات</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="card mb-3">
                            <div class="card-header" id="passwordHeading">
                                <h2 class="mb-0">
                                    <button class="btn btn-link btn-block text-right collapsed" type="button" data-toggle="collapse" data-target="#passwordCollapse" aria-expanded="false" aria-controls="passwordCollapse">
                                        تغيير كلمة المرور
                                    </button>
                                </h2>
                            </div>
                            <div id="passwordCollapse" class="collapse" aria-labelledby="passwordHeading" data-parent="#settingsAccordion">
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="form-group">
                                            <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                                            <input type="password" id="current_password" name="current_password" class="form-control" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="new_password" class="form-label">كلمة المرور الجديدة</label>
                                            <input type="password" id="new_password" name="new_password" class="form-control" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="confirm_password" class="form-label">تأكيد كلمة المرور الجديدة</label>
                                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                                        </div>
                                        <button type="submit" name="change_password" class="btn btn-outline btn-sm">تغيير كلمة المرور</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header" id="accountHeading">
                                <h2 class="mb-0">
                                    <button class="btn btn-link btn-block text-right collapsed" type="button" data-toggle="collapse" data-target="#accountCollapse" aria-expanded="false" aria-controls="accountCollapse">
                                        إعدادات الحساب
                                    </button>
                                </h2>
                            </div>
                            <div id="accountCollapse" class="collapse" aria-labelledby="accountHeading" data-parent="#settingsAccordion">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>نوع الحساب:</strong> <?php echo ($user_data['role_name'] ?? 'User') == 'Administrator' ? 'مدير' : 'مستخدم'; ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>حالة الحساب:</strong> نشط</p>
                                        </div>
                                    </div>
                                    <div class="mt-4">
                                        <a href="user_dashboard.php" class="btn btn-outline btn-sm">العودة للوحة التحكم</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger">تعذر تحميل بيانات المستخدم. يرجى <a href="logout.php">تسجيل الدخول</a> مرة أخرى.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php 
// Additional JavaScript for accordion functionality
$additional_js = '<script src="assets/js/bootstrap.min.js"></script>';

include 'includes/footer.php'; 
?>