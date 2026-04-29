<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = new mysqli("localhost","root","","pharma_pro");

if ($conn->connect_error) {
    die("DB Error: ".$conn->connect_error);
}

// Create logs table if it doesn't exist and ensure username column exists
$create_table = "CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    username VARCHAR(255),
    action VARCHAR(50),
    medicine_id INT,
    medicine_name VARCHAR(255),
    description TEXT,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($create_table);

// Add username column if it doesn't exist (for existing tables)
$check_column = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                 WHERE TABLE_NAME='activity_logs' AND COLUMN_NAME='username' AND TABLE_SCHEMA=DATABASE()";
$result = $conn->query($check_column);
if ($result && $result->num_rows == 0) {
    $conn->query("ALTER TABLE activity_logs ADD COLUMN username VARCHAR(255) AFTER user_id");
}

// Function to log activity (prevent redeclaration)
if (!function_exists('logActivity')) {
    function logActivity($conn, $action, $medicine_id, $medicine_name, $description = '') {
        $user_id = $_SESSION['user_id'] ?? NULL;
        $username = $_SESSION['user'] ?? 'Unknown';
        
        $stmt = $conn->prepare("
            INSERT INTO activity_logs (user_id, username, action, medicine_id, medicine_name, description) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param("ississ", $user_id, $username, $action, $medicine_id, $medicine_name, $description);
        $stmt->execute();
        $stmt->close();
    }
}
?>