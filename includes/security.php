<?php
class Security {
    // Sanitize input data
    public static function sanitizeInput($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
    // Validate email format
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
    }
    // Hash password
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    // Verify password
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    // Validate password strength
   public static function validatePasswordStrength($password) {
        $errors = [];   
        if (strlen($password) < 6) {
            $errors[] = "كلمة المرور يجب أن تكون 6 أحرف على الأقل."; }
        if (!preg_match("/[A-Za-z]/", $password)) {
            $errors[] = "كلمة المرور يجب أن تحتوي على أحرف."; }
        if (!preg_match("/[0-9]/", $password)) {
            $errors[] = "كلمة المرور يجب أن تحتوي على أرقام."; } 
        return $errors; }
    
    // Get client IP address
    public static function getClientIP() {
        $ipaddress = '';
        if (isset($_SERVER['HTTP_CLIENT_IP'])) {
            $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
        } else if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else if (isset($_SERVER['HTTP_X_FORWARDED'])) {
            $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
        } else if (isset($_SERVER['HTTP_FORWARDED_FOR'])) {
            $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
        } else if (isset($_SERVER['HTTP_FORWARDED'])) {
            $ipaddress = $_SERVER['HTTP_FORWARDED'];
        } else if (isset($_SERVER['REMOTE_ADDR'])) {
            $ipaddress = $_SERVER['REMOTE_ADDR'];
        } else {
            $ipaddress = 'UNKNOWN';
        }
        return $ipaddress; }
    
    // Check if user is rate limited
    public static function isRateLimited($pdo, $email, $maxAttempts = 5, $timeWindow = 300) {
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as attempt_count 
                FROM login_attempts 
                WHERE email = ? AND success = 0 AND timestamp > (NOW() - INTERVAL $timeWindow SECOND)
            ");
            $stmt->execute([$email]);
            $result = $stmt->fetch();
            return $result['attempt_count'] >= $maxAttempts;
        } catch (PDOException $e) {
            // If there's an error, assume not rate limited to prevent lockouts
            error_log("Rate limit check error: " . $e->getMessage());
            return false;
        } }
    
    // Log login attempt with error handling
    public static function logLoginAttempt($pdo, $email, $success, $ip) {
        try {
            // Check if table exists, create if not
            $stmt = $pdo->query("SHOW TABLES LIKE 'login_attempts'");
            if ($stmt->rowCount() == 0) {
                // Create table if it doesn't exist
                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS `login_attempts` (
                      `id` int(11) NOT NULL AUTO_INCREMENT,
                      `email` varchar(255) NOT NULL,
                      `ip_address` varchar(45) NOT NULL,
                      `success` tinyint(1) NOT NULL,
                      `timestamp` datetime NOT NULL,
                      PRIMARY KEY (`id`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                ");
            }  
            $stmt = $pdo->prepare("
                INSERT INTO login_attempts (email, ip_address, success, timestamp) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$email, $ip, $success ? 1 : 0]);
            return true;
        } catch (PDOException $e) {
            // Log error but don't interrupt the login process
            error_log("Failed to log login attempt: " . $e->getMessage());
            return false;
        } } }
?>