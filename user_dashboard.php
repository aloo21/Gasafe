<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/db_connect.php';
require_once 'includes/security.php';
require_once 'includes/auth.php';

$page_title = 'لوحة تحكم المستخدم';
$message = '';

// جلب أجهزة المستخدم مع بيانات المستشعر الأخيرة
try {
    $stmt = $pdo->prepare("SELECT * FROM devices WHERE user_id = ? ORDER BY device_name");
    $stmt->execute([$_SESSION['user_id']]);
    $devices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($devices as &$device) {
        $device['last_reading_time'] = null;
        $device['last_gas_level'] = null;
    }
} catch (PDOException $e) {
    $devices = [];
    $message = '<div class="alert alert-danger">خطأ في جلب بيانات الأجهزة: ' . $e->getMessage() . '</div>';
}

// تحديد حالة النظام العامة وفق عتبة كل جهاز
$system_status = 'normal';
foreach ($devices as $device) {
    $threshold = isset($device['danger_threshold']) ? (int)$device['danger_threshold'] : 20;
    if ($device["last_gas_level"] !== null && $device["last_gas_level"] > $threshold) {
        $system_status = 'danger';
        break;
    }
}

include 'includes/header.php';
?>

<style>
    .dashboard-container {
        max-width: 1200px;
        margin: 20px auto;
        padding: 0 20px;
    }
    
    .dashboard-header {
        background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        color: white;
        padding: 20px;
        border-radius: 15px;
        margin-bottom: 25px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    }
    
    .status-banner {
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 25px;
        text-align: center;
        font-weight: bold;
    }
    
    .status-normal {
        background-color: rgba(40, 167, 69, 0.1);
        color: #28a745;
        border: 1px solid rgba(40, 167, 69, 0.2);
    }
    
    .status-danger {
        background-color: rgba(255, 107, 107, 0.1);
        color: #dc3545;
        border: 1px solid rgba(255, 107, 107, 0.2);
    }
    
    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
    }
    
    .device-card {
        position: relative;
        border-radius: 15px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        background: white;
        transition: transform 0.3s ease;
    }
    
    .device-card:hover {
        transform: translateY(-5px);
    }
    
    .device-status {
        position: absolute;
        top: 15px;
        left: 15px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
    }
    
    .status-online {
        background-color: #28a745;
    }
    
    .status-offline {
        background-color: #6c757d;
    }
    
    .status-alert {
        background-color: #dc3545;
    }
    
    .device-info {
        margin-top: 15px;
    }
    
    .device-info p {
        margin-bottom: 5px;
    }
    
    .gas-level-indicator {
        height: 20px;
        border-radius: 10px;
        background-color: #e9ecef;
        margin-top: 10px;
        overflow: hidden;
    }
    
    .gas-level-bar {
        height: 100%;
        border-radius: 10px;
        transition: width 0.3s ease;
    }
    
    .gas-level-safe {
        background-color: #28a745;
    }
    
    .gas-level-danger {
        background-color: #dc3545;
    }
    
    .chart-container {
        position: relative;
        height: 400px;
        width: 100%;
    }
    
    .no-devices {
        text-align: center;
        padding: 30px;
        color: #6c757d;
    }
    
    @media (max-width: 992px) {
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
    }
    
    @keyframes dangerPulse {
        0% { transform: scale(1); box-shadow:0 25px 80px rgba(0,0,0,0.8); }
        50% { transform: scale(1.02); box-shadow:0 30px 100px rgba(220,53,69,0.6); }
        100% { transform: scale(1); box-shadow:0 25px 80px rgba(0,0,0,0.8); }
    }

    #danger-ok-btn:hover {
        background:#c82333 !important;
        transform: translateY(-2px);
        box-shadow:0 8px 25px rgba(220,53,69,0.6) !important;
    }
</style>

