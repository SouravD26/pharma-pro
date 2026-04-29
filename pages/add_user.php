<?php
include '../config/db.php';

if(($_SESSION['role'] ?? '') != 'admin'){
    die("Access Denied");
}

if(isset($_POST['add'])){

    $u = $_POST['username'];
    $p = md5($_POST['password']);
    $r = $_POST['role'];

    $conn->query("INSERT INTO users(username,password,role)
    VALUES('$u','$p','$r')");

    $msg = "User Created!";
}
?>

<?php include '../partials/header.php'; ?>

<h3>Add User</h3>

<?php if(isset($msg)) echo "<div class='alert alert-success'>$msg</div>"; ?>

<form method="POST">

<input type="text" name="username" class="form-control mb-2" placeholder="Username" required>

<input type="password" name="password" class="form-control mb-2" placeholder="Password" required>

<select name="role" class="form-control mb-2">
<option value="staff">Staff</option>
<option value="admin">Admin</option>
</select>

<button name="add" class="btn btn-success">Create User</button>

</form>

<?php include '../partials/footer.php'; ?>