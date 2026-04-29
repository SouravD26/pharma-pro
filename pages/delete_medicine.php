<?php
include '../config/db.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    die("Access Denied");
}

$id = (int)($_GET['id'] ?? 0);

// Get medicine details before deleting
$result = $conn->query("SELECT name, quantity, price FROM medicines WHERE id=$id");
$medicine = $result->fetch_assoc();

if ($medicine) {
    // Log deletion
    logActivity($conn, 'DELETE', $id, $medicine['name'], "Deleted - Qty was: {$medicine['quantity']}, Price was: ₹{$medicine['price']}");
    
    // Delete medicine
    $conn->query("DELETE FROM medicines WHERE id=$id");
}

header("Location: medicines.php");
exit;