<div class="dashboard-container">
    <div class="dashboard-header">
        <div>
            <h1>مرحباً، <?php echo htmlspecialchars($_SESSION['name'] ?? 'مستخدم'); ?></h1>
            <p>مرحباً بك في لوحة تحكم GASAFE</p>
        </div>
    </div>

    <?php if($message) echo $message; ?>

    <div id="status-banner" class="status-banner status-<?php echo $system_status; ?>">
        <h2 id="status-text">
            <?php
            switch ($system_status) {
                case 'normal':
                    echo 'النظام يعمل بشكل طبيعي';
                    break;
                case 'danger':
                    echo 'خطر: تم اكتشاف تسرب غاز!';
                    break;
            }
            ?>
        </h2>
    </div>

    <div class="dashboard-grid">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">أجهزتي</h3>
            </div>
            <div class="card-body">
                <?php if (empty($devices)): ?>
                    <div class="no-devices">
                        <p>لا توجد أجهزة مضافة. قم بإضافة جهاز جديد للبدء.</p>
                    </div>
                <?php else: ?>
                    <div id="devices-list" class="devices-list">
                        <?php foreach ($devices as $device): ?>
                            <div class="device-card">
                                <div class="device-status <?php echo $device['status']; ?>"></div>
                                <h4><?php echo htmlspecialchars($device['device_name'] ?: $device['device_uid']); ?></h4>
                                <p class="text-muted">الكود: <?php echo htmlspecialchars($device['device_uid']); ?></p>
                                
                                <div class="device-info">
                                    <p>الحالة: 
                                        <span class="<?php echo $device['status']; ?>">
                                            <?php
                                            switch ($device['status']) {
                                                case 'online':
                                                    echo 'متصل';
                                                    break;
                                                case 'offline':
                                                    echo 'غير متصل';
                                                    break;
                                                case 'alert':
                                                    echo 'تنبيه';
                                                    break;
                                                default:
                                                    echo 'غير معروف';
                                            }
                                            ?>
                                        </span>
                                    </p>
                                    
                                    <?php if ($device['last_reading_time']): ?>
                                        <p>آخر قراءة: <?php echo date('Y-m-d H:i', strtotime($device['last_reading_time'])); ?></p>
                                        
                                        <?php
                                        $gas_level = $device["last_gas_level"] ?? 0;
                                        $threshold = isset($device['danger_threshold']) ? (int)$device['danger_threshold'] : 20;
                                        $status_class = 'gas-level-safe';
                                        $status_text = 'آمن';
                                        
                                        if ($gas_level > $threshold) {
                                            $status_class = 'gas-level-danger';
                                            $status_text = 'خطر';
                                        }
                                        ?>
                                        
                                        <p>مستوى الغاز: <?php echo $gas_level; ?>% - <span class="<?php echo $status_class; ?>"><?php echo $status_text; ?></span> (العتبة: <?php echo $threshold; ?>%)</p>
                                        
                                        <div class="gas-level-indicator">
                                            <div class="gas-level-bar <?php echo $status_class; ?>" style="width: <?php echo min($gas_level, 100); ?>%"></div>
                                        </div>
                                    <?php else: ?>
                                        <p>لا توجد بيانات متاحة</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">مراقبة مستوى الغاز (آخر 20 قراءة)</h3>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="gasChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Audio element for alarm sound -->
<audio id="alarm-sound" preload="auto" loop style="display:none;">
    <source src="assets/audio/alarm.mp3" type="audio/mpeg">
    <source src="assets/audio/alarm.wav" type="audio/wav">
    <source src="assets/audio/alarm.ogg" type="audio/ogg">
    متصفحك لا يدعم تشغيل الصوت
</audio>

