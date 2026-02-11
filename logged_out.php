<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: user_dashboard.php");
    exit();
}
$page_title = 'تم تسجيل الخروج - GASAFE';
include 'includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card text-center">
            <div class="card-body">
                <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" fill="currentColor" class="bi bi-check-circle-fill text-success mb-4" viewBox="0 0 16 16">
                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
                </svg>
                <h2 class="card-title">تم تسجيل الخروج بنجاح!</h2>
                <p class="text-muted">شكراً لاستخدامك نظام GASAFE</p>               
                <div class="d-flex justify-content-center mt-4">
                    <a href="login.php" class="btn btn-outline-secondary mx-2">تسجيل الدخول</a>
                    <a href="register.php" class="btn btn-outline-secondary mx-2">إنشاء حساب جديد</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>