<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'gasafe_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    // Create PDO connection
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    
    // Make $pdo globally accessible
    $GLOBALS['pdo'] = $pdo;
    
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        // Table doesn't exist, create it
        $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
            `user_id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `email` varchar(255) NOT NULL,
            `password_hash` varchar(255) NOT NULL,
            `role_name` varchar(50) DEFAULT 'User',
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`user_id`),
            UNIQUE KEY `email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        // Add a demo user
        $hashedPassword = password_hash('password', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO `users` (name, email, password_hash, role_name) VALUES 
                   ('Admin User', 'admin@example.com', '$hashedPassword', 'Administrator')");
    }
    
    // Check if role_name column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'role_name'");
    if ($stmt->rowCount() == 0) {
        // Column doesn't exist, add it
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `role_name` varchar(50) DEFAULT 'User'");
    }

    // Ensure devices table has per-device danger threshold
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `devices` LIKE 'danger_threshold'");
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE `devices` ADD COLUMN `danger_threshold` INT NOT NULL DEFAULT 40 AFTER `location`");
        }
    } catch (PDOException $e) {
        // If devices table does not exist yet, ignore silently here
    }
} catch (PDOException $e) {
    // In a production environment, you would log this error instead of displaying it
    die("Database connection failed: " . $e->getMessage());
}
?>