<!-- Danger Alert Modal -->
<div id="dangerAlert" onclick="if(event.target.id==='dangerAlert'){closeDangerAlert();}" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:99999; align-items:center; justify-content:center; backdrop-filter:blur(5px);">
    <div onclick="event.stopPropagation();" style="background:#fff; border-radius:20px; width:90%; max-width:500px; box-shadow:0 25px 80px rgba(0,0,0,0.8); overflow:hidden; animation: dangerPulse 0.8s infinite; border:5px solid #dc3545;">
        <div style="background:linear-gradient(45deg, #dc3545, #ff6b6b); color:#fff; padding:30px; text-align:center;">
            <h1 style="font-size:32px; font-weight:bold; margin:0; text-shadow:2px 2px 4px rgba(0,0,0,0.3);">🚨 خطر تسرب غاز 🚨</h1>
        </div>
        <div style="padding:40px; text-align:center;">
            <p style="color:#dc3545; font-weight:bold; font-size:24px; margin-bottom:20px;">تم اكتشاف تسرب غاز خطير!</p>
            <p style="color:#666; font-size:18px; line-height:1.6; margin-bottom:30px;">يرجى إغلاق مصدر الغاز فوراً والتأكد من السلامة</p>
            <button id="danger-ok-btn" onclick="closeDangerAlert();" style="background:#dc3545; color:#fff; border:none; padding:15px 40px; font-size:20px; font-weight:bold; border-radius:10px; cursor:pointer; box-shadow:0 5px 15px rgba(220,53,69,0.4); transition:all 0.3s;">حسناً</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    console.log("Dashboard loaded");
    
    // طلب إذن الإشعارات
    if ("Notification" in window && Notification.permission === "default") {
        Notification.requestPermission();
    }
    
    // متغيرات التحكم - محدثة مع نظام التأخير
    window.dangerModalShown = false;
    window.alarmAudio = null;
    window.audioEnabled = false;
    window.lastAlertTime = null;
    window.alertCooldownPeriod = 10 * 1000; // تم التعديل للاختبار: 10 ثوانٍ بدلاً من دقيقتين // دقيقتين بالميلي ثانية
    window.dangerStartTime = null;
    
    // إعداد عنصر الصوت
    function initializeAlarmSound() {
        const alarmSound = document.getElementById("alarm-sound");
        if (alarmSound) {
            window.alarmAudio = alarmSound;
            alarmSound.volume = 0.8;
            console.log("تم إعداد الصوت");
        } else {
            console.error("لم يتم العثور على عنصر الصوت");
        }
    }
    
    // تفعيل الصوت عند أول تفاعل
    function enableAudioOnFirstInteraction() {
        if (window.alarmAudio && !window.audioEnabled) {
            console.log("محاولة تفعيل الصوت...");
            
            window.alarmAudio.volume = 0.01;
            window.alarmAudio.muted = true;
            
            const playPromise = window.alarmAudio.play();
            if (playPromise !== undefined) {
                playPromise.then(() => {
                    window.alarmAudio.pause();
                    window.alarmAudio.currentTime = 0;
                    window.alarmAudio.muted = false;
                    window.alarmAudio.volume = 0.8;
                    window.audioEnabled = true;
                    console.log("تم تفعيل الصوت بنجاح");
                }).catch(error => {
                    console.log("فشل تفعيل الصوت:", error.message);
                });
            }
        }
    }
    
    // تفعيل الصوت فور أي نقرة
    document.addEventListener('click', enableAudioOnFirstInteraction, { once: true });
    document.addEventListener('keydown', enableAudioOnFirstInteraction, { once: true });
    document.addEventListener('touchstart', enableAudioOnFirstInteraction, { once: true });
    
    // تهيئة الصوت والرسم البياني
    initializeAlarmSound();
    
    // جلب البيانات وتحديثها
    fetchDevices();
    setInterval(fetchDevices, 2000); // تحديث كل ثانيتين بدلاً من 5
    
    // إعداد الرسم البياني
    setTimeout(initializeGasChart, 1000);
    setInterval(updateGasChart, 1000); // تحديث كل 5 ثوانٍ بدلاً من 15
});

function fetchDevices() {
    fetch("api/get_device.php")
        .then(response => response.json())
        .then(data => {
            updateDevicesList(data.devices);
            updateSystemStatus(data.system_status);
        })
        .catch(error => console.error("خطأ في جلب البيانات:", error));
}

