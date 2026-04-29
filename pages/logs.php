<?php include '../partials/header.php'; ?>

<?php
// Create logs table if it doesn't exist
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

if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE activity_logs ADD COLUMN username VARCHAR(255) AFTER user_id");
}
?>

<h2 class="mb-4">📋 Activity Logs</h2>

<div class="card p-4">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Date & Time</th>
                <th>User</th>
                <th>Action</th>
                <th>Medicine</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $logs = $conn->query("
                SELECT * FROM activity_logs 
                ORDER BY timestamp DESC 
                LIMIT 100
            ");
            
            if($logs && $logs->num_rows > 0){
                while($log = $logs->fetch_assoc()){
                    $action_color = 'secondary';
                    $action_badge = '📝 Unknown';
                    
                    if($log['action'] == 'ADD'){
                        $action_color = 'success';
                        $action_badge = '➕ Added';
                    } elseif($log['action'] == 'EDIT'){
                        $action_color = 'warning';
                        $action_badge = '✏️ Edited';
                    } elseif($log['action'] == 'DELETE'){
                        $action_color = 'danger';
                        $action_badge = '🗑️ Deleted';
                    } elseif($log['action'] == 'QUANTITY_UPDATE'){
                        $action_color = 'info';
                        $action_badge = '📦 Quantity Updated';
                    }
            ?>
            <tr>
                <td>
                    <small><?php echo date('M d, Y H:i:s', strtotime($log['timestamp'])); ?></small>
                </td>
                <td>
                    <strong><?php echo htmlspecialchars($log['username']); ?></strong>
                </td>
                <td>
                    <span class="badge bg-<?php echo $action_color; ?>"><?php echo $action_badge; ?></span>
                </td>
                <td>
                    <?php echo htmlspecialchars($log['medicine_name']); ?>
                </td>
                <td>
                    <small><?php echo htmlspecialchars($log['description']); ?></small>
                </td>
            </tr>
            <?php
                }
            } else {
            ?>
            <tr>
                <td colspan="5" class="text-center text-muted">No activity logs found</td>
            </tr>
            <?php
            }
            ?>
        </tbody>
    </table>
</div>

<?php include '../partials/footer.php'; ?>
