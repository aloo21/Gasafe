<?php
// Import PHPMailer classes into the global namespace
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load PHPMailer files using an absolute path
require_once __DIR__ . '/../vendor/phpmailer/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';

function sendLeakEmail($recipient_email, $recipient_name, $device_name) {
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'alaamadyan29@gmail.com'; // <-- ضع إيميلك هنا
        $mail->Password   = 'ufutszuxkghndfyw';    // <-- ضع كلمة مرور التطبيقات هنا
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';
        // Recipients
        $mail->setFrom('alaamadyan29@gmail.com', 'GASAFE Alert System');
        $mail->addAddress($recipient_email, $recipient_name);
        // Content
        $mail->isHTML(true);
        $mail->Subject = '🚨 تنبيه تسرب غاز محتمل! | GASAFE Alert';
        $mail->Body    = "
            <div style='direction: rtl; font-family: Arial, sans-serif; text-align: right;'>
                <h2>تنبيه أمني من نظام GASAFE</h2>
                <p>مرحباً <strong>" . htmlspecialchars($recipient_name) . "</strong>،</p>
                <p>لقد اكتشف نظامنا وجود تسرب غاز محتمل من جهازك المسمى:</p>
                <h3 style='color: #D32F2F;'>" . htmlspecialchars($device_name) . "</h3>
                <p>يرجى اتخاذ الإجراءات التالية فوراً:</p>
                <ul>
                    <li>تهوية المكان بفتح النوافذ والأبواب.</li>
                    <li>تجنب إشعال أي مصدر للنار أو استخدام المفاتيح الكهربائية.</li>
                    <li>إغلاق مصدر الغاز الرئيسي إذا كان ذلك آمناً.</li>
                </ul>
                <p>يمكنك متابعة حالة الجهاز مباشرة من خلال لوحة التحكم.</p>
                <hr>
                <p style='font-size: 0.9em; color: #777;'>هذه رسالة آلية، يرجى عدم الرد عليها.</p>
            </div> ";
        $mail->AltBody = "تنبيه تسرب غاز محتمل من جهاز " . $device_name . ". يرجى تفقد لوحة التحكم واتخاذ إجراءات السلامة فوراً.";
        $mail->send();
        return true; // Email sent successfully
    } catch (Exception $e) {
        // Log the error instead of showing it to the user
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false; // Email sending failed
    }
}
?>