function updateDevicesList(devices) {
    const devicesList = document.getElementById("devices-list");
    
    if (!devices || devices.length === 0) {
        devicesList.innerHTML = '<div class="no-devices"><p>لا توجد أجهزة مضافة. قم بإضافة جهاز جديد للبدء.</p></div>';
        return;
    }
    
    devicesList.innerHTML = "";
    
    devices.forEach(device => {
        const deviceCard = document.createElement("div");
        deviceCard.className = "device-card";
        
        let statusClass = "", statusText = "";
        switch(device.status) {
            case "online":
                statusClass = "status-online";
                statusText = "متصل";
                break;
            case "offline":
                statusClass = "status-offline";
                statusText = "غير متصل";
                break;
            case "alert":
                statusClass = "status-alert";
                statusText = "خطر";
                break;
            default:
                statusClass = "status-offline";
                statusText = "غير معروف";
        }
        
        let gasLevel = device.last_gas_level || 0;
        let threshold = device.danger_threshold || 20;
        let gasStatusClass = gasLevel > threshold ? "gas-level-danger" : "gas-level-safe";
        let gasStatusText = gasLevel > threshold ? "خطر" : "آمن";
        
        let lastReadingHtml = device.last_reading_time 
            ? `<p>آخر قراءة: ${new Date(device.last_reading_time).toLocaleString("ar-SA")}</p>`
            : "<p>لا توجد بيانات متاحة</p>";
        
        let gasLevelHtml = device.last_reading_time
            ? `<p>مستوى الغاز: ${gasLevel}% - <span class="${gasStatusClass}">${gasStatusText}</span></p>
               <div class="gas-level-indicator">
                   <div class="gas-level-bar ${gasStatusClass}" style="width: ${Math.min(gasLevel, 100)}%"></div>
               </div>`
            : "";
        
        const displayName = device.device_name?.trim() || device.device_uid;
        
        deviceCard.innerHTML = `
            <div class="device-status ${statusClass}" title="${statusText}"></div>
            <h4>${displayName}</h4>
            <p class="text-muted">الكود: ${device.device_uid}</p>
            <div class="device-info">
                <p>الحالة: <span class="${statusClass}">${statusText}</span></p>
                ${lastReadingHtml}
                ${gasLevelHtml}
            </div>
        `;
        
        devicesList.appendChild(deviceCard);
    });
}

// دالة محدثة لإدارة حالة النظام مع التأخير الزمني
function updateSystemStatus(status) {
    const statusBanner = document.getElementById("status-banner");
    const statusText = document.getElementById("status-text");
    
    if (!statusBanner || !statusText) return;
    
    statusBanner.className = "status-banner";
    const currentTime = Date.now();
    
    switch (status) {
        case "normal":
            statusBanner.classList.add("status-normal");
            statusText.textContent = "النظام يعمل بشكل طبيعي";
            
            // إعادة تعيين متغيرات الخطر - لكن لا تغلق النافذة أو توقف الصوت
            // window.dangerModalShown = false; // لا تعيد تعيين هذا المتغير تلقائياً
            window.dangerStartTime = null;
            // لا تعيد تعيين lastAlertTime هنا
            // لا تتوقف النافذة والصوت تلقائياً - فقط عندما يضغط المستخدم
            break;
            
        case "danger":
            statusBanner.classList.add("status-danger");
            statusText.textContent = "خطر: تم اكتشاف تسرب غاز!";
            
            // تسجيل بداية الخطر إذا لم يتم تسجيلها من قبل
            if (!window.dangerStartTime) {
                window.dangerStartTime = currentTime;
                console.log("تم تسجيل بداية حالة الخطر:", new Date(window.dangerStartTime));
            }
            
            // تحقق من إمكانية إظهار النافذة
            const shouldShowModal = canShowDangerModal(currentTime);
            console.log("هل يجب إظهار النافذة؟", shouldShowModal, "النافذة معروضة حالياً؟", window.dangerModalShown);
            
            if (shouldShowModal && !window.dangerModalShown) {
                console.log("سيتم عرض النافذة الآن");
                showDangerModal();
            } else if (!shouldShowModal && !window.dangerModalShown) {
                // عرض رسالة انتظار إذا كانت النافذة في فترة التأخير
                const timeRemaining = getTimeUntilNextAlert(currentTime);
                if (timeRemaining > 0) {
                    console.log("الوقت المتبقي للتنبيه التالي:", Math.ceil(timeRemaining / 1000), "ثانية");
                    showWaitingMessage(timeRemaining);
                }
            }
            // إذا كانت النافذة معروضة بالفعل، اتركها كما هي ولا توقف الصوت
            break;
    }
}

// التحقق من إمكانية إظهار النافذة المنبثقة
function canShowDangerModal(currentTime) {
    // إذا لم يتم إظهار أي تنبيه من قبل، اسمح بالإظهار
    if (!window.lastAlertTime) {
        return true;
    }
    
    // التحقق من انتهاء فترة التأخير (دقيقتين)
    const timeSinceLastAlert = currentTime - window.lastAlertTime;
    return timeSinceLastAlert >= window.alertCooldownPeriod;
}

