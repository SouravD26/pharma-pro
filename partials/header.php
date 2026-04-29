<?php 
include '../config/db.php';

if(!isset($_SESSION)) {
    session_start();
}

if(!isset($_SESSION['user'])) {
    header("Location: ../auth/login.php");
    exit;
}
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">

<nav class="navbar navbar-dark p-3">
    <a href="dashboard.php" class="text-white">Dashboard</a>
    <a href="medicines.php" class="text-white">Medicines</a>
    <a href="billing.php" class="text-white">Billing</a>
    <a href="report.php" class="text-white">Reports</a>
    
    <?php if(($_SESSION['role'] ?? '') === 'admin'): ?>
    <a href="logs.php" class="text-white">Logs</a>
    <a href="users.php" class="text-white">Users</a>
    <?php endif; ?>
    
    <a href="../auth/logout.php" class="text-danger">Logout</a>
</nav>

<div class="container mt-4">