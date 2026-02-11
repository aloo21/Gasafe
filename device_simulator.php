<?php
// device_simulator.php - سكربت محاكاة ذكي "ذو ذاكرة"
// شغله من نافذة الأوامر (Terminal) باستخدام: php device_simulator.php

// هذا السكربت يتطلب أن يكون ملف db_connect.php في مجلد includes
require_once 'includes/db_connect.php';
require_once 'includes/mailer.php';

echo "Smart Device Simulator (Stateful) Started...\n";

// جلب كل الأجهزة النشطة (التي تم تفعيلها)
$stmt = $pdo->query("SELECT device_id FROM devices WHERE status != 'unclaimed'");
$device_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($device_ids)) {
    echo "No active devices found. Waiting for devices to be claimed...\n";
    sleep(10); // انتظر قليلاً قبل المحاولة مرة أخرى
    // In a real scenario, you might loop here or exit
}

// إنشاء "ذاكرة" لحالة كل جهاز
$device_states = [];
foreach ($device_ids as $id) {
    $device_states[$id] = [
        'state' => 'normal', // الحالات: normal, leaking
        'leak_duration' => 0 // عداد مدة التسرب
    ];
}

// --- الحلقة الرئيسية ---
while (true) {
    // تحديث قائمة الأجهزة النشطة في كل دورة
    $stmt = $pdo->query("SELECT device_id FROM devices WHERE status != 'unclaimed'");
    $current_device_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($current_device_ids as $device_id) {
        // إذا كان الجهاز جديداً، أضفه إلى الذاكرة
        if (!isset($device_states[$device_id])) {
            $device_states[$device_id] = ['state' => 'normal', 'leak_duration' => 0];
            echo "New device #$device_id detected and added to simulator.\n";
        }

        $currentState = &$device_states[$device_id];

        // تحديد البيانات بناءً على الحالة
        if ($currentState['state'] === 'leaking') {
            if ($currentState['leak_duration'] < 3) { // استمر في التسرب لـ 3 دقائق
                $lpg = rand(1000, 1500);
                echo "!!! [Device $device_id] LEAK PERSISTS (Minute: " . ($currentState['leak_duration'] + 1) . ") !!!\n";
                $currentState['leak_duration']++;
            } else {
                // ابدأ تقليل تدريجي لمحاكاة العودة للوضع الطبيعي
                $lpg = rand(50, 350);
                echo "--- [Device $device_id] Gas level decreasing... ---\n";
                if ($lpg < 400) {
                    $currentState['state'] = 'normal';
                    $currentState['leak_duration'] = 0;
                    echo "✅ [Device $device_id] Returned to NORMAL state.\n";
                }
            }
            $temp = rand(25, 30);
        } else { // الحالة الطبيعية
            if (rand(1, 100) <= 5) { // احتمال 5% لبدء تسرب
                $currentState['state'] = 'leaking';
                $currentState['leak_duration'] = 0;
                $lpg = rand(1000, 1500);
                echo "💥 [Device $device_id] NEW LEAK DETECTED! 💥\n";

                // إرسال بريد عند التسرب
                try {
                    $info_stmt = $pdo->prepare("
                        SELECT u.email, u.name, d.device_name 
                        FROM devices d 
                        JOIN users u ON d.user_id = u.user_id 
                        WHERE d.device_id = ?
                    ");
                    $info_stmt->execute([$device_id]);
                    $info = $info_stmt->fetch(PDO::FETCH_ASSOC);

                    if ($info) {
                        echo "--> Found user '{$info['name']}' with email '{$info['email']}' for device '{$info['device_name']}'.\n";
                        echo "--> Attempting to send alert email...\n";
                        
                        if (sendLeakEmail($info['email'], $info['name'], $info['device_name'])) {
                            echo "✅ Email sent successfully!\n";
                        } else {
                            echo "❌ Failed to send email. Check mailer logs or configuration in mailer.php.\n";
                        }
                    } else {
                        echo "--> Could not find user information for device_id: $device_id. Cannot send email.\n";
                    }
                } catch (PDOException $e) {
                    echo "--> DATABASE ERROR while fetching user info: " . $e->getMessage() . "\n";
                }

                $temp = rand(25, 30);
            } else {
                // قراءات آمنة غالباً
                $lpg = rand(50, 350);
                $temp = rand(22, 28);
            }
        }

        // إدراج البيانات
        $sql = "INSERT INTO sensor_data (device_id, lpg_concentration, temperature) VALUES (?, ?, ?)";
        $stmt_insert = $pdo->prepare($sql);
        $stmt_insert->execute([$device_id, $lpg, $temp]);
        echo "Data inserted for device ID: $device_id (LPG: $lpg)\n";

        // ✅ تحديث حالة الجهاز عند كل إرسال بناءً على القراءة
        // استخدم عتبة منخفضة أقرب للواجهة (>40%)
        $newStatus = ($lpg > 400) ? 'alert' : 'online';
        $upd = $pdo->prepare("UPDATE devices SET status = ?, last_seen = NOW() WHERE device_id = ?");
        $upd->execute([$newStatus, $device_id]);
    }

    echo "---------------- Waiting for 60 seconds ----------------\n\n";
    sleep(60);
}