// حساب الوقت المتبقي حتى التنبيه التالي
function getTimeUntilNextAlert(currentTime) {
    if (!window.lastAlertTime) {
        return 0;
    }
    
    const timeSinceLastAlert = currentTime - window.lastAlertTime;
    const timeRemaining = window.alertCooldownPeriod - timeSinceLastAlert;
    return Math.max(0, timeRemaining);
}

// عرض رسالة الانتظار
function showWaitingMessage(timeRemaining) {
    const minutes = Math.ceil(timeRemaining / (60 * 1000));
    const statusText = document.getElementById("status-text");
    
    if (statusText && !document.getElementById("waiting-message")) {
        const waitingDiv = document.createElement("div");
        waitingDiv.id = "waiting-message";
        waitingDiv.style.cssText = `
            margin-top: 10px;
            font-size: 14px;
            color: #666;
            font-weight: normal;
        `;
        waitingDiv.textContent = `سيظهر التنبيه مرة أخرى خلال ${minutes} دقيقة إذا استمر الخطر`;
        
        statusText.parentNode.appendChild(waitingDiv);
        
        // إزالة الرسالة بعد دقيقة
        setTimeout(() => {
            const msg = document.getElementById("waiting-message");
            if (msg) msg.remove();
        }, 60000);
    }
}

function showDangerModal() {
    const alertEl = document.getElementById("dangerAlert");
    if (!alertEl) {
        console.log("عنصر النافذة غير موجود!");
        return;
    }
    
    // تحقق إضافي لمنع التكرار
    if (window.dangerModalShown) {
        console.log("النافذة معروضة بالفعل");
        return;
    }
    
    const currentTime = Date.now();
    
    // تسجيل وقت عرض التنبيه
    window.lastAlertTime = currentTime;
    window.dangerModalShown = true;
    
    console.log("عرض نافذة الخطر في:", new Date(currentTime));
    
    // إظهار النافذة
    alertEl.style.display = "flex";
    document.body.style.overflow = "hidden";
    
    // تشغيل الصوت
    playAlarmSound();
    
    // إشعار المتصفح
    if (Notification.permission === "granted") {
        new Notification("خطر تسرب غاز!", {
            body: "تم اكتشاف تسرب غاز خطير!",
            requireInteraction: true
        });
    }
    
    document.title = "🚨 خطر تسرب غاز - GASAFE";
    
    if (document.hidden) {
        window.focus();
    }
}

function playAlarmSound() {
    console.log("محاولة تشغيل صوت الإنذار...");
    
    if (!window.alarmAudio) {
        console.log("عنصر الصوت غير متوفر");
        createBackupAlarm();
        return;
    }

    // تفعيل الصوت فوراً إذا لم يكن مفعل
    if (!window.audioEnabled) {
        console.log("تفعيل الصوت فوراً...");
        window.alarmAudio.volume = 0.01;
        window.alarmAudio.muted = true;
        
        const activatePromise = window.alarmAudio.play();
        if (activatePromise !== undefined) {
            activatePromise.then(() => {
                window.alarmAudio.pause();
                window.alarmAudio.currentTime = 0;
                window.alarmAudio.muted = false;
                window.alarmAudio.volume = 0.8;
                window.audioEnabled = true;
                console.log("تم تفعيل الصوت");
                
                // الآن شغل الصوت الحقيقي
                actuallyPlaySound();
            }).catch(error => {
                console.log("فشل تفعيل الصوت:", error.message);
                createBackupAlarm();
            });
        } else {
            // متصفح قديم
            try {
                window.alarmAudio.play();
                window.alarmAudio.pause();
                window.audioEnabled = true;
                actuallyPlaySound();
            } catch (e) {
                createBackupAlarm();
            }
        }
    } else {
        // الصوت مفعل مسبقاً، شغله مباشرة
        actuallyPlaySound();
    }
    
    function actuallyPlaySound() {
        console.log("تشغيل الصوت الآن...");
        window.alarmAudio.volume = 0.8;
        window.alarmAudio.currentTime = 0;
        window.alarmAudio.loop = true;
        window.alarmAudio.muted = false;
        
        const playPromise = window.alarmAudio.play();
        if (playPromise !== undefined) {
            playPromise.then(() => {
                console.log("تم تشغيل الصوت بنجاح!");
                window.audioPlaying = true;
            }).catch(error => {
                console.log("فشل تشغيل الصوت:", error.message);
                createBackupAlarm();
            });
        } else {
            try {
                window.alarmAudio.play();
                console.log("تم تشغيل الصوت (متصفح قديم)");
                window.audioPlaying = true;
            } catch (error) {
                console.log("فشل:", error.message);
                createBackupAlarm();
            }
        }
    }
}

