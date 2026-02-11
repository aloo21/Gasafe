<?php

session_start();
require_once 'includes/db_connect.php';
$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['delete_user'])) {
        $user_id = intval($_POST['user_id']);
        
        try {
            $pdo->beginTransaction();
            
            // Delete sensor data for all devices of this user
            $pdo->prepare("DELETE sd FROM sensor_data sd 
                          JOIN devices d ON sd.device_id = d.device_id 
                          WHERE d.user_id = ?
")->execute([$user_id]);
            
            // Delete alerts for all devices of this user
            $pdo->prepare("DELETE a FROM alerts a 
                          JOIN devices d ON a.device_id = d.device_id 
                          WHERE d.user_id = ?
")->execute([$user_id]);
            
            // Delete devices
            $pdo->prepare("DELETE FROM devices WHERE user_id = ?")->execute([$user_id]);           
            // Delete user
            $pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$user_id]);           
            // Commit transaction
            $pdo->commit();           
            $message = '<div class="alert alert-success">تم حذف المستخدم وجميع بياناته بنجاح!</div>';
            
        } catch (PDOException $e) {
            $pdo->rollback();
            $message = '<div class="alert alert-danger">خطأ في حذف البيانات: ' . $e->getMessage() . '</div>';
        }}
    
    if (isset($_POST['delete_device'])) {
        $device_id = intval($_POST['device_id']); 
        try {
            // Start transaction
            $pdo->beginTransaction();           
            // Delete sensor data
            $pdo->prepare("DELETE FROM sensor_data WHERE device_id = ?")->execute([$device_id]);          
            // Delete alerts
            $pdo->prepare("DELETE FROM alerts WHERE device_id = ?")->execute([$device_id]);         
            // Reset device to unclaimed status
            $pdo->prepare("UPDATE devices SET user_id = NULL, device_name = NULL, status = 'unclaimed', claimed_at = NULL WHERE device_id = ?")->execute([$device_id]);           
            // Commit transaction
            $pdo->commit();            
            $message = '<div class="alert alert-success">تم حذف بيانات الجهاز وإعادة تعيينه بنجاح!</div>';
            
        } catch (PDOException $e) {
            $pdo->rollback();
            $message = '<div class="alert alert-danger">خطأ في حذف بيانات الجهاز: ' . $e->getMessage() . '</div>';
        }}
    
    if (isset($_POST['clear_all_data'])) {
        try {
            // Start transaction
            $pdo->beginTransaction();           
            // Clear all sensor data
            $pdo->prepare("DELETE FROM sensor_data")->execute();          
            // Clear all alerts
            $pdo->prepare("DELETE FROM alerts")->execute();          
            // Reset all devices to unclaimed
            $pdo->prepare("UPDATE devices SET user_id = NULL, device_name = NULL, status = 'unclaimed', claimed_at = NULL")->execute();          
            // Delete all users
            $pdo->prepare("DELETE FROM users WHERE role_id != 1")->execute();           
            // Commit transaction
            $pdo->commit();           
            $message = '<div class="alert alert-success">تم مسح جميع البيانات بنجاح!</div>';
            
        } catch (PDOException $e) {
            $pdo->rollback();
            $message = '<div class="alert alert-danger">خطأ في مسح البيانات: ' . $e->getMessage() . '</div>';
        } } }

// Get all users with their devices
$users_stmt = $pdo->prepare("
    SELECT u.user_id, u.name, u.email, u.created_at,
           COUNT(d.device_id) as device_count
    FROM users u
    LEFT JOIN devices d ON u.user_id = d.user_id
    GROUP BY u.user_id
    ORDER BY u.created_at DESC
");
$users_stmt->execute();
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all devices
$devices_stmt = $pdo->prepare("
    SELECT d.device_id, d.device_uid, d.device_name, d.status, d.claimed_at,
           u.name as user_name, u.email as user_email,
           COUNT(sd.data_id) as data_count
    FROM devices d
    LEFT JOIN users u ON d.user_id = u.user_id
    LEFT JOIN sensor_data sd ON d.device_id = sd.device_id
    GROUP BY d.device_id
    ORDER BY d.claimed_at DESC
");
$devices_stmt->execute();
$devices = $devices_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'لوحة الإدارة - GASAFE';
include 'includes/header.php';
?>

<div class="admin-container">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">لوحة إدارة النظام</h2>
            <p class="text-muted">إدارة المستخدمين والأجهزة والبيانات</p>
        </div>
        <div class="card-body">
            <?php if($message) echo $message; ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h3 class="card-title">المستخدمون المسجلون (<?php echo count($users); ?>)</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <div class="alert alert-info">لا يوجد مستخدمون مسجلون.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>الاسم</th>
                                        <th>البريد الإلكتروني</th>
                                        <th>عدد الأجهزة</th>
                                        <th>تاريخ التسجيل</th>
                                        <th>إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['user_id']; ?></td>
                                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo $user['device_count']; ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <form method="post" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم وجميع بياناته؟')">
                                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                                <button type="submit" name="delete_user" class="btn btn-danger btn-sm">حذف</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card mb-4">
                <div class="card-header">
                    <h3 class="card-title">الأجهزة (<?php echo count($devices); ?>)</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($devices)): ?>
                        <div class="alert alert-info">لا توجد أجهزة مسجلة.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>UID</th>
                                        <th>اسم الجهاز</th>
                                        <th>الحالة</th>
                                        <th>المستخدم</th>
                                        <th>عدد القراءات</th>
                                        <th>تاريخ التفعيل</th>
                                        <th>إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($devices as $device): ?>
                                    <tr>
                                        <td><?php echo $device['device_id']; ?></td>
                                        <td><?php echo htmlspecialchars($device['device_uid']); ?></td>
                                        <td><?php echo htmlspecialchars($device['device_name'] ?: 'غير مفعل'); ?></td>
                                        <td><?php echo $device['status']; ?></td>
                                        <td><?php echo htmlspecialchars($device['user_name'] ?: 'غير مخصص'); ?></td>
                                        <td><?php echo $device['data_count']; ?></td>
                                        <td><?php echo $device['claimed_at'] ? date('Y-m-d H:i', strtotime($device['claimed_at'])) : 'غير مفعل'; ?></td>
                                        <td>
                                            <form method="post" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف بيانات هذا الجهاز؟')">
                                                <input type="hidden" name="device_id" value="<?php echo $device['device_id']; ?>">
                                                <button type="submit" name="delete_device" class="btn btn-danger btn-sm">مسح البيانات</button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card border-danger">
                <div class="card-header bg-danger text-white">
                    <h3 class="card-title">⚠️ منطقة خطر</h3>
                </div>
                <div class="card-body">
                    <p><strong>تحذير:</strong> هذا الإجراء سيحذف جميع البيانات نهائياً ولا يمكن التراجع عنه!</p>
                    <p>سيتم حذف:</p>
                    <ul>
                        <li>جميع المستخدمين المسجلين</li>
                        <li>جميع بيانات الأجهزة والقراءات</li>
                        <li>جميع التنبيهات والسجلات</li>
                    </ul>
                    <form method="post" onsubmit="return confirm('هل أنت متأكد من حذف جميع البيانات؟ هذا الإجراء لا يمكن التراجع عنه!')">
                        <button type="submit" name="clear_all_data" class="btn btn-danger">مسح جميع البيانات</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>