// إنشاء صوت إنذار احتياطي باستخدام Web Audio API
function createBackupAlarm() {
    try {
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        
        function beep(frequency, duration, volume) {
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.value = frequency;
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(volume, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + duration);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + duration);
        }
        
        // تشغيل نغمات إنذار متتالية
        window.backupAlarmInterval = setInterval(() => {
            if (window.dangerModalShown && !window.audioPlaying) {
                beep(800, 0.2, 0.3);
                setTimeout(() => beep(600, 0.2, 0.3), 200);
                setTimeout(() => beep(800, 0.2, 0.3), 400);
            }
        }, 1000);
        
        console.log("تم إنشاء صوت إنذار احتياطي");
        
    } catch (error) {
        console.log("فشل في إنشاء صوت احتياطي:", error.message);
        
        // كحل أخير، استخدام تنبيه نصي
        setTimeout(() => {
            if (window.dangerModalShown && !window.audioPlaying) {
                showTextAlert();
            }
        }, 1000);
    }
}

// عرض تنبيه نصي واضح كحل أخير
function showTextAlert() {
    const textAlert = document.createElement('div');
    textAlert.id = 'text-alert';
    textAlert.style.cssText = `
        position: fixed;
        top: 10px;
        left: 50%;
        transform: translateX(-50%);
        background: #dc3545;
        color: white;
        padding: 15px 30px;
        border-radius: 10px;
        z-index: 100000;
        font-size: 18px;
        font-weight: bold;
        animation: textAlertBlink 1s infinite;
        box-shadow: 0 5px 20px rgba(220,53,69,0.5);
    `;
    textAlert.innerHTML = '⚠️ تحذير: تم اكتشاف تسرب غاز خطير! ⚠️';
    document.body.appendChild(textAlert);
    
    // إضافة CSS للرسوم المتحركة
    if (!document.getElementById('text-alert-style')) {
        const style = document.createElement('style');
        style.id = 'text-alert-style';
        style.textContent = `
            @keyframes textAlertBlink {
                0%, 50% { opacity: 1; transform: translateX(-50%) scale(1); }
                25%, 75% { opacity: 0.7; transform: translateX(-50%) scale(1.05); }
            }
        `;
        document.head.appendChild(style);
    }
}

function stopAlarmSound() {
    window.audioPlaying = false;
    
    // إيقاف الصوت الرئيسي فوراً
    if (window.alarmAudio) {
        try {
            window.alarmAudio.pause();
            window.alarmAudio.currentTime = 0;
            window.alarmAudio.loop = false;
            window.alarmAudio.muted = true; // كتم إضافي للتأكد
            console.log("تم إيقاف صوت الإنذار");
        } catch (error) {
            console.log("خطأ في إيقاف الصوت:", error.message);
        }
    }
    
    // إيقاف الصوت الاحتياطي
    if (window.backupAlarmInterval) {
        clearInterval(window.backupAlarmInterval);
        window.backupAlarmInterval = null;
        console.log("تم إيقاف الصوت الاحتياطي");
    }
    
    // إزالة التنبيه النصي
    const textAlert = document.getElementById('text-alert');
    if (textAlert) {
        textAlert.remove();
    }
}

function hideDangerModal() {
    const alertEl = document.getElementById("dangerAlert");
    if (alertEl) {
        alertEl.style.display = "none";
    }
    document.body.style.overflow = "auto";
    stopAlarmSound();
    document.title = "لوحة تحكم المستخدم - GASAFE";
    
    // إزالة رسالة الانتظار إن وجدت
    const waitingMsg = document.getElementById("waiting-message");
    if (waitingMsg) {
        waitingMsg.remove();
    }
}

function closeDangerAlert() {
    console.log("المستخدم أغلق التنبيه بواسطة المستخدم");
    
    // إخفاء النافذة وإيقاف الصوت فوراً
    hideDangerModal();
    
    // إعادة تعيين حالة النافذة لتسمح بإعادة الظهور بعد دقيقتين
    window.dangerModalShown = false;
    
    // تسجيل وقت الإغلاق لحساب التأخير
    window.lastAlertTime = Date.now();
    
    console.log("وقت آخر إغلاق للتنبيه:", new Date(window.lastAlertTime));
    console.log("التنبيه التالي سيظهر بعد دقيقتين إذا استمر الخطر");
    
    // بدء عملية الخفض التدريجي (اختياري)
    startDecayToSafe();
}

function startDecayToSafe() {
    // مع الجهاز الحقيقي، لا تستخدم أي محاكٍ. حدّث الواجهة فقط دون إنشاء قراءات وهمية.
    fetchDevices();
}

function initializeGasChart() {
    const ctx = document.getElementById("gasChart");
    if (!ctx) {
        console.error("لم يتم العثور على عنصر الرسم البياني");
        return;
    }
    
    window.gasChart = new Chart(ctx, {
        type: "line",
        data: {
            labels: [],
            datasets: [{
                label: "مستوى الغاز (%)",
                data: [],
                backgroundColor: "rgba(255, 107, 107, 0.2)",
                borderColor: "rgba(255, 107, 107, 1)",
                borderWidth: 2,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: "rgba(255, 107, 107, 1)",
                pointBorderColor: "#fff",
                pointBorderWidth: 2,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
               intersect: false,
                mode: 'index'
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 120,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    },
                    title: {
                        display: true,
                        text: "مستوى الغاز (%)",
                        font: {
                            size: 14,
                            weight: 'bold'
                        }
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    },
                    title: {
                        display: true,
                        text: "الوقت",
                        font: {
                            size: 14,
                            weight: 'bold'
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: true,
                    position: "top",
                    labels: {
                        font: {
                            size: 12,
                            weight: 'bold'
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgba(255, 107, 107, 1)',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            return `مستوى الغاز: ${context.parsed.y}%`;
                        }
                    }
                }
            },
            elements: {
                point: {
                    hoverRadius: 6
                }
            }
        }
    });
    
    updateGasChart();
}

function updateGasChart() {
    fetch("api/get_gas_readings.php")
        .then(response => response.json())
        .then(data => {
            if (!data.readings || !Array.isArray(data.readings)) {
                console.error("بيانات غير صحيحة للرسم البياني");
                return;
            }
            
            // إذا لا توجد قراءات حديثة، أفرغ المخطط
            if (data.readings.length === 0 && window.gasChart) {
                window.gasChart.data.labels = [];
                window.gasChart.data.datasets[0].data = [];
                window.gasChart.update('none');
                return;
            }

         const labels = data.readings.map(reading => {
                // 1. إنشاء كائن التاريخ من ختم الوقت المستلم
                const date = new Date(reading.timestamp);
                
                // 2. **التعديل الحاسم:** إضافة 9 دقائق (9 دقائق * 60 ثانية * 1000 مللي ثانية)
                // هذا يصحح التأخير الذي يظهر على المخطط.
                const offsetInMilliseconds = 9 * 60 * 1000; 
                date.setTime(date.getTime() + offsetInMilliseconds); // إضافة الوقت
                
                // 3. عرض الوقت المصحح بالتنسيق العربي
                return date.toLocaleTimeString("ar-SA", { 
                    hour: "2-digit", 
                    minute: "2-digit",
                    second: "2-digit"
                });
            });
            
            const gasLevels = data.readings.map(reading => reading.gas_level);
            
            if (window.gasChart) {
                window.gasChart.data.labels = labels;
                window.gasChart.data.datasets[0].data = gasLevels;
                
                // تحديث لون الخط حسب القيم (استخدام عتبة افتراضية 40)
                const colors = gasLevels.map(level => 
                    level > 20 ? "rgba(220, 53, 69, 1)" : "rgba(40, 167, 69, 1)"
                );
                window.gasChart.data.datasets[0].pointBackgroundColor = colors;
                
                window.gasChart.update('none');
            }
        })
        .catch(error => {
            console.error("خطأ في جلب بيانات الرسم البياني:", error);
        });
        setInterval(updateGasChart, 1000); // 1000 يعني ثانية واحدة

}
</script>

<?php include 'includes/footer.php